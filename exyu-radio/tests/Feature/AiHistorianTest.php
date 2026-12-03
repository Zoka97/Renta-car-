<?php

namespace Tests\Feature;

use App\Models\AiAgent;
use App\Models\AiDraft;
use App\Models\AiRun;
use App\Models\AiTopic;
use App\Models\Article;
use App\Models\MusicFact;
use App\Services\Ai\AiGateway;
use App\Services\Ai\HistorianAgent;
use Tests\Support\FakeAiGateway;
use Tests\TestCase;

class AiHistorianTest extends TestCase
{
    private FakeAiGateway $ai;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ai = new FakeAiGateway;
        $this->app->instance(AiGateway::class, $this->ai);
        $this->setting('ai.enabled', true, 'ai');
        AiAgent::for(AiAgent::HISTORIAN)->update(['is_enabled' => true, 'mode' => 'semi']);
    }

    private function article(array $claims, int $confidence = 90): array
    {
        $loc = fn ($l) => ['title' => "Naslov $l", 'subtitle' => 'Pod', 'excerpt' => 'Uvod', 'body_html' => '<p>Tekst članka.</p><script>alert(1)</script>', 'seo_title' => 'SEO', 'seo_description' => 'Opis', 'social_post' => 'Objava'];

        return ['sr' => $loc('sr'), 'en' => $loc('en'), 'claims' => $claims, 'related' => ['artists' => ['Nepoznat Bend'], 'albums' => [], 'tracks' => []], 'confidence' => $confidence, 'uncertain' => []];
    }

    private function sources(): array
    {
        return [['url' => 'https://www.discogs.com/label/jugoton', 'title' => 'Discogs', 'cited' => null], ['url' => 'https://sr.wikipedia.org/wiki/Jugoton', 'title' => 'Wikipedia', 'cited' => null]];
    }

    private function topic(string $title = 'Istorija Jugotona'): AiTopic
    {
        return AiTopic::create(['title' => $title, 'topic_key' => AiTopic::keyFor($title), 'status' => 'suggested', 'origin' => 'manual']);
    }

    public function test_article_draft_keeps_only_real_search_sources_and_waits_for_approval(): void
    {
        $topic = $this->topic();
        $this->ai->text('1. Fact – https://www.discogs.com/label/jugoton', $this->sources(), 3)
            ->json($this->article([
                ['text' => 'Jugoton je osnovan u Zagrebu.', 'source_urls' => ['https://sr.wikipedia.org/wiki/Jugoton']],
                ['text' => 'Izdao je mnoge albume.', 'source_urls' => ['https://discogs.com/label/jugoton/']],
                ['text' => 'Izmišljena tvrdnja.', 'source_urls' => ['https://invented.example/fake']],
            ], 95));

        $run = app(HistorianAgent::class)->writeArticle($topic);
        $this->assertSame('success', $run->status, (string) $run->error);
        $this->assertSame(3, $run->web_searches);
        $this->assertNotNull($this->ai->requests[0]->webSearches, 'Research step must use web search.');

        $d = AiDraft::firstOrFail();
        $this->assertSame('pending_approval', $d->status, 'Long articles always wait for approval.');
        $this->assertSame(67, $d->confidence, 'Confidence is capped by the share of verified claims (2 of 3).');
        $this->assertFalse($d->claims[2]['verified']);
        $this->assertStringContainsString('Izmišljena tvrdnja', $d->uncertain);
        $this->assertStringNotContainsString('invented.example', json_encode($d->sources));
        $this->assertStringNotContainsString('<script', $d->c('sr', 'body_html'));
        $this->assertSame(0, Article::count(), 'Nothing is published without an editor.');
        $this->assertSame('drafted', $topic->fresh()->status);
    }

    public function test_article_with_too_few_sources_is_marked(): void
    {
        $this->ai->text('notes', [$this->sources()[0]])->json($this->article([['text' => 'X', 'source_urls' => ['https://www.discogs.com/label/jugoton']]]));
        app(HistorianAgent::class)->writeArticle($this->topic());
        $this->assertSame('needs_sources', AiDraft::firstOrFail()->status);
    }

    public function test_no_sources_means_no_draft(): void
    {
        $this->ai->text('I could not find anything.', []);
        $run = app(HistorianAgent::class)->writeArticle($topic = $this->topic());
        $this->assertSame('failed', $run->status);
        $this->assertSame(0, AiDraft::count());
        $this->assertSame('suggested', $topic->fresh()->status);
    }

    public function test_editor_approves_draft_into_cms_article_with_sources(): void
    {
        $this->ai->text('notes', $this->sources())->json($this->article([
            ['text' => 'A', 'source_urls' => ['https://sr.wikipedia.org/wiki/Jugoton']], ['text' => 'B', 'source_urls' => ['https://www.discogs.com/label/jugoton']]]));
        app(HistorianAgent::class)->writeArticle($this->topic());
        $d = AiDraft::firstOrFail();

        $this->actingAsAdmin('editor');
        $this->put(route('admin.ai.drafts.update', $d), ['content' => ['sr' => ['title' => 'Ispravljen naslov']]])->assertRedirect();
        $this->assertSame('Ispravljen naslov', $d->fresh()->c('sr', 'title'));
        $this->post(route('admin.ai.drafts.approve', $d))->assertRedirect();

        $article = Article::firstOrFail();
        $this->assertSame('draft', $article->status);
        $this->assertSame('Ispravljen naslov', $article->t('title', 'sr'));
        $this->assertStringContainsString('sr.wikipedia.org/wiki/Jugoton', $article->t('body', 'sr'));
        $this->assertSame('approved', $d->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['event' => 'ai_draft_approved']);
    }

    public function test_draft_with_missing_sources_needs_explicit_confirmation(): void
    {
        $d = AiDraft::create(['type' => 'article', 'status' => 'needs_sources', 'content' => ['sr' => ['title' => 'T', 'body_html' => '<p>x</p>']], 'confidence' => 20]);
        $this->actingAsAdmin('editor');
        $this->post(route('admin.ai.drafts.approve', $d))->assertSessionHas('error');
        $this->assertSame(0, Article::count());
        $this->post(route('admin.ai.drafts.approve', $d), ['confirm_sources' => 1])->assertRedirect();
        $this->assertSame(1, Article::count());
    }

    public function test_facts_auto_publish_only_when_whitelisted_in_auto_mode(): void
    {
        $facts = ['facts' => [['sr_title' => 'Z', 'sr_body' => 'Zanimljivost.', 'en_title' => 'F', 'en_body' => 'Fact.', 'year' => 1981, 'source_url' => 'https://sr.wikipedia.org/wiki/Jugoton', 'confidence' => 95]]];
        $this->ai->text('notes', $this->sources())->json($facts);
        app(HistorianAgent::class)->writeFacts(null, 1);
        $this->assertSame(0, MusicFact::count());
        $this->assertSame('pending_approval', AiDraft::firstOrFail()->status);

        $agent = AiAgent::for(AiAgent::HISTORIAN);
        $agent->update(['mode' => 'auto', 'config' => array_merge($agent->config, ['auto_publish_types' => ['fact']])]);
        $this->ai->text('notes', $this->sources())->json($facts);
        app(HistorianAgent::class)->writeFacts(null, 1);
        $this->assertSame(1, MusicFact::count());
        $this->assertStringContainsString('wikipedia', MusicFact::first()->source);
    }

    public function test_topic_registry_prevents_repeats(): void
    {
        $this->topic('Priča o albumu Paket aranžman');
        $this->ai->json(['topics' => [
            ['title' => 'Priča o albumu „Paket aranžman“', 'category' => 'song_stories', 'angle' => 'x'],
            ['title' => 'Jugoton i PGP RTB: rivalstvo dve kuće', 'category' => 'labels', 'angle' => 'y'],
        ]]);
        $run = app(HistorianAgent::class)->suggestTopics(null, 2);
        $this->assertSame('success', $run->status);
        $this->assertSame(2, AiTopic::count());

        $this->actingAsAdmin('editor');
        $this->post(route('admin.ai.topics.store'), ['title' => 'Jugoton i PGP RTB – rivalstvo dve kuće'])->assertSessionHas('error');
        $this->assertSame(2, AiTopic::count());
    }

    public function test_disabled_or_unconfigured_agent_never_calls_ai(): void
    {
        $this->ai->isConfigured = false;
        $run = app(HistorianAgent::class)->suggestTopics();
        $this->assertSame('blocked', $run->status);
        $this->assertSame([], $this->ai->requests);
        $this->assertSame(1, AiRun::count());
    }

    public function test_ai_admin_pages_render(): void
    {
        $this->ai->text('notes', $this->sources())->json($this->article([['text' => 'A', 'source_urls' => ['https://sr.wikipedia.org/wiki/Jugoton']]]));
        app(HistorianAgent::class)->writeArticle($this->topic());
        $this->actingAsAdmin('super_admin');
        foreach (['admin.ai.index', 'admin.ai.drafts.index', 'admin.ai.topics.index', 'admin.ai.decisions.index', 'admin.ai.queue.index', 'admin.ai.runs.index', 'admin.stream.edit'] as $r) {
            $this->get(route($r))->assertOk();
        }
        $this->get(route('admin.ai.agents.edit', 'historian'))->assertOk()->assertSee('Režim autonomije');
        $this->get(route('admin.ai.agents.edit', 'moderator'))->assertOk();
        $this->get(route('admin.ai.drafts.show', AiDraft::first()))->assertOk()->assertSee('wikipedia');
        $this->get(route('admin.ai.runs.show', AiRun::first()))->assertOk();
        $this->get(route('admin.ai.queue.index'))->assertSee('Not Connected');
        $this->get(route('admin.tracks.create'))->assertOk()->assertSee('Prava za emitovanje');
    }

    public function test_agent_rules_are_validated_and_articles_cannot_be_auto_published(): void
    {
        $this->actingAsAdmin('super_admin');
        $this->put(route('admin.ai.agents.update', 'historian'), ['mode' => 'auto', 'daily_request_limit' => 10, 'monthly_budget_usd' => 5,
            'config' => ['auto_publish_types' => ['fact', 'article'], 'min_confidence' => 500, 'frequency' => 'hourly']])->assertRedirect();
        $a = AiAgent::for('historian');
        $this->assertSame(['fact'], $a->cfg('auto_publish_types'));
        $this->assertSame(100, $a->cfg('min_confidence'));
        $this->assertSame('off', $a->cfg('frequency'));
        $this->assertDatabaseHas('audit_logs', ['event' => 'ai_agent_updated']);
    }
}
