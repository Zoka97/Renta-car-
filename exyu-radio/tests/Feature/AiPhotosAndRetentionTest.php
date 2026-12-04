<?php

namespace Tests\Feature;

use App\Models\AiAgent;
use App\Models\AiDraft;
use App\Models\Article;
use App\Models\Category;
use App\Models\Media;
use App\Models\Redirect;
use App\Services\Ai\AiGateway;
use App\Services\Ai\ArticleRetention;
use App\Services\Ai\JournalistAgent;
use App\Services\Ai\PhotoFinder;
use App\Services\Ai\WritingStyle;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FakeAiGateway;
use Tests\TestCase;

/** 2.6.0: licensed photos for AI articles, writing style, owner-only automatic publishing and removal of old AI articles. */
class AiPhotosAndRetentionTest extends TestCase
{
    private FakeAiGateway $ai;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ai = new FakeAiGateway;
        $this->app->instance(AiGateway::class, $this->ai);
        $this->setting('ai.enabled', true, 'ai');
        Storage::fake('uploads');
        AiAgent::for(AiAgent::JOURNALIST);
    }

    private function owner(): \App\Models\User
    {
        $u = $this->makeUser('super_admin');
        $u->forceFill(['is_owner' => true])->save();

        return $u;
    }

    private function jpeg(int $w = 900, int $h = 600): string
    {
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, imagecolorallocate($img, 200, 40, 40));
        ob_start();
        imagejpeg($img, null, 80);

        return (string) ob_get_clean();
    }

    private function commons(array $files): array
    {
        $pages = [];
        foreach ($files as $i => [$title, $license]) {
            $pages[] = ['title' => "File:$title.jpg", 'imageinfo' => [[
                'url' => "https://upload.wikimedia.org/full/$i.jpg", 'thumburl' => "https://upload.wikimedia.org/thumb/$i.jpg", 'thumbwidth' => 1600, 'thumbheight' => 1067,
                'descriptionurl' => "https://commons.wikimedia.org/wiki/File:$title.jpg", 'width' => 3000, 'height' => 2000, 'mime' => 'image/jpeg',
                'extmetadata' => ['LicenseShortName' => ['value' => $license], 'Artist' => ['value' => '<a href="//x">Ivan Fotograf</a>'], 'ObjectName' => ['value' => $title]],
            ]]];
        }

        return ['query' => ['pages' => $pages]];
    }

    private function fakeArchives(array $commonsFiles): void
    {
        $jpeg = $this->jpeg();
        Http::fake([
            'commons.wikimedia.org/*' => Http::response($this->commons($commonsFiles)),
            'api.openverse.org/*' => Http::response(['results' => []]),
            'upload.wikimedia.org/*' => Http::response($jpeg, 200, ['Content-Type' => 'image/jpeg']),
        ]);
    }

    private function articleJson(array $photos): array
    {
        $body = fn ($w) => '<h2>Početak</h2><p>'.implode(' ', array_map(fn ($i) => $w.$i, range(1, 230))).'</p><h2>Album</h2><p>'.implode(' ', array_map(fn ($i) => $w.'x'.$i, range(1, 230))).'</p><h2>Posle</h2><p>kraj</p>';
        $loc = fn ($l) => ['title' => "Riblja čorba u Domu omladine $l", 'subtitle' => 'P', 'excerpt' => 'Uvod', 'body_html' => $body($l === 'sr' ? 'rec' : 'word'),
            'seo_title' => "Riblja čorba u Domu omladine ($l)", 'seo_description' => str_repeat('Priča o koncertu grupe Riblja čorba. ', 4), 'slug' => "riblja-corba-dom-omladine-$l",
            'keywords' => ['Riblja čorba'], 'image_alt' => 'Grupa', 'social_post' => 'Objava'];

        return ['sr' => $loc('sr'), 'en' => $loc('en'), 'magazine_category' => '', 'photos' => $photos, 'internal_links' => [],
            'claims' => [['text' => 'Koncert je održan 1981.', 'source_urls' => ['https://sr.wikipedia.org/wiki/Riblja_čorba']]],
            'related' => ['artists' => [], 'albums' => [], 'tracks' => []], 'confidence' => 90, 'uncertain' => []];
    }

    private function sources(): array
    {
        return [['url' => 'https://sr.wikipedia.org/wiki/Riblja_čorba', 'title' => 'Riblja čorba – Vikipedija', 'cited' => null],
            ['url' => 'https://www.discogs.com/artist/riblja-corba-with-a-very-long-url-that-used-to-break-the-mobile-layout-of-the-magazine', 'title' => '', 'cited' => null]];
    }

    // ------------------------------------------------------------------ licenses and search

    public function test_only_licenses_that_allow_use_on_the_site_are_accepted(): void
    {
        $this->assertSame('cc', PhotoFinder::license('CC BY-SA 4.0')['key']);
        $this->assertSame('CC BY-SA 4.0', PhotoFinder::license('CC BY-SA 4.0')['label']);
        $this->assertSame('CC BY 2.0', PhotoFinder::license('by', '2.0')['label']);
        $this->assertSame('public_domain', PhotoFinder::license('Public domain')['key']);
        $this->assertSame('public_domain', PhotoFinder::license('cc0')['key']);
        foreach (['CC BY-NC 2.0', 'by-nc-sa', 'CC BY-ND 4.0', 'by-nd', 'Fair use', 'All rights reserved', 'GFDL', ''] as $bad) {
            $this->assertNull(PhotoFinder::license($bad), $bad);
        }
    }

    public function test_search_skips_non_free_files_and_reads_author_and_license(): void
    {
        $this->fakeArchives([['Riblja Corba 1981', 'CC BY-SA 3.0'], ['Riblja Corba promo', 'CC BY-NC 2.0']]);
        $found = app(PhotoFinder::class)->search('Riblja Čorba');
        $this->assertCount(1, $found);
        $this->assertSame('commons', $found[0]['source']);
        $this->assertSame('Ivan Fotograf', $found[0]['author'], 'HTML is removed from the author.');
        $this->assertSame('CC BY-SA 3.0', $found[0]['license']);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'commons.wikimedia.org') && $r->hasHeader('User-Agent'));
    }

    // ------------------------------------------------------------------ journalist with photos

    public function test_journalist_adds_a_verified_cover_and_inline_photos_with_credit(): void
    {
        Category::create(['name' => ['sr' => 'Istorija', 'en' => 'History'], 'slug' => ['sr' => 'istorija', 'en' => 'history'], 'is_active' => true]);
        $this->fakeArchives([['Riblja Corba 1981', 'CC BY-SA 3.0'], ['Dom omladine Beograd', 'CC BY 4.0']]);
        $plan = [
            ['role' => 'cover', 'subject' => 'Riblja čorba na sceni', 'queries' => ['Riblja Čorba'], 'caption_sr' => 'Riblja čorba 1981.', 'caption_en' => 'Riblja čorba in 1981.'],
            ['role' => 'inline', 'subject' => 'Dom omladine u Beogradu', 'queries' => ['Dom omladine Beograd'], 'caption_sr' => 'Dom omladine', 'caption_en' => 'Youth Centre'],
        ];
        $this->ai->text("notes\nTOPIC: Riblja čorba u Domu omladine", $this->sources(), 2)
            ->json($this->articleJson($plan))
            // vision: cover – first candidate fits; inline – the AI sees that candidate 1 is NOT the venue, candidate 2 is
            ->json(['photos' => [['index' => 1, 'fits' => true, 'confidence' => 90, 'alt_sr' => 'Grupa na sceni', 'alt_en' => 'Band on stage'], ['index' => 2, 'fits' => false, 'confidence' => 10, 'alt_sr' => '', 'alt_en' => '']]])
            ->json(['photos' => [['index' => 1, 'fits' => true, 'confidence' => 85, 'alt_sr' => 'Zgrada Doma omladine', 'alt_en' => 'Youth Centre building']]])
            ->json(['claims' => [['index' => 1, 'status' => 'confirmed', 'note' => '']], 'language' => ['sr' => [], 'en' => []]]);

        $run = app(JournalistAgent::class)->write('album_stories');
        $this->assertSame('success', $run->status, (string) $run->error);
        $this->assertStringContainsString('WRITING STYLE', $this->ai->requests[1]->system, 'The writing style goes into the writing prompt.');
        $this->assertCount(2, $this->ai->requests[2]->images, 'The AI looks at every candidate photo.');

        $draft = AiDraft::agent(AiAgent::JOURNALIST)->firstOrFail();
        $article = $draft->article();
        $cover = $article->cover;
        $this->assertNotNull($cover, 'Cover photo set.');
        $this->assertSame('cc', $cover->license);
        $this->assertTrue($cover->hasUsageRights());
        $this->assertSame('ai-foto', $cover->folder);
        $this->assertStringContainsString('Ivan Fotograf, CC BY-SA 3.0 (Wikimedia Commons)', $cover->credit);
        $this->assertSame('https://commons.wikimedia.org/wiki/File:Riblja Corba 1981.jpg', $cover->source_url);
        $this->assertSame('Grupa na sceni', $cover->t('alt', 'sr'));
        $this->assertArrayHasKey('small', $cover->variants);
        $this->assertStringEndsWith('.webp', $cover->variants['small']);
        Storage::disk('uploads')->assertExists($cover->path);

        $body = $article->t('body', 'sr');
        $this->assertSame(1, substr_count($body, '<figure class="exyu-figure">'), 'One inline photo.');
        $this->assertStringContainsString('Foto: Ivan Fotograf, CC BY 4.0', $body);
        $this->assertLessThan(strpos($body, '<h2>Posle'), strpos($body, '<figure'), 'Photos go between sections, not after the sources.');
        $this->assertStringContainsString('Photo: Ivan Fotograf', $article->t('body', 'en'));
        $this->assertCount(2, $draft->seo['photos']);

        // Sources are short links – no long URL is printed in the text (mobile overflow).
        $this->assertStringContainsString('>Riblja čorba – Vikipedija</a>', $body);
        $this->assertStringNotContainsString('– https://', $body);
        $this->assertStringNotContainsString('>https://www.discogs.com', $body);

        $this->assertSame('pass', collect($draft->quality['checks'])->firstWhere('key', 'photo')['state']);

        // The public page shows the photo credit and the figure.
        $article->forceFill(['status' => 'published', 'published_at' => now(), 'translation_status' => ['sr' => 'published', 'en' => 'published']])->save();
        $this->get($article->url('sr'))->assertOk()->assertSee('exyu-figure', false)->assertSee('Ivan Fotograf')->assertSee('exyu-credit', false);
    }

    public function test_no_photo_is_used_when_the_ai_finds_no_match(): void
    {
        $this->fakeArchives([['Some other band', 'CC BY 4.0']]);
        $this->ai->text("notes\nTOPIC: Riblja čorba u Domu omladine", $this->sources(), 2)
            ->json($this->articleJson([['role' => 'cover', 'subject' => 'Riblja čorba', 'queries' => ['Riblja Čorba'], 'caption_sr' => '', 'caption_en' => '']]))
            ->json(['photos' => [['index' => 1, 'fits' => false, 'confidence' => 95, 'alt_sr' => '', 'alt_en' => '']]])
            ->json(['claims' => [], 'language' => ['sr' => [], 'en' => []]]);

        $this->assertSame('success', app(JournalistAgent::class)->write('album_stories')->status);
        $article = AiDraft::agent(AiAgent::JOURNALIST)->firstOrFail()->article();
        $this->assertNull($article->cover_media_id, 'Never a wrong photo.');
        $this->assertSame(0, Media::count(), 'Nothing is downloaded when no photo fits.');
        $this->assertStringNotContainsString('<figure', $article->t('body', 'sr'));
    }

    public function test_photo_search_can_be_switched_off(): void
    {
        $this->setting('ai.photo_sources', [], 'ai');
        Http::fake();
        $this->ai->text("notes\nTOPIC: Riblja čorba u Domu omladine", $this->sources(), 2)
            ->json($this->articleJson([['role' => 'cover', 'subject' => 'Riblja čorba', 'queries' => ['Riblja Čorba'], 'caption_sr' => '', 'caption_en' => '']]))
            ->json(['claims' => [], 'language' => ['sr' => [], 'en' => []]]);

        $this->assertSame('success', app(JournalistAgent::class)->write('album_stories')->status);
        Http::assertNothingSent();
    }

    public function test_figures_are_spread_between_sections(): void
    {
        $html = '<h2>A</h2><p>a</p><h2>B</h2><p>b</p><h2>C</h2><p>c</p><h3>Izvori</h3><ul><li>x</li></ul>';
        $out = PhotoFinder::insertFigures($html, ['<figure>1</figure>', '<figure>2</figure>']);
        $this->assertSame('<h2>A</h2><p>a</p><figure>1</figure><h2>B</h2><p>b</p><figure>2</figure><h2>C</h2><p>c</p><h3>Izvori</h3><ul><li>x</li></ul>', $out);
        $plain = PhotoFinder::insertFigures('<p>1</p><p>2</p><p>3</p><p>4</p><p>5</p>', ['<figure>1</figure>']);
        $this->assertStringContainsString('<p>2</p><figure>1</figure><p>3</p>', $plain);
    }

    public function test_writing_style_options(): void
    {
        $this->assertStringContainsString('radio host', WritingStyle::instruction('relaxed'));
        $this->assertStringContainsString('measured', WritingStyle::instruction('professional'));
        foreach (array_keys(WritingStyle::OPTIONS) as $s) {
            $this->assertStringContainsString('never changes the facts', WritingStyle::instruction($s));
        }
        $this->assertSame('auto', WritingStyle::of(AiAgent::for(AiAgent::JOURNALIST)), 'AI chooses by default.');
    }

    // ------------------------------------------------------------------ automatic publishing

    public function test_owner_can_enable_automatic_publishing_without_prior_reviews(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner, 'web')->withSession(['2fa_passed' => true]);
        $this->post(route('admin.ai.journalist.auto-publish'), ['enabled' => 1, 'confirm' => 1, 'without_photo' => 1])->assertSessionHas('success');
        $this->assertTrue((bool) app(JournalistAgent::class)->agent()->cfg('auto_publish'));

        $other = $this->makeUser('super_admin');
        $this->assertNotNull(app(JournalistAgent::class)->autoPublishBlocker($other), 'Other Super Admins still need 3 reviewed articles.');
    }

    public function test_journalist_settings_save_style_photos_and_discard_days(): void
    {
        $this->actingAsAdmin();
        $this->get(route('admin.ai.journalist.index'))->assertOk()->assertSee('name="writing_style"', false)->assertSee('name="photos_max"', false);
        $this->put(route('admin.ai.journalist.settings'), ['schedule_on' => 1, 'articles_per_day' => 2, 'times' => ['07:00', '12:00'], 'categories' => ['news'],
            'monthly_budget_usd' => 15, 'daily_request_limit' => 30, 'max_searches' => 8, 'min_sources' => 3, 'min_confidence' => 85, 'similarity_limit' => 35, 'auto_publish_delay_hours' => 0,
            'writing_style' => 'professional', 'photos_max' => 3, 'discard_failed_after_days' => 0])->assertSessionHas('success');
        $agent = app(JournalistAgent::class)->agent();
        $this->assertSame('professional', $agent->cfg('writing_style'));
        $this->assertFalse((bool) $agent->cfg('photos'), 'Photos switched off (checkbox not sent).');
        $this->assertSame(3, $agent->cfg('photos_max'));
        $this->assertSame(0, $agent->cfg('discard_failed_after_days'));
        $this->put(route('admin.ai.journalist.settings'), ['articles_per_day' => 2, 'times' => ['07:00', '12:00'], 'categories' => ['news'], 'monthly_budget_usd' => 15, 'daily_request_limit' => 30,
            'max_searches' => 8, 'min_sources' => 3, 'min_confidence' => 85, 'similarity_limit' => 35, 'auto_publish_delay_hours' => 0, 'writing_style' => 'banana'])->assertSessionHasErrors('writing_style');
    }

    public function test_drafts_that_keep_failing_are_discarded_after_n_days(): void
    {
        $j = app(JournalistAgent::class);
        $agent = $j->agent();
        $agent->forceFill(['config' => array_merge((array) $agent->config, ['auto_publish' => true, 'discard_failed_after_days' => 5])])->save();
        $article = Article::create(['title' => ['sr' => 'Slab'], 'slug' => ['sr' => 'slab'], 'body' => ['sr' => '<p>x</p>'], 'status' => 'draft']);
        $old = AiDraft::create(['agent' => 'journalist', 'type' => 'article', 'content' => [], 'status' => 'pending_approval', 'confidence' => 40,
            'published_type' => $article->getMorphClass(), 'published_id' => $article->id]);
        $old->forceFill(['created_at' => now()->subDays(6)])->save();
        $new = AiDraft::create(['agent' => 'journalist', 'type' => 'article', 'content' => [], 'status' => 'pending_approval', 'confidence' => 40]);

        $this->assertSame(1, $j->discardFailed());
        $this->assertSame('rejected', $old->fresh()->status);
        $this->assertTrue($article->fresh()->trashed(), 'The article goes to the trash (it can be restored).');
        $this->assertSame('pending_approval', $new->fresh()->status);

        $agent->forceFill(['config' => array_merge((array) $agent->config, ['auto_publish' => false])])->save();
        $new->forceFill(['created_at' => now()->subDays(30)])->save();
        $this->assertSame(0, $j->discardFailed(), 'Without automatic publishing nothing is discarded.');
    }

    public function test_only_the_owner_turns_on_automatic_publishing_of_historian_articles(): void
    {
        $agent = AiAgent::for(AiAgent::HISTORIAN);
        $payload = ['mode' => 'manual', 'daily_request_limit' => 50, 'monthly_budget_usd' => 10, 'config' => ['frequency' => 'off', 'run_hour' => 6, 'auto_publish_articles' => 1, 'writing_style' => 'relaxed', 'photos' => 1, 'photos_max' => 9]];

        $this->actingAsAdmin();
        $this->put(route('admin.ai.agents.update', $agent), $payload)->assertSessionHas('success');
        $agent->refresh();
        $this->assertFalse((bool) $agent->cfg('auto_publish_articles'), 'A Super Admin who is not the owner cannot turn it on.');
        $this->assertSame('relaxed', $agent->cfg('writing_style'));
        $this->assertSame(5, $agent->cfg('photos_max'));

        $owner = $this->owner();
        $this->actingAs($owner, 'web')->withSession(['2fa_passed' => true]);
        $this->get(route('admin.ai.agents.edit', $agent))->assertOk()->assertSee('data-historian-auto="off"', false);
        $this->put(route('admin.ai.agents.update', $agent), $payload)->assertSessionHas('success');
        $this->assertTrue((bool) $agent->fresh()->cfg('auto_publish_articles'));
    }

    // ------------------------------------------------------------------ retention

    private function aiArticle(int $daysAgo, array $attrs = []): Article
    {
        static $n = 0;
        $n++;
        $article = Article::create(array_merge(['title' => ['sr' => "Stari članak $n"], 'slug' => ['sr' => "stari-clanak-$n"], 'body' => ['sr' => '<p>tekst</p>'],
            'status' => 'published', 'published_at' => now()->subDays($daysAgo), 'translation_status' => ['sr' => 'published']], $attrs));
        AiDraft::create(['agent' => 'journalist', 'type' => 'article', 'content' => [], 'status' => 'published', 'confidence' => 90,
            'published_type' => $article->getMorphClass(), 'published_id' => $article->id]);

        return $article;
    }

    private function photo(): Media
    {
        return app(\App\Services\MediaService::class)->storeFromString($this->jpeg(), 'foto', PhotoFinder::FOLDER);
    }

    public function test_old_ai_articles_and_their_unused_photos_are_deleted(): void
    {
        $this->setting('ai.retention_enabled', true, 'ai');
        $this->setting('ai.retention_days', 30, 'ai');
        $cover = $this->photo();
        $inline = $this->photo();
        $shared = $this->photo();
        $old = $this->aiArticle(40, ['cover_media_id' => $cover->id]);
        $old->forceFill(['body' => ['sr' => '<p>a</p>'.PhotoFinder::figureHtml($inline, 'x', 'sr').PhotoFinder::figureHtml($shared, 'y', 'sr')]])->save();
        $human = Article::create(['title' => ['sr' => 'Ljudski'], 'slug' => ['sr' => 'ljudski'], 'body' => ['sr' => '<p>b</p>'], 'status' => 'published',
            'published_at' => now()->subDays(400), 'cover_media_id' => $shared->id]);
        $fresh = $this->aiArticle(10);
        $featured = $this->aiArticle(90, ['is_featured' => true]);
        $url = $old->url('sr');
        $this->get($url)->assertOk();

        $out = app(ArticleRetention::class)->run();
        $this->assertSame(1, $out['articles']);
        $this->assertSame(2, $out['photos'], 'The photo used by another article stays.');
        $this->assertGreaterThan(0, $out['bytes']);
        $this->assertTrue($old->fresh()->trashed());
        $this->assertNull(Media::find($cover->id));
        $this->assertNull(Media::find($inline->id));
        Storage::disk('uploads')->assertMissing($cover->path);
        foreach ($cover->variants as $v) {
            Storage::disk('uploads')->assertMissing($v);
        }
        $this->assertNotNull(Media::find($shared->id));
        $this->assertFalse($human->fresh()->trashed(), 'Articles written by people are never removed.');
        $this->assertFalse($fresh->fresh()->trashed());
        $this->assertFalse($featured->fresh()->trashed(), 'Featured articles are protected.');

        $this->get($url)->assertStatus(410)->assertSee('Ovaj članak je uklonjen');
        $this->assertSame(410, Redirect::where('from_path', Redirect::normalizePath($url))->value('status_code'));
        $this->get(route('sitemap'))->assertDontSee($url);
        $this->assertNotNull(json_decode((string) setting('ai.retention_last'), true));
    }

    public function test_photos_in_the_text_are_found_by_any_variant(): void
    {
        $m = app(\App\Services\MediaService::class)->storeFromString($this->jpeg(1200, 800), 'velika', PhotoFinder::FOLDER);
        $this->assertArrayHasKey('medium', $m->variants);
        $a = Article::create(['title' => ['sr' => 'V'], 'slug' => ['sr' => 'v'], 'body' => ['sr' => PhotoFinder::figureHtml($m, 'x', 'sr'), 'en' => '<img src="'.$m->url('thumb').'">'], 'status' => 'draft']);
        $this->assertStringContainsString('-medium.webp', $a->t('body', 'sr'));
        $this->assertSame([$m->id], PhotoFinder::articleMediaIds($a));
    }

    public function test_archive_mode_keeps_the_text_and_removes_photos(): void
    {
        $this->setting('ai.retention_enabled', true, 'ai');
        $this->setting('ai.retention_days', 30, 'ai');
        $this->setting('ai.retention_mode', 'archive', 'ai');
        $cover = $this->photo();
        $inline = $this->photo();
        $a = $this->aiArticle(60, ['cover_media_id' => $cover->id]);
        $a->forceFill(['body' => ['sr' => '<p>tekst ostaje</p>'.PhotoFinder::figureHtml($inline, 'x', 'sr')]])->save();

        $out = app(ArticleRetention::class)->run();
        $this->assertSame(['articles' => 1, 'photos' => 2], array_intersect_key($out, ['articles' => 1, 'photos' => 1]));
        $a->refresh();
        $this->assertFalse($a->trashed());
        $this->assertNull($a->cover_media_id);
        $this->assertSame('<p>tekst ostaje</p>', $a->t('body', 'sr'));
        $this->assertSame(0, app(ArticleRetention::class)->run()['articles'], 'Archived once only.');
        $this->get($a->url('sr'))->assertOk();
    }

    public function test_retention_is_off_by_default_and_days_are_limited_to_180(): void
    {
        $this->aiArticle(400);
        $this->assertSame(0, app(ArticleRetention::class)->run()['articles']);
        $this->assertSame(1, app(ArticleRetention::class)->run(true)['articles'], 'Dry run only lists.');
        $this->assertSame(1, Article::count());

        $this->actingAsAdmin();
        $this->put(route('admin.ai.content-settings'), ['photo_sources' => ['commons'], 'retention_enabled' => 1, 'retention_days' => 365, 'retention_mode' => 'delete', 'retention_protect_views' => 0])
            ->assertSessionHasErrors('retention_days');
        $this->put(route('admin.ai.content-settings'), ['photo_sources' => ['commons'], 'retention_enabled' => 1, 'retention_days' => 120, 'retention_mode' => 'delete', 'retention_protect_views' => 500, 'retention_protect_featured' => 1])
            ->assertSessionHas('success');
        $cfg = ArticleRetention::config();
        $this->assertTrue($cfg['enabled']);
        $this->assertSame(120, $cfg['days']);
        $this->assertSame(500, $cfg['protect_views']);
        $this->assertSame(['commons'], PhotoFinder::enabledSources());
        $this->get(route('admin.ai.index'))->assertOk()->assertSee('data-retention="on"', false);

        // An administrator (not Super Admin) cannot change the deletion rules.
        $this->actingAsAdmin('administrator');
        $this->put(route('admin.ai.content-settings'), ['retention_days' => 5, 'retention_mode' => 'delete', 'retention_protect_views' => 0]);
        $this->assertSame(120, ArticleRetention::config()['days']);
    }
}
