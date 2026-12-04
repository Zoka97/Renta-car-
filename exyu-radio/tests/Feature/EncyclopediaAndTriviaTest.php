<?php

namespace Tests\Feature;

use App\Models\AiAgent;
use App\Models\AiDraft;
use App\Models\AiRun;
use App\Models\AiTopic;
use App\Models\Album;
use App\Models\Article;
use App\Models\Artist;
use App\Models\ArtistMember;
use App\Models\EncyclopediaSource;
use App\Models\EncyclopediaSuggestion;
use App\Models\MediaReference;
use App\Models\VideoEmbed;
use App\Services\Ai\AiGateway;
use App\Services\Ai\EncyclopediaCurator;
use App\Services\Ai\HistorianAgent;
use App\Services\Ai\TriviaAgent;
use App\Services\Ai\VideoEmbeds;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FakeAiGateway;
use Tests\TestCase;

/** 2.7.0: AI editor of the encyclopedia (completeness, duplicates, sourced suggestions) and the "Ex-Yu Muzičke Zanimljivosti" agent. */
class EncyclopediaAndTriviaTest extends TestCase
{
    private FakeAiGateway $ai;

    private const WIKI = 'https://sr.wikipedia.org/wiki/Riblja_čorba';

    private const DISCOGS = 'https://www.discogs.com/artist/riblja-corba';

    private const BLOG = 'https://someblog.example.net/riblja';

    protected function setUp(): void
    {
        parent::setUp();
        $this->ai = new FakeAiGateway;
        $this->app->instance(AiGateway::class, $this->ai);
        $this->setting('ai.enabled', true, 'ai');
        Storage::fake('uploads');
    }

    private function curator(): EncyclopediaCurator
    {
        return app(EncyclopediaCurator::class);
    }

    private function band(string $name = 'Riblja čorba', array $attrs = []): Artist
    {
        return Artist::create(array_merge(['name' => $name, 'slug' => \Illuminate\Support\Str::slug($name).'-'.uniqid(), 'kind' => 'band'], $attrs));
    }

    private function allowed(array $urls): array
    {
        return app(HistorianAgent::class)->allowedSources(array_map(fn ($u) => ['url' => $u, 'title' => 'T '.$u], $urls));
    }

    private function owner(): \App\Models\User
    {
        $u = $this->makeUser('super_admin');
        $u->forceFill(['is_owner' => true])->save();

        return $u;
    }

    // ================================================================== completeness and duplicates

    public function test_completeness_score_and_report_are_computed_from_the_database(): void
    {
        $empty = $this->band('Prazan bend');
        $full = $this->band('Pun bend', ['country' => 'Srbija', 'city' => 'Beograd', 'active_from' => 1978, 'bio' => ['sr' => '<p>'.str_repeat('Biografija benda. ', 30).'</p>']]);

        $this->assertSame(1, $this->curator()->refreshScores() >= 1 ? 1 : 0);
        $this->assertLessThan($full->fresh()->completeness, $empty->fresh()->completeness);

        $report = $this->curator()->report(true);
        $this->assertArrayHasKey('categories', $report);
        $this->assertArrayHasKey('countries', $report);
        $this->assertArrayHasKey('overall', $report);
        $bands = collect($report['categories'])->firstWhere('key', 'bands') ?? $report['categories']['bands'] ?? null;
        $this->assertNotNull($bands, 'The report has a "bands" category.');
        $this->assertIsArray($this->curator()->thin($report));
        $this->assertSame('Srbija', $this->curator()->normalizeCountry('Serbia'));
    }

    public function test_names_that_differ_only_in_spelling_become_a_duplicate_suggestion_once(): void
    {
        $this->band('Đorđe Balašević', ['kind' => 'solo']);
        $this->band('Djordje Balasevic', ['kind' => 'solo']);
        $this->band('Galija');

        $this->assertSame(EncyclopediaCurator::nameKey('Grupa Galija'), EncyclopediaCurator::nameKey('galija'));
        $this->assertSame(1, $this->curator()->findDuplicates());
        $this->assertSame(0, $this->curator()->findDuplicates(), 'The same pair is not suggested twice.');
        $s = EncyclopediaSuggestion::firstOrFail();
        $this->assertSame('duplicate', $s->kind);
        $this->assertCount(2, $s->payload['ids']);
    }

    // ================================================================== research suggestions

    public function test_research_keeps_only_sourced_values_and_never_overwrites_without_a_tick(): void
    {
        $band = $this->band('Riblja čorba', ['city' => 'Beograd', 'country' => 'Srbija', 'verified_fields' => ['country']]);
        $agent = $this->curator()->agent();
        $allowed = $this->allowed([self::WIKI, self::DISCOGS]);
        $json = ['facts' => [
            ['field' => 'active_from', 'value' => '1978', 'source_urls' => [self::WIKI, self::DISCOGS]],          // empty + 2 domains → verified
            ['field' => 'website', 'value' => 'https://www.ribljacorba.rs', 'source_urls' => [self::WIKI]],     // empty + 1 domain → unconfirmed
            ['field' => 'birth_place', 'value' => 'Niš', 'source_urls' => [self::BLOG]],                         // URL not returned by the search → dropped
            ['field' => 'city', 'value' => 'Novi Sad', 'source_urls' => [self::WIKI, self::DISCOGS]],           // differs from existing → conflict
            ['field' => 'country', 'value' => 'Hrvatska', 'source_urls' => [self::WIKI, self::DISCOGS]],        // editor-verified → never offered
            ['field' => 'active_to', 'value' => '2999', 'source_urls' => [self::WIKI]],                          // impossible year → dropped
        ],
            'members' => [['name' => 'Bora Đorđević', 'role' => 'vokal', 'from_year' => 1978, 'to_year' => null, 'source_urls' => [self::WIKI, self::DISCOGS]],
                ['name' => 'Izmišljeni Član', 'role' => 'bas', 'source_urls' => []]],
            'albums' => [['title' => 'Kost u grlu', 'year' => 1979, 'label' => 'PGP RTB', 'source_urls' => [self::DISCOGS, self::WIKI]]],
            'top_songs' => [['title' => 'Lutka sa naslovne strane', 'year' => 1979, 'source_urls' => [self::WIKI]]],
            'uncertain' => ['Tačan datum osnivanja']];

        $s = $this->curator()->storeResearch($band, 'artist', $json, $allowed, $agent, null);
        $this->assertNotNull($s);
        $facts = $s->payload['facts'];
        $this->assertSame(['active_from', 'website'], array_keys($facts));
        $this->assertTrue($facts['active_from']['verified']);
        $this->assertFalse($facts['website']['verified'], 'One domain is not enough for "verified".');
        $this->assertSame(['city'], array_keys((array) $s->conflicts));
        $this->assertCount(1, $s->payload['members'], 'A member without a source is dropped.');

        // default ticks: verified facts and verified list items only
        $accept = $this->curator()->defaultAccept($s);
        $this->assertContains('fact:active_from', $accept);
        $this->assertNotContains('fact:website', $accept);
        $this->assertNotContains('conflict:city', $accept);

        $done = $this->curator()->apply($s, $this->owner(), $accept);
        $band->refresh();
        $this->assertSame(1978, (int) $band->active_from);
        $this->assertNull($band->website, 'An unconfirmed value is not written without a tick.');
        $this->assertSame('Beograd', $band->city, 'An existing value is not overwritten without an explicit tick.');
        $this->assertContains('active_from', $band->verified_fields);
        $this->assertSame(['Bora Đorđević'], $done['members']);
        $member = Artist::where('name', 'Bora Đorđević')->firstOrFail();
        $this->assertSame('solo', $member->kind);
        $this->assertSame('singer', $member->roles);
        $this->assertTrue(ArtistMember::where('band_id', $band->id)->where('member_id', $member->id)->exists());
        $this->assertTrue(Album::where('artist_id', $band->id)->where('title', 'Kost u grlu')->exists());
        $this->assertTrue(EncyclopediaSource::where('subject_type', $band->getMorphClass())->where('subject_id', $band->id)->where('field', 'active_from')->count() === 2);
        $this->assertSame('applied', $s->fresh()->status);

        $this->expectException(\RuntimeException::class);
        $this->curator()->apply($s->fresh(), $this->owner());
    }

    public function test_a_conflict_is_written_only_when_the_editor_ticks_it(): void
    {
        $band = $this->band('Bajaga i Instruktori', ['city' => 'Novi Sad']);
        $s = $this->curator()->storeResearch($band, 'artist', ['facts' => [['field' => 'city', 'value' => 'Beograd', 'source_urls' => [self::WIKI, self::DISCOGS]]]],
            $this->allowed([self::WIKI, self::DISCOGS]), $this->curator()->agent(), null);
        $this->curator()->apply($s, $this->owner(), ['conflict:city']);
        $this->assertSame('Beograd', $band->fresh()->city);
        $this->assertContains('city', $band->fresh()->verified_fields);
    }

    public function test_research_runs_through_the_agent_and_needs_sources(): void
    {
        $band = $this->band('Električni orgazam');
        $this->ai->text("1. Founded 1980 in Belgrade ".self::WIKI, [['url' => self::WIKI, 'title' => 'Wiki'], ['url' => self::DISCOGS, 'title' => 'Discogs']], 2)
            ->json(['facts' => [['field' => 'active_from', 'value' => '1980', 'source_urls' => [self::WIKI, self::DISCOGS]]], 'members' => [], 'albums' => [], 'top_songs' => [], 'uncertain' => []]);
        $run = $this->curator()->research($band);
        $this->assertSame('success', $run->status, (string) $run->error);
        $this->assertSame('encyclopedia', $run->agent);
        $this->assertSame(1, EncyclopediaSuggestion::where('kind', 'fill_fields')->count());
        $this->assertNull($band->fresh()->active_from, 'Nothing is written before an editor applies it.');
        $this->assertNotNull($band->fresh()->researched_at);

        // no sources from the search → no suggestion
        $this->ai->text('Nothing', [], 1);
        $run = $this->curator()->research($band->fresh());
        $this->assertNotSame('success', $run->status);
        $this->assertSame(1, EncyclopediaSuggestion::count());
    }

    public function test_new_entities_are_deduplicated_and_need_a_source(): void
    {
        $this->band('YU grupa');
        $allowed = $this->allowed([self::WIKI]);
        $c = $this->curator();
        $this->assertNull($c->storeNewEntity('artist', ['name' => 'Yu Grupa', 'source_urls' => [self::WIKI]], $allowed, null, null, 'test'), 'Already in the encyclopedia.');
        $this->assertNull($c->storeNewEntity('artist', ['name' => 'Smak', 'source_urls' => [self::BLOG]], $allowed, null, null, 'test'), 'No source from the search.');
        $s = $c->storeNewEntity('artist', ['name' => 'Smak', 'kind' => 'band', 'country' => 'Serbia', 'year_from' => 1971, 'source_urls' => [self::WIKI]], $allowed, null, null, 'test');
        $this->assertNotNull($s);
        $this->assertSame('Srbija', $s->payload['facts']['country']);
        $this->assertNull($c->storeNewEntity('artist', ['name' => 'SMAK', 'source_urls' => [self::WIKI]], $allowed, null, null, 'test'), 'Pending suggestion is not repeated.');

        $c->apply($s, $this->owner());
        $smak = Artist::where('name', 'Smak')->firstOrFail();
        $this->assertSame(1971, (int) $smak->active_from);
        $this->assertSame(1, $smak->sources()->count());

        $r = $c->storeNewEntity('artist', ['name' => 'Pekinška patka', 'source_urls' => [self::WIKI]], $allowed, null, null, 'test');
        $c->reject($r, $this->owner(), 'ne');
        $this->assertNull($c->storeNewEntity('artist', ['name' => 'Pekinska Patka', 'source_urls' => [self::WIKI]], $allowed, null, null, 'test'), 'A rejected suggestion is not proposed again.');
    }

    public function test_blocked_domains_are_never_used_as_sources(): void
    {
        $agent = $this->curator()->agent();
        $this->assertSame(0, $this->curator()->reliability('https://www.facebook.com/x', $agent));
        $this->assertSame(90, $this->curator()->reliability('https://sr.wikipedia.org/wiki/X', $agent));
        $s = $this->curator()->storeNewEntity('artist', ['name' => 'Laboratorija zvuka', 'source_urls' => ['https://www.facebook.com/lz']], $this->allowed(['https://www.facebook.com/lz']), $agent, null, 'test');
        $this->assertNull($s);
    }

    // ================================================================== videos

    public function test_video_urls_are_parsed_and_only_official_channels_count(): void
    {
        $this->assertSame('dQw4w9WgXcQ', VideoEmbeds::parse('https://youtu.be/dQw4w9WgXcQ')['id']);
        $this->assertSame('dQw4w9WgXcQ', VideoEmbeds::parse('https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=3')['id']);
        $this->assertSame('vimeo', VideoEmbeds::parse('https://vimeo.com/123456')['provider']);
        $this->assertNull(VideoEmbeds::parse('https://example.com/video.mp4'));
        $this->assertTrue(VideoEmbeds::isOfficial('Croatia Records', [], VideoEmbeds::OFFICIAL_CHANNELS));
        $this->assertTrue(VideoEmbeds::isOfficial('Riblja Čorba - Topic', [], VideoEmbeds::OFFICIAL_CHANNELS));
        $this->assertTrue(VideoEmbeds::isOfficial('Riblja Corba', ['Riblja čorba'], VideoEmbeds::OFFICIAL_CHANNELS));
        $this->assertFalse(VideoEmbeds::isOfficial('Marko uploads 1985', ['Riblja čorba'], VideoEmbeds::OFFICIAL_CHANNELS));

        Http::fake([
            'www.youtube.com/oembed?url=https%3A%2F%2Fwww.youtube.com%2Fwatch%3Fv%3Daaaaaaaaaaa*' => Http::response(['title' => 'Riblja čorba - Lutka', 'author_name' => 'PGP RTS']),
            'www.youtube.com/oembed*' => Http::response('Not Found', 404),
        ]);
        $v = app(VideoEmbeds::class)->check('https://youtu.be/aaaaaaaaaaa', ['Riblja čorba']);
        $this->assertTrue($v['official']);
        $this->assertNull(app(VideoEmbeds::class)->check('https://youtu.be/bbbbbbbbbbb'));
    }

    // ================================================================== trivia agent

    private function story(array $videos, array $entities, array $photos = []): array
    {
        $body = fn ($w) => '<h2>Priča</h2><p>'.implode(' ', array_map(fn ($i) => $w.$i, range(1, 220))).'</p><h2>Kontekst</h2><p>'.implode(' ', array_map(fn ($i) => $w.'k'.$i, range(1, 200))).'</p>';
        $loc = fn ($l) => ['title' => "Lutka sa naslovne strane $l", 'subtitle' => 'Podnaslov', 'excerpt' => 'Uvod u priču', 'body_html' => $body($l === 'sr' ? 'rec' : 'word'),
            'seo_title' => "Lutka sa naslovne strane ($l)", 'seo_description' => str_repeat('Priča o pesmi grupe Riblja čorba. ', 4), 'slug' => "lutka-$l",
            'keywords' => ['Riblja čorba', 'Lutka'], 'image_alt' => 'Grupa', 'social_post' => 'Objava'];

        return ['sr' => $loc('sr'), 'en' => $loc('en'), 'photos' => $photos, 'videos' => $videos, 'entities' => $entities, 'internal_links' => [],
            'claims' => [['text' => 'Pesma je objavljena 1979.', 'source_urls' => [self::WIKI]]],
            'related' => ['artists' => [], 'albums' => [], 'tracks' => []], 'confidence' => 90, 'uncertain' => []];
    }

    public function test_trivia_writes_a_sourced_draft_links_the_encyclopedia_and_embeds_only_official_video(): void
    {
        $band = $this->band('Riblja čorba');
        $agent = AiAgent::for(AiAgent::TRIVIA);
        $agent->forceFill(['config' => array_merge((array) $agent->config, ['photos' => false])])->save();
        $official = 'https://www.youtube.com/watch?v=OFFICIAL001';
        $fan = 'https://www.youtube.com/watch?v=FANUPLOAD01';
        Http::fake([
            'www.youtube.com/oembed?url=https%3A%2F%2Fwww.youtube.com%2Fwatch%3Fv%3DOFFICIAL001*' => Http::response(['title' => 'Riblja Čorba - Lutka sa naslovne strane', 'author_name' => 'PGP RTS']),
            'www.youtube.com/oembed*' => Http::response(['title' => 'Old concert 1985', 'author_name' => 'Marko uploads']),
        ]);
        $sources = [['url' => self::WIKI, 'title' => 'Vikipedija'], ['url' => self::DISCOGS, 'title' => 'Discogs'], ['url' => $official, 'title' => 'YouTube']];
        $this->ai->text("1. The song was released in 1979.\nTOPIC: Kako je nastala Lutka sa naslovne strane", $sources, 3)
            ->json($this->story([['url' => $official, 'why' => 'official'], ['url' => $fan, 'why' => 'fan']], [
                ['name' => 'Riblja čorba', 'type' => 'artist', 'artist' => '', 'kind' => 'band', 'country' => 'Srbija', 'year_from' => 1978, 'summary_sr' => 'Bend.', 'source_urls' => [self::WIKI]],
                ['name' => 'Rajko Kojić', 'type' => 'artist', 'artist' => '', 'kind' => 'solo', 'country' => 'Srbija', 'year_from' => 1956, 'summary_sr' => 'Gitarista.', 'source_urls' => [self::DISCOGS]],
            ]))
            ->json(['claims' => [['index' => 1, 'status' => 'confirmed', 'note' => '']], 'language' => ['sr' => [], 'en' => []]]);

        $run = app(TriviaAgent::class)->write('stories');
        $this->assertSame('success', $run->status, (string) $run->error);
        $this->assertSame(AiAgent::TRIVIA, $run->agent);

        $draft = AiDraft::agent(AiAgent::TRIVIA)->firstOrFail();
        $this->assertSame('stories', $draft->category);
        $article = $draft->article();
        $this->assertSame('draft', $article->status, 'Default mode: the story waits for an editor.');
        $this->assertTrue($article->linkedArtists()->whereKey($band->id)->exists(), 'The story is linked to the profile.');
        $this->assertSame(1, EncyclopediaSuggestion::where('kind', 'new_entity')->where('name', 'Rajko Kojić')->where('origin', 'trivia')->count(), 'Missing artist → draft entry.');
        $this->assertSame(0, Artist::where('name', 'Rajko Kojić')->count(), 'Nothing is written to the encyclopedia without an editor.');

        $body = $article->t('body', 'sr');
        $this->assertStringContainsString('youtube-nocookie.com/embed/OFFICIAL001', $body);
        $this->assertStringNotContainsString('FANUPLOAD01', $body, 'A fan upload is never embedded.');
        $this->assertSame(1, VideoEmbed::where('is_official', true)->count());
        $this->assertSame('pass', collect($draft->fresh()->quality['checks'])->firstWhere('key', 'videos')['state']);
        $this->assertSame('pass', collect($draft->fresh()->quality['checks'])->firstWhere('key', 'media_rights')['state']);
        $this->assertSame(1, AiTopic::where('category', 'stories')->count());

        // admin pages
        $this->actingAsAdmin();
        $this->get(route('admin.ai.trivia.index'))->assertOk()->assertSee('Ex-Yu Muzičke Zanimljivosti');
        $this->get(route('admin.ai.trivia.show', $draft))->assertOk()->assertSee('Rajko Kojić');

        // approve → published; the public page shows the encyclopedia link and the official player
        $article = app(TriviaAgent::class)->approve($draft->fresh(), $this->owner(), true);
        $this->assertSame('published', $article->fresh()->status);
        $this->get($article->fresh()->url('sr'))->assertOk()->assertSee('data-article-encyclopedia', false)->assertSee('youtube-nocookie.com/embed/OFFICIAL001', false);
        $this->get($band->url('sr'))->assertOk()->assertSee('Lutka sa naslovne strane sr');
    }

    public function test_trivia_writes_nothing_without_reliable_material_or_for_a_repeated_topic(): void
    {
        AiAgent::for(AiAgent::TRIVIA);
        $this->ai->text('NO_ITEM: nothing reliable for today', [], 2);
        $run = app(TriviaAgent::class)->write('birthdays');
        $this->assertSame('success', $run->status);
        $this->assertStringContainsString('nije napisana', $run->summary);
        $this->assertSame(0, AiDraft::count());
        $this->assertSame(0, Article::count());

        AiTopic::create(['title' => 'Kako je nastala Lutka sa naslovne strane', 'topic_key' => AiTopic::keyFor('Kako je nastala Lutka sa naslovne strane'), 'status' => 'used', 'origin' => 'ai']);
        $this->ai->text("notes\nTOPIC: Kako je nastala Lutka sa naslovne strane", [['url' => self::WIKI, 'title' => 'W']], 2);
        $run = app(TriviaAgent::class)->write('stories');
        $this->assertStringContainsString('već obrađena', $run->summary);
        $this->assertSame(0, Article::count());
    }

    public function test_two_runs_never_write_at_the_same_time(): void
    {
        AiAgent::for(AiAgent::TRIVIA);
        $lock = Cache::lock('ai-trivia-write', 900);
        $this->assertTrue($lock->get());
        $run = app(TriviaAgent::class)->write('stories');
        $this->assertSame('skipped', $run->status);
        $this->assertSame([], $this->ai->requests, 'No AI request while another story is being written.');
        $lock->release();
    }

    public function test_photos_with_unclear_rights_are_kept_only_as_links(): void
    {
        $this->band('Riblja čorba');
        AiAgent::for(AiAgent::TRIVIA);
        $this->setting('ai.photo_sources', ['commons'], 'ai');
        Http::fake([
            'commons.wikimedia.org/*' => Http::response(['query' => ['pages' => [['title' => 'File:Riblja Corba 1982.jpg', 'imageinfo' => [[
                'url' => 'https://upload.wikimedia.org/full/1.jpg', 'thumburl' => 'https://upload.wikimedia.org/thumb/1.jpg', 'thumbwidth' => 1600, 'thumbheight' => 1067,
                'descriptionurl' => 'https://commons.wikimedia.org/wiki/File:Riblja_Corba_1982.jpg', 'width' => 3000, 'height' => 2000, 'mime' => 'image/jpeg',
                'extmetadata' => ['LicenseShortName' => ['value' => 'Fair use'], 'Artist' => ['value' => 'Nepoznat'], 'ImageDescription' => ['value' => 'Koncert']]]]]]]]),
            'archive.org/*' => Http::response(['response' => ['docs' => []]]),
            '*' => Http::response([], 404),
        ]);
        $plan = [['role' => 'cover', 'subject' => 'Riblja čorba na koncertu', 'queries' => ['Riblja Corba'], 'caption_sr' => 'Koncert', 'caption_en' => 'Concert']];
        $this->ai->text("notes\nTOPIC: Koncert na Tašmajdanu", [['url' => self::WIKI, 'title' => 'W'], ['url' => self::DISCOGS, 'title' => 'D']], 2)
            ->json($this->story([], [], $plan))
            ->json(['claims' => [['index' => 1, 'status' => 'confirmed', 'note' => '']], 'language' => ['sr' => [], 'en' => []]]);

        $run = app(TriviaAgent::class)->write('concerts');
        $this->assertSame('success', $run->status, (string) $run->error);
        $draft = AiDraft::agent(AiAgent::TRIVIA)->firstOrFail();
        $this->assertNull($draft->article()->cover_media_id, 'A file with unclear rights is never downloaded.');
        $this->assertSame(0, \App\Models\Media::count());
        $ref = MediaReference::where('owner_id', $draft->id)->first();
        $this->assertNotNull($ref, 'The editor gets only the link.');
        $this->assertNotSame('clear', $ref->rights);
        $this->assertStringContainsString('commons.wikimedia.org', $ref->page_url);
    }

    public function test_auto_publish_is_off_by_default_and_needs_every_check(): void
    {
        $agent = AiAgent::for(AiAgent::TRIVIA);
        $this->assertFalse((bool) $agent->cfg('auto_publish'));
        $this->assertSame(0, app(TriviaAgent::class)->autoPublishTick());

        $admin = $this->makeUser('super_admin');
        $this->assertNotNull(app(TriviaAgent::class)->autoPublishBlocker($admin), 'A super admin first reviews 3 stories.');
        $this->assertNull(app(TriviaAgent::class)->autoPublishBlocker($this->owner()));
        $this->assertNotNull(app(TriviaAgent::class)->autoPublishBlocker($this->makeUser('editor')));
    }

    public function test_the_daily_count_is_a_maximum_of_three_slots(): void
    {
        $agent = AiAgent::for(AiAgent::TRIVIA);
        $agent->forceFill(['config' => array_merge((array) $agent->config, ['items_per_day' => 9, 'times' => ['08:00', '12:00', '16:00', '20:00']])])->save();
        $this->assertCount(3, app(TriviaAgent::class)->slots($agent->fresh()));
        $this->assertArrayHasKey('birthdays', TriviaAgent::topics());
    }

    // ================================================================== admin and public pages

    public function test_admin_encyclopedia_pages_and_review_actions(): void
    {
        $band = $this->band('Bijelo dugme');
        $s = $this->curator()->storeResearch($band, 'artist', ['facts' => [['field' => 'active_from', 'value' => '1974', 'source_urls' => [self::WIKI, self::DISCOGS]]]],
            $this->allowed([self::WIKI, self::DISCOGS]), $this->curator()->agent(), null);
        $new = $this->curator()->storeNewEntity('artist', ['name' => 'Indexi', 'source_urls' => [self::WIKI]], $this->allowed([self::WIKI]), null, null, 'test');

        $this->actingAsAdmin();
        $this->get(route('admin.encyclopedia-ai.index'))->assertOk()->assertSee('Kompletnost')->assertSee('Bijelo dugme');
        $this->get(route('admin.encyclopedia-ai.show', $s))->assertOk()->assertSee('1974')->assertSee('sr.wikipedia.org');
        $this->post(route('admin.encyclopedia-ai.apply', $s), ['accept' => ['fact:active_from']])->assertRedirect();
        $this->assertSame(1974, (int) $band->fresh()->active_from);
        $this->post(route('admin.encyclopedia-ai.reject', $new), ['note' => 'ne'])->assertRedirect();
        $this->assertSame('rejected', $new->fresh()->status);
        $this->post(route('admin.encyclopedia-ai.scan'))->assertRedirect();
        $this->get(route('admin.ai.index'))->assertOk();
    }

    public function test_editor_changes_mark_fields_as_verified_and_profile_shows_new_data(): void
    {
        $a = $this->band('Zdravko Čolić', ['kind' => 'solo', 'birth_year' => 1951, 'birth_place' => 'Sarajevo', 'roles' => 'singer',
            'trivia' => ['sr' => 'Predstavljao Jugoslaviju na Evroviziji 1973.'], 'top_songs' => [['title' => 'Ti si mi u krvi', 'year' => 1984]]]);
        $this->curator()->addSource($a, 'birth_year', self::WIKI, 'Vikipedija');
        $this->get($a->url('sr'))->assertOk()
            ->assertSee('data-artist-person', false)->assertSee('Sarajevo')->assertSee('Ti si mi u krvi')
            ->assertSee('Evroviziji')->assertSee('data-artist-sources', false);

        $this->actingAsAdmin();
        $this->get(route('admin.artists.edit', $a))->assertOk()->assertSee('name="roles[]"', false);
        $this->put(route('admin.artists.update', $a), ['name' => 'Zdravko Čolić', 'slug' => $a->slug, 'kind' => 'solo', 'birth_year' => 1951, 'birth_place' => 'Sarajevo, BiH', 'roles' => ['singer', 'composer', 'nonsense']])
            ->assertSessionHasNoErrors()->assertRedirect();
        $a->refresh();
        $this->assertSame('singer,composer', $a->roles);
        $this->assertContains('birth_place', $a->verified_fields, 'An editor change is protected from AI overwrites.');
        $this->assertContains('roles', $a->verified_fields);
        $this->assertNotContains('birth_year', $a->verified_fields, 'Unchanged fields are not marked.');
    }
}
