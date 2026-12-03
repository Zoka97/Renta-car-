<?php

namespace Tests\Feature;

use App\Models\AiAgent;
use App\Models\AiTopic;
use App\Models\Article;
use App\Models\Artist;
use App\Models\LinkCheck;
use App\Models\Media;
use App\Models\SearchConsoleStat;
use App\Models\SeoAudit;
use App\Models\SeoReport;
use App\Models\SeoSuggestion;
use App\Services\Ai\AiGateway;
use App\Services\Ai\SeoManagerAgent;
use App\Services\Seo\DuplicateFinder;
use App\Services\Seo\InternalLinkSuggester;
use App\Services\Seo\LinkChecker;
use App\Services\Seo\SearchConsole;
use App\Services\Seo\SeoAnalyzer;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FakeAiGateway;
use Tests\TestCase;

class AdvancedSeoTest extends TestCase
{
    private function article(string $title, string $body, array $seo = [], array $attrs = []): Article
    {
        $a = Article::create($attrs + ['title' => ['sr' => $title], 'slug' => ['sr' => \Illuminate\Support\Str::slug($title).'-'.uniqid()], 'body' => ['sr' => $body],
            'status' => 'published', 'published_at' => now()->subHour(), 'version' => 1]);
        if ($seo) {
            $a->seo()->create($seo + ['locale' => 'sr', 'robots_index' => true, 'robots_follow' => true]);
        }

        return $a;
    }

    private function words(int $n, string $extra = ''): string
    {
        return '<p>'.$extra.' '.implode(' ', array_map(fn ($i) => ['muzika', 'ploča', 'koncert', 'pesma', 'scena', 'album'][$i % 6].$i, range(1, $n))).'.</p>';
    }

    private function codes(array $r): array
    {
        return array_column($r['issues'], 'code');
    }

    private function fakeAi(): FakeAiGateway
    {
        $ai = new FakeAiGateway;
        $this->app->instance(AiGateway::class, $ai);
        $this->setting('ai.enabled', true, 'ai');
        AiAgent::for(AiAgent::SEO)->update(['is_enabled' => true, 'mode' => 'manual']);

        return $ai;
    }

    public function test_analyzer_scores_content_with_measurable_checks(): void
    {
        $weak = $this->article('Kratko', '<p>Samo par reči.</p><img src="/x.jpg">');
        $r = app(SeoAnalyzer::class)->analyze($weak, 'sr');
        foreach (['description_missing', 'keyword_missing', 'thin_content', 'no_internal_links', 'img_alt', 'no_image', 'title_short'] as $c) {
            $this->assertContains($c, $this->codes($r), $c);
        }
        $this->assertLessThan(50, $r['score']);

        $good = $this->article('Novi talas u Beogradu osamdesetih godina', $this->words(400, 'Novi talas je promenio scenu. <a href="/sr/magazin/x">više</a>').'<h2>Podnaslov</h2>',
            ['title' => 'Novi talas: kako je promenio beogradsku scenu', 'description' => 'Priča o tome kako je novi talas osamdesetih promenio muzičku scenu Beograda, od klubova do ploča i koncerata.', 'focus_keyword' => 'novi talas'],
            ['cover_media_id' => null]);
        $r2 = app(SeoAnalyzer::class)->analyze($good, 'sr');
        $this->assertNotContains('description_missing', $this->codes($r2));
        $this->assertNotContains('keyword_intro', $this->codes($r2));
        $this->assertNotContains('no_internal_links', $this->codes($r2));
        $this->assertSame(1, $r2['internal_links']);
        $this->assertGreaterThan($r['score'], $r2['score']);

        // The same SEO title on another item is reported as an error.
        $this->article('Drugi', $this->words(50), ['title' => 'Novi talas: kako je promenio beogradsku scenu']);
        $this->assertContains('duplicate_title', $this->codes(app(SeoAnalyzer::class)->analyze($good, 'sr')));
    }

    public function test_audit_command_pages_and_cleanup(): void
    {
        $a = $this->article('Članak za analizu', $this->words(120));
        $this->artisan('exyu:seo-audit')->assertSuccessful();
        $this->assertTrue(SeoAudit::where('auditable_id', $a->id)->where('auditable_type', $a->getMorphClass())->exists());

        $this->actingAsAdmin();
        foreach (['admin.seo.audits', 'admin.seo.links', 'admin.seo.duplicates', 'admin.seo.alt', 'admin.seo.gsc', 'admin.seo.reports', 'admin.seo.index'] as $r) {
            $this->get(route($r))->assertOk();
        }
        $this->get(route('admin.seo.audits'))->assertSee('Članak za analizu');
        $this->get(route('admin.seo.edit', ['article', $a->id]))->assertOk()->assertSee('SEO analiza')->assertSee('Predlozi internih linkova');
        $this->get(route('admin.seo.gsc'))->assertSee('Not Connected');

        $a->update(['status' => 'draft']);
        $this->artisan('exyu:seo-audit');
        $this->assertFalse(SeoAudit::where('auditable_id', $a->id)->where('auditable_type', $a->getMorphClass())->exists());
    }

    public function test_link_checker_reports_broken_only_after_two_failures_and_skips_private_addresses(): void
    {
        Http::fake([
            'ok.example/*' => Http::response('', 200),
            'gone.example/*' => Http::response('', 404),
            'blocked.example/*' => Http::response('', 403),
            'moved.example/*' => Http::response('', 301, ['Location' => 'https://ok.example/new']),
            'localhost/*' => Http::response('', 200),
            '*' => Http::response('', 500),
        ]);
        $a = $this->article('Linkovi', '<p><a href="https://ok.example/a">ok</a> <a href="https://gone.example/x">gone</a> <a href="https://blocked.example/">b</a>
            <a href="https://moved.example/old">m</a> <a href="/sr/kontakt">int</a> <a href="mailto:a@b.c">mail</a> <a href="#top">top</a> <a href="http://10.0.0.5/admin">priv</a></p>');
        $c = app(LinkChecker::class);
        [$found] = $c->collect();
        $this->assertSame(6, $found);
        $c->checkDue();
        $res = LinkCheck::pluck('result', 'url');
        $this->assertSame('ok', $res['https://ok.example/a']);
        $this->assertSame('retry', $res['https://gone.example/x'], 'One failure is not reported as broken.');
        $this->assertSame('unverified', $res['https://blocked.example/']);
        $this->assertSame('ok', $res['https://moved.example/old']);
        $this->assertSame('ok', $res['http://localhost/sr/kontakt']);
        $this->assertSame('unverified', $res['http://10.0.0.5/admin']);
        Http::assertNotSent(fn (HttpRequest $r) => str_contains($r->url(), '10.0.0.5'));

        $gone = LinkCheck::where('url', 'https://gone.example/x')->first();
        $c->check($gone);
        $this->assertSame('broken', $gone->fresh()->result);
        $this->assertSame('Linkovi', $gone->sources[0]['title']);
        $this->assertContains('broken_links', $this->codes(app(SeoAnalyzer::class)->analyze($a, 'sr')));

        $this->actingAsAdmin();
        $this->get(route('admin.seo.links', ['result' => 'broken']))->assertOk()->assertSee('gone.example');
        $this->post(route('admin.seo.links.ignore', $gone))->assertRedirect();
        $this->assertTrue($gone->fresh()->is_ignored);

        $a->update(['body' => ['sr' => '<p><a href="https://ok.example/a">ok</a></p>']]);
        $c->collect();
        $this->assertSame(1, LinkCheck::count(), 'Links no longer in content are removed.');
    }

    public function test_duplicates_and_internal_link_suggestions(): void
    {
        $body = $this->words(200, 'Riblja Čorba je snimila ploču.');
        $a = $this->article('Istorija grupe Riblja Čorba', $body, ['title' => 'Isti naslov', 'focus_keyword' => 'riblja čorba']);
        $b = $this->article('Istorija grupe Riblja Čorba (2)', $body, ['title' => 'Isti naslov']);
        $this->article('Nešto sasvim drugo', '<p>'.implode(' ', array_map(fn ($i) => 'disko'.$i.' ritam'.($i * 7), range(1, 150))).'</p>');
        $pairs = app(DuplicateFinder::class)->articles();
        $this->assertCount(1, $pairs);
        $this->assertEqualsCanonicalizing([$a->id, $b->id], [$pairs[0]['a']->id, $pairs[0]['b']->id]);
        $this->assertCount(1, app(DuplicateFinder::class)->meta());

        $artist = Artist::create(['name' => 'Riblja Čorba', 'slug' => 'riblja-corba-'.uniqid(), 'kind' => 'band']);
        $s = collect(app(InternalLinkSuggester::class)->suggest($b, 'sr'));
        $this->assertTrue($s->contains('url', $artist->url('sr')));
        $this->assertTrue($s->contains('url', $a->url('sr')), 'Article whose focus keyword is mentioned is suggested.');
        $b->update(['body' => ['sr' => $body.'<p><a href="'.$artist->url('sr').'">Riblja Čorba</a></p>']]);
        $this->assertFalse(collect(app(InternalLinkSuggester::class)->suggest($b->fresh(), 'sr'))->contains('url', $artist->url('sr')));
    }

    public function test_search_console_oauth_flow_and_sync(): void
    {
        Http::fake(function (HttpRequest $r) {
            if (str_contains($r->url(), 'oauth2.googleapis.com/token')) {
                return Http::response(['access_token' => 'acc', 'refresh_token' => 'ref', 'expires_in' => 3600]);
            }
            if (str_ends_with($r->url(), '/webmasters/v3/sites')) {
                return Http::response(['siteEntry' => [['siteUrl' => 'sc-domain:exyu.test', 'permissionLevel' => 'siteOwner'], ['siteUrl' => 'https://x.test/', 'permissionLevel' => 'siteUnverifiedUser']]]);
            }
            if (str_contains($r->url(), 'searchAnalytics/query')) {
                return $r['dimensions'] === ['date']
                    ? Http::response(['rows' => [['keys' => [$r['startDate']], 'clicks' => 10, 'impressions' => 200, 'ctr' => 0.05, 'position' => 8.5]]])
                    : Http::response(['rows' => [['keys' => ['https://exyu.test/sr/a', 'yu rock'], 'clicks' => 4, 'impressions' => 100, 'ctr' => 0.04, 'position' => 6.2]]]);
            }

            return Http::response('', 404);
        });
        $this->actingAsAdmin();
        $this->put(route('admin.seo.gsc.client'), ['client_id' => 'abc.apps.googleusercontent.com', 'client_secret' => 'tajna'])->assertRedirect();
        $gsc = app(SearchConsole::class);
        $this->assertTrue($gsc->configured());
        $this->assertNotSame('tajna', setting('seo.gsc_client_secret'), 'Secret is stored encrypted.');

        $res = $this->post(route('admin.seo.gsc.connect'));
        $this->assertStringStartsWith(SearchConsole::AUTH_URL, $res->headers->get('Location'));
        $this->assertStringContainsString('webmasters.readonly', urldecode($res->headers->get('Location')));
        $state = session('gsc_oauth_state');

        $this->get(route('admin.seo.gsc.callback', ['state' => 'wrong', 'code' => 'c']))->assertSessionHas('error');
        $this->assertFalse($gsc->connected());
        $this->withSession(['gsc_oauth_state' => $state])->get(route('admin.seo.gsc.callback', ['state' => $state, 'code' => 'c']))->assertSessionHas('success');
        $this->assertTrue($gsc->connected());

        $this->get(route('admin.seo.gsc'))->assertOk()->assertSee('sc-domain:exyu.test')->assertDontSee('https://x.test/');
        $this->post(route('admin.seo.gsc.property'), ['property' => 'https://evil.test/'])->assertStatus(422);
        $this->post(route('admin.seo.gsc.property'), ['property' => 'sc-domain:exyu.test'])->assertRedirect();

        $this->assertSame(31, $gsc->sync(40), 'First import: the last 30 finished days.');
        $this->assertSame(62, SearchConsoleStat::count());
        $sum = $gsc->summary(now()->subDays(9), now()->subDays(3));
        $this->assertSame(70, $sum['clicks']);
        $this->assertSame('yu rock', $sum['queries'][0]['query']);
        $this->assertSame(0, $gsc->sync(10), 'Nothing new until another day is finished.');
        $this->get(route('admin.seo.gsc'))->assertOk()->assertSee('yu rock');

        $this->post(route('admin.seo.gsc.disconnect'))->assertRedirect();
        $this->assertFalse($gsc->connected());
        $this->assertSame(62, SearchConsoleStat::count(), 'Imported data stays after disconnecting.');
        $this->delete(route('admin.seo.gsc.purge'))->assertRedirect();
        $this->assertSame(0, SearchConsoleStat::count());
    }

    public function test_ai_meta_suggestion_waits_for_approval_and_kill_switch_stops_it(): void
    {
        $ai = $this->fakeAi();
        $a = $this->article('Bijelo Dugme i Sarajevo', $this->words(300), ['description' => 'Postojeći opis koji ostaje.']);
        $ai->json(['seo_title' => 'Bijelo Dugme: priča o sarajevskom rok bendu', 'meta_description' => 'AI opis.', 'focus_keyword' => 'bijelo dugme', 'recommendations' => ['Dodajte podnaslove.']]);
        $this->actingAsAdmin();
        $this->post(route('admin.seo.assistant.run'), ['task' => 'meta', 'type' => 'article', 'id' => $a->id, 'locale' => 'sr'])->assertSessionHas('success');
        $s = SeoSuggestion::where('kind', 'meta')->firstOrFail();
        $this->assertSame('pending', $s->status);
        $this->assertNull($a->seoFor('sr')->title, 'Nothing changes before approval.');
        $this->assertStringContainsString('Bijelo Dugme i Sarajevo', $ai->requests[0]->prompt);

        $this->get(route('admin.seo.assistant'))->assertOk()->assertSee('Bijelo Dugme: priča');
        $this->post(route('admin.seo.assistant.decide', $s), ['action' => 'apply', 'seo_title' => 'Urednički naslov o Bijelom Dugmetu', 'meta_description' => 'Urednik je promenio opis.', 'focus_keyword' => 'bijelo dugme'])->assertSessionHas('success');
        $seo = $a->fresh()->seoFor('sr');
        $this->assertSame('Urednički naslov o Bijelom Dugmetu', $seo->title);
        $this->assertSame('Urednik je promenio opis.', $seo->description);
        $this->assertSame('applied', $s->fresh()->status);

        // Automatic mode may only fill EMPTY fields, and only when explicitly allowed.
        $b = $this->article('Drugi članak', $this->words(100), ['description' => 'Ručni opis.']);
        $agent = AiAgent::for(AiAgent::SEO);
        $agent->update(['mode' => 'auto', 'config' => array_merge((array) $agent->config, ['auto_fill_empty_meta' => true])]);
        $ai->json(['seo_title' => 'AI naslov za drugi članak o muzici', 'meta_description' => 'AI opis koji ne sme da zameni ručni.', 'focus_keyword' => 'muzika', 'recommendations' => []]);
        app(SeoManagerAgent::class)->recommendMeta($b, 'sr');
        $this->assertSame('AI naslov za drugi članak o muzici', $b->fresh()->seoFor('sr')->title);
        $this->assertSame('Ručni opis.', $b->fresh()->seoFor('sr')->description);

        // Kill switch: no AI call at all.
        $this->post(route('admin.ai.agents.kill', AiAgent::for(AiAgent::SEO)));
        $before = count($ai->requests);
        $this->post(route('admin.seo.assistant.run'), ['task' => 'meta', 'type' => 'article', 'id' => $a->id])->assertSessionHas('warning');
        $this->assertCount($before, $ai->requests);
    }

    public function test_ai_alt_sends_the_image_and_waits_for_approval(): void
    {
        Storage::fake('uploads');
        $img = imagecreatetruecolor(20, 20);
        ob_start();
        imagepng($img);
        Storage::disk('uploads')->put('2027/01/cover.png', ob_get_clean());
        $m = Media::create(['disk' => 'uploads', 'path' => '2027/01/cover.png', 'filename' => 'cover.png', 'original_name' => 'idoli-cover.png', 'mime_type' => 'image/png', 'extension' => 'png', 'size' => 100]);
        $ai = $this->fakeAi();
        $ai->json(['alt_sr' => 'Omot albuma sa crvenom pozadinom', 'alt_en' => 'Album cover with a red background', 'unsure' => false]);

        $run = app(SeoManagerAgent::class)->suggestAlt(5);
        $this->assertSame('success', $run->status, (string) $run->error);
        $this->assertCount(1, $ai->requests[0]->images);
        $this->assertSame('image/png', $ai->requests[0]->images[0]['media_type']);
        $this->assertStringContainsString('idoli-cover', $ai->requests[0]->prompt);
        $this->assertSame('', (string) $m->fresh()->t('alt', 'sr', false), 'ALT is not written before approval.');

        $this->actingAsAdmin('seo_manager');
        $this->get(route('admin.seo.alt'))->assertOk()->assertSee('Omot albuma sa crvenom pozadinom');
        $s = SeoSuggestion::where('kind', 'alt')->firstOrFail();
        $this->post(route('admin.seo.assistant.decide', $s), ['action' => 'apply', 'alt' => ['sr' => 'Omot albuma (ispravljeno)', 'en' => 'Album cover']])->assertSessionHas('success');
        $this->assertSame('Omot albuma (ispravljeno)', $m->fresh()->t('alt', 'sr'));
    }

    public function test_ai_topic_ideas_from_content_gaps_go_to_the_registry_without_repeats(): void
    {
        $ai = $this->fakeAi();
        Artist::create(['name' => 'Haustor', 'slug' => 'haustor-'.uniqid(), 'kind' => 'band']);
        AiTopic::create(['title' => 'Priča o grupi Haustor', 'topic_key' => AiTopic::keyFor('Priča o grupi Haustor'), 'status' => 'suggested', 'origin' => 'manual']);
        $ai->json(['topics' => [
            ['title' => 'Priča o grupi Haustor', 'category' => 'bands', 'angle' => 'x', 'reason' => 'Haustor nema članak'],
            ['title' => 'Zagrebačka scena i Haustor', 'category' => 'scenes', 'angle' => 'Scena', 'reason' => 'Haustor nema članak'],
        ]]);
        $run = app(SeoManagerAgent::class)->suggestTopics(5);
        $this->assertSame('success', $run->status, (string) $run->error);
        $this->assertStringContainsString('Haustor', $ai->requests[0]->prompt);
        $this->assertSame(1, AiTopic::where('origin', 'seo')->count());
    }

    public function test_weekly_report_works_without_ai_and_adds_ai_summary_when_enabled(): void
    {
        $this->article('Članak u izveštaju', $this->words(50));
        $this->artisan('exyu:seo-audit');
        $this->artisan('exyu:seo-weekly')->assertSuccessful();
        $r = SeoReport::latest('id')->firstOrFail();
        $this->assertNull($r->ai_summary);
        $this->assertSame(SeoAudit::count(), $r->d('audits.count'));
        $this->assertSame('not_configured', $r->d('gsc_status'));

        $ai = $this->fakeAi();
        $agent = AiAgent::for(AiAgent::SEO);
        $agent->update(['config' => ['frequency' => 'weekly', 'weekly_summary' => true, 'meta_per_run' => 0, 'alt_per_run' => 0, 'topics_per_run' => 0, 'review_duplicates' => false]]);
        $ai->text('Stanje je dobro. Prioritet: dodajte meta opis za „Članak u izveštaju“.');
        $this->artisan('exyu:seo-weekly')->assertSuccessful();
        $r2 = SeoReport::latest('id')->firstOrFail();
        $this->assertStringContainsString('Prioritet', $r2->ai_summary);
        $this->assertStringContainsString('"audits"', $ai->requests[0]->prompt);

        $this->actingAsAdmin('seo_manager');
        $this->get(route('admin.seo.reports.show', $r2))->assertOk()->assertSee('Prioritet')->assertSee('Not Connected');
        $this->post(route('admin.seo.reports.store'))->assertRedirect();
        $this->assertSame(3, SeoReport::count());
    }

    public function test_modules_can_be_disabled_and_ai_seo_depends_on_ai(): void
    {
        $this->actingAsAdmin();
        $this->get(route('admin.seo.assistant'))->assertOk();
        $this->post(route('admin.modules.toggle', 'ai_seo'), ['enabled' => 0]);
        $this->get(route('admin.seo.assistant'))->assertForbidden();
        $this->get(route('admin.seo.audits'))->assertOk();
        $this->post(route('admin.modules.toggle', 'seo_advanced'), ['enabled' => 0]);
        $this->get(route('admin.seo.audits'))->assertForbidden();
        $this->get(route('admin.seo.index'))->assertOk()->assertDontSee('Prosečna SEO ocena');
        // Disabled AI SEO module blocks the agent even when it is enabled.
        $this->fakeAi();
        $this->assertNotNull(app(\App\Services\Ai\AgentRunner::class)->blockReason(AiAgent::for(AiAgent::SEO)));
    }
}
