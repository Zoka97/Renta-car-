<?php

namespace Tests\Feature;

use App\Models\AiAgent;
use App\Models\AiDraft;
use App\Models\AiRun;
use App\Models\AiTopic;
use App\Models\Article;
use App\Models\Category;
use App\Models\Media;
use App\Services\Ai\AiGateway;
use App\Services\Ai\JournalistAgent;
use Illuminate\Support\Carbon;
use Tests\Support\FakeAiGateway;
use Tests\TestCase;

/** 2.4.1: ExYu AI music journalist – research, bilingual article with SEO, quality control, drafts, approval and rules for automatic publishing. */
class AiJournalistTest extends TestCase
{
    private FakeAiGateway $ai;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ai = new FakeAiGateway;
        $this->app->instance(AiGateway::class, $this->ai);
        $this->setting('ai.enabled', true, 'ai');
        AiAgent::for(AiAgent::JOURNALIST);
    }

    private function sources(array $extra = []): array
    {
        return array_merge([
            ['url' => 'https://sr.wikipedia.org/wiki/Bijelo_dugme', 'title' => 'Wikipedia', 'cited' => null],
            ['url' => 'https://www.discogs.com/artist/bijelo-dugme', 'title' => 'Discogs', 'cited' => null],
            ['url' => 'https://www.rts.rs/page/stories/sr/story/bijelo-dugme', 'title' => 'RTS', 'cited' => null],
            ['url' => 'https://www.b92.net/kultura/bijelo-dugme', 'title' => 'B92', 'cited' => null],
        ], $extra);
    }

    private function body(string $word, int $n = 460): string
    {
        $text = [];
        for ($i = 0; $i < $n; $i++) {
            $text[] = $word.$i;
        }

        return '<p>'.implode(' ', $text).'</p>';
    }

    private function article(array $override = []): array
    {
        $loc = fn ($l) => ['title' => "Bijelo dugme i album Bitanga i princeza $l", 'subtitle' => 'Pod', 'excerpt' => 'Uvod',
            'body_html' => $this->body($l === 'sr' ? 'rec' : 'word'), 'seo_title' => "Bijelo dugme: Bitanga i princeza ($l)",
            'seo_description' => str_repeat('Opis albuma Bitanga i princeza grupe Bijelo dugme. ', 3), 'slug' => "bijelo-dugme-bitanga-i-princeza-$l",
            'keywords' => ['Bijelo dugme', 'Bitanga i princeza'], 'image_alt' => 'Omot albuma', 'social_post' => 'Objava'];

        return array_replace_recursive(['sr' => $loc('sr'), 'en' => $loc('en'), 'magazine_category' => 'Istorija', 'photo' => ['description' => 'Omot albuma', 'where_to_find' => 'Press kit izdavača', 'rights_note' => 'Dozvola izdavača'],
            'internal_links' => [999], 'claims' => [
                ['text' => 'Album je objavljen 1979.', 'source_urls' => ['https://sr.wikipedia.org/wiki/Bijelo_dugme']],
                ['text' => 'Izdao ga je Jugoton.', 'source_urls' => ['https://discogs.com/artist/bijelo-dugme/']],
                ['text' => 'Snimljen je u Londonu.', 'source_urls' => ['https://www.rts.rs/page/stories/sr/story/bijelo-dugme', 'https://www.b92.net/kultura/bijelo-dugme']],
            ], 'related' => ['artists' => ['Bijelo dugme'], 'albums' => [], 'tracks' => []], 'confidence' => 92, 'uncertain' => []], $override);
    }

    private function factCheck(string $status = 'confirmed'): array
    {
        return ['claims' => [['index' => 1, 'status' => 'confirmed', 'note' => ''], ['index' => 2, 'status' => $status, 'note' => $status === 'contradicted' ? 'Izdavač je PGP RTB.' : ''], ['index' => 3, 'status' => 'confirmed', 'note' => '']], 'language' => ['sr' => [], 'en' => []]];
    }

    private function queueArticle(array $override = [], array $sources = [], string $check = 'confirmed'): void
    {
        $this->ai->text("1. Fact – https://sr.wikipedia.org/wiki/Bijelo_dugme\nTOPIC: Bitanga i princeza – priča o albumu", $sources ?: $this->sources(), 4)
            ->json($this->article($override))
            ->json($this->factCheck($check));
    }

    public function test_writes_a_bilingual_article_with_seo_and_saves_it_as_a_cms_draft(): void
    {
        $cat = Category::create(['name' => ['sr' => 'Istorija', 'en' => 'History'], 'slug' => ['sr' => 'istorija', 'en' => 'history'], 'is_active' => true]);
        $this->queueArticle();

        $run = app(JournalistAgent::class)->write('album_stories');
        $this->assertSame('success', $run->status, (string) $run->error);
        $this->assertNotNull($this->ai->requests[0]->webSearches, 'Research must use web search.');
        $this->assertNotNull($this->ai->requests[2]->webSearches, 'Fact check must use web search.');

        $draft = AiDraft::agent(AiAgent::JOURNALIST)->firstOrFail();
        $article = $draft->article();
        $this->assertSame('draft', $article->status, 'The journalist never publishes by itself.');
        $this->assertSame('bijelo-dugme-bitanga-i-princeza-sr', $article->t('slug', 'sr'));
        $this->assertSame('Bijelo dugme', $article->seo->firstWhere('locale', 'sr')->focus_keyword);
        $this->assertTrue($article->categories->contains($cat));
        $this->assertStringContainsString('Izvori', $article->t('body', 'sr'));
        $this->assertSame([], $draft->seo['internal_links'], 'Only real published article IDs become internal links.');
        $this->assertSame('album_stories', $draft->category);
        $this->assertSame('pending_approval', $draft->status);
        $this->assertTrue(AiTopic::where('title', 'Bitanga i princeza – priča o albumu')->where('status', 'drafted')->exists());

        $states = collect($draft->quality['checks'])->pluck('state', 'key');
        $this->assertSame('pass', $states['duplicates']);
        $this->assertSame('pass', $states['sources']);
        $this->assertSame('pass', $states['facts']);
        $this->assertSame('warn', $states['photo'], 'No cover photo yet.');
    }

    public function test_repeated_topic_is_skipped_and_no_article_is_made(): void
    {
        AiTopic::create(['title' => 'Bitanga i princeza – priča o albumu', 'topic_key' => AiTopic::keyFor('Bitanga i princeza – priča o albumu'), 'status' => 'used', 'origin' => 'manual']);
        $this->ai->text("notes\nTOPIC: Bitanga i princeza – priča o albumu", $this->sources(), 2);

        $run = app(JournalistAgent::class)->write('album_stories');
        $this->assertSame('success', $run->status);
        $this->assertStringContainsString('preskočeno', $run->summary);
        $this->assertSame(0, Article::count());
    }

    public function test_quality_control_catches_bad_sources_copying_and_contradicted_facts(): void
    {
        $copied = 'Bijelo dugme je snimilo album Bitanga i princeza u Londonu tokom zime sedamdeset osme godine uz producenta Nila Harisona';
        $sources = $this->sources([['url' => 'https://www.facebook.com/groups/yu-rock/1', 'title' => 'FB', 'cited' => $copied]]);
        $this->queueArticle([
            'sr' => ['body_html' => '<p>'.$copied.'</p>'.$this->body('rec')],
            'claims' => [['text' => 'Album je objavljen 1979.', 'source_urls' => ['https://www.facebook.com/groups/yu-rock/1']], ['text' => 'Izdao ga je Jugoton.', 'source_urls' => ['https://sr.wikipedia.org/wiki/Bijelo_dugme']], ['text' => 'X', 'source_urls' => ['https://www.discogs.com/artist/bijelo-dugme']]],
        ], $sources, 'contradicted');
        app(JournalistAgent::class)->write('album_stories');

        $draft = AiDraft::agent(AiAgent::JOURNALIST)->firstOrFail();
        $states = collect($draft->quality['checks'])->pluck('state', 'key');
        $this->assertSame('fail', $states['sources'], 'Social networks are not reliable sources.');
        $this->assertSame('fail', $states['originality'], 'Text copied from a source is caught.');
        $this->assertSame('fail', $states['facts'], 'A contradicted claim fails.');

        $editor = $this->actingAsAdmin();
        $this->post(route('admin.ai.journalist.approve', $draft))->assertSessionHas('error');
        $this->assertSame('draft', $draft->article()->status);

        $this->post(route('admin.ai.journalist.approve', $draft), ['override' => 1])->assertRedirect();
        $this->assertSame('published', $draft->fresh()->article()->status);
        $this->assertSame($editor->id, $draft->fresh()->reviewed_by);
    }

    public function test_rejecting_moves_the_draft_to_the_trash(): void
    {
        $this->queueArticle();
        app(JournalistAgent::class)->write('album_stories');
        $draft = AiDraft::agent(AiAgent::JOURNALIST)->firstOrFail();
        $this->actingAsAdmin();

        $this->post(route('admin.ai.journalist.reject', $draft), ['note' => 'Slaba tema'])->assertRedirect();
        $this->assertSame('rejected', $draft->fresh()->status);
        $this->assertSame(0, Article::count());
        $this->assertSame(1, Article::withTrashed()->count());
    }

    public function test_automatic_publishing_needs_a_super_admin_reviews_and_passing_checks(): void
    {
        $j = app(JournalistAgent::class);
        $this->assertFalse((bool) $j->agent()->cfg('auto_publish'), 'Off by default.');

        $this->actingAsAdmin('administrator');
        $this->post(route('admin.ai.journalist.auto-publish'), ['enabled' => 1, 'confirm' => 1])->assertSessionHas('error');

        $owner = $this->actingAsAdmin();
        $this->post(route('admin.ai.journalist.auto-publish'), ['enabled' => 1, 'confirm' => 1])->assertSessionHas('error'); // fewer than 3 reviewed
        foreach (range(1, 3) as $i) {
            AiDraft::create(['agent' => 'journalist', 'type' => 'article', 'content' => [], 'status' => 'rejected', 'confidence' => 50, 'reviewed_by' => $owner->id, 'reviewed_at' => now()]);
        }
        $this->post(route('admin.ai.journalist.auto-publish'), ['enabled' => 1])->assertSessionHas('error'); // no confirmation
        $this->post(route('admin.ai.journalist.auto-publish'), ['enabled' => 1, 'confirm' => 1])->assertSessionHas('success');
        $agent = $j->agent();
        $this->assertTrue((bool) $agent->cfg('auto_publish'));
        $this->assertSame($owner->id, $agent->cfg('auto_publish_by'));

        Category::create(['name' => ['sr' => 'Istorija', 'en' => 'History'], 'slug' => ['sr' => 'istorija', 'en' => 'history'], 'is_active' => true]);
        $this->queueArticle();
        $j->write('album_stories');
        $draft = AiDraft::agent(AiAgent::JOURNALIST)->where('status', 'pending_approval')->firstOrFail();

        // Too early, then no photo with rights → waits for the editor.
        $this->assertSame(0, $j->autoPublishTick());
        $draft->forceFill(['created_at' => now()->subHours(4)])->save();
        $this->assertSame(0, $j->autoPublishTick());

        // A cover photo whose rights are confirmed → every check passes → published automatically.
        $media = Media::create(['disk' => 'public', 'path' => 'x.jpg', 'filename' => 'x.jpg', 'original_name' => 'x.jpg', 'mime_type' => 'image/jpeg', 'extension' => 'jpg', 'size' => 1,
            'alt' => ['sr' => 'Omot'], 'license' => 'press', 'credit' => 'Jugoton', 'rights_confirmed' => true]);
        $draft->article()->forceFill(['cover_media_id' => $media->id])->save();
        $this->assertSame(1, $j->autoPublishTick(), json_encode(collect($draft->fresh()->quality['checks'])->pluck('state', 'key')));
        $this->assertSame('published', $draft->fresh()->status);
        $this->assertNull($draft->fresh()->reviewed_by);
        $this->assertSame('published', $draft->fresh()->article()->status);
    }

    public function test_photo_without_confirmed_rights_fails_the_check(): void
    {
        $this->queueArticle();
        $j = app(JournalistAgent::class);
        $j->write('album_stories');
        $draft = AiDraft::agent(AiAgent::JOURNALIST)->firstOrFail();
        $media = Media::create(['disk' => 'public', 'path' => 'y.jpg', 'filename' => 'y.jpg', 'original_name' => 'y.jpg', 'mime_type' => 'image/jpeg', 'extension' => 'jpg', 'size' => 1, 'license' => 'unknown']);
        $draft->article()->forceFill(['cover_media_id' => $media->id])->save();
        $j->check($draft);
        $this->assertSame('fail', collect($draft->fresh()->quality['checks'])->firstWhere('key', 'photo')['state']);
    }

    public function test_schedule_writes_one_article_per_slot_and_only_when_active(): void
    {
        $j = app(JournalistAgent::class);
        Carbon::setTestNow(now()->setTime(7, 10));
        $this->queueArticle();
        $this->assertNotNull($j->runScheduled());
        $this->assertNull($j->runScheduled(), 'The 07:00 slot is served once.');
        $this->assertSame(1, AiRun::where('agent', 'journalist')->where('task', 'slot')->count());

        Carbon::setTestNow(now()->setTime(9, 0));
        $this->assertNull($j->runScheduled(), 'Outside a slot window nothing runs.');

        Carbon::setTestNow(now()->setTime(12, 5));
        $j->agent()->update(['is_enabled' => false]);
        $this->assertNull($j->runScheduled(), 'A disabled journalist does not write.');
        Carbon::setTestNow();
    }

    public function test_admin_pages_settings_and_media_rights(): void
    {
        $this->queueArticle();
        app(JournalistAgent::class)->write('album_stories');
        $draft = AiDraft::agent(AiAgent::JOURNALIST)->firstOrFail();
        $this->actingAsAdmin();

        $this->get(route('admin.ai.journalist.index'))->assertOk()->assertSee('data-journalist-state="active"', false)->assertSee('Bijelo dugme i album Bitanga i princeza sr')->assertSee('data-auto-publish="off"', false);
        $this->get(route('admin.ai.journalist.show', $draft))->assertOk()->assertSee('Kontrola kvaliteta')->assertSee('data-ai-photos="0"', false)->assertSee('sr.wikipedia.org');
        $this->get(route('admin.ai.drafts.show', $draft))->assertRedirect(route('admin.ai.journalist.show', $draft));
        $this->get(route('admin.ai.agents.edit', 'journalist'))->assertRedirect(route('admin.ai.journalist.index'));

        $this->put(route('admin.ai.journalist.settings'), ['schedule_on' => 1, 'articles_per_day' => 3, 'times' => ['08:00', '14:00', '19:30', '', ''], 'categories' => ['news', 'on_this_day'],
            'monthly_budget_usd' => 25, 'daily_request_limit' => 40, 'max_searches' => 6, 'min_sources' => 3, 'min_confidence' => 85, 'similarity_limit' => 35, 'auto_publish_delay_hours' => 2, 'fact_check' => 1])
            ->assertSessionHas('success');
        $agent = app(JournalistAgent::class)->agent();
        $this->assertSame(['08:00', '14:00', '19:30'], app(JournalistAgent::class)->slots($agent));
        $this->assertSame('25.00', (string) $agent->monthly_budget_usd);
        $this->assertFalse((bool) $agent->cfg('auto_publish'), 'Saving settings never turns on automatic publishing.');

        $media = Media::create(['disk' => 'public', 'path' => 'z.jpg', 'filename' => 'z.jpg', 'original_name' => 'z.jpg', 'mime_type' => 'image/jpeg', 'extension' => 'jpg', 'size' => 1]);
        $this->put(route('admin.media.update', $media), ['license' => 'unknown', 'rights_confirmed' => 1])->assertRedirect();
        $this->assertFalse($media->fresh()->rights_confirmed, '“Unknown” rights can never be confirmed.');
        $this->put(route('admin.media.update', $media), ['license' => 'own', 'credit' => 'ExYu Radio', 'rights_confirmed' => 1]);
        $this->assertTrue($media->fresh()->hasUsageRights());
    }
}
