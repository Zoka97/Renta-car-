<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Artist;
use App\Models\ArtistMember;
use App\Models\EncyclopediaImportItem;
use App\Models\EncyclopediaSource;
use App\Models\Label;
use App\Models\Track;
use App\Services\Encyclopedia\MusicBrainzImporter;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** 2.7.1: encyclopedia import from MusicBrainz – open data, a source on every entry, empty fields only. */
class MusicBrainzImportTest extends TestCase
{
    private const BAND = '11111111-1111-1111-1111-111111111111';

    private const SINGER = '22222222-2222-2222-2222-222222222222';

    private const GUITAR = '33333333-3333-3333-3333-333333333333';

    private const RG = '44444444-4444-4444-4444-444444444444';

    private const RG_COMP = '55555555-5555-5555-5555-555555555555';

    private const REL = '66666666-6666-6666-6666-666666666666';

    private const REL_LATER = '77777777-7777-7777-7777-777777777777';

    private const LABEL = '88888888-8888-8888-8888-888888888888';

    private function importer(): MusicBrainzImporter
    {
        $i = app(MusicBrainzImporter::class);
        $i->minInterval = 0;

        return $i;
    }

    /** Responses shaped like the MusicBrainz JSON web service (ws/2). */
    private function fakeMusicBrainz(): void
    {
        Http::fake(fn (Request $r) => $this->musicBrainzResponse($r));
    }

    protected function musicBrainzResponse(Request $r)
    {
        {
            $path = parse_url($r->url(), PHP_URL_PATH);
            parse_str((string) parse_url($r->url(), PHP_URL_QUERY), $q);

            return match (true) {
                $path === '/ws/2/artist' && str_contains($q['query'] ?? '', 'artist:"Bijelo dugme"') => Http::response(['count' => 2, 'offset' => 0, 'artists' => [
                    ['id' => self::BAND, 'type' => 'Group', 'score' => 100, 'name' => 'Bijelo Dugme', 'country' => 'YU'],
                    ['id' => '99999999-9999-9999-9999-999999999999', 'type' => 'Group', 'score' => 60, 'name' => 'Dugme', 'country' => 'RS'],
                ]]),
                $path === '/ws/2/artist' && str_contains($q['query'] ?? '', 'artist:"Galija"') => Http::response(['count' => 2, 'artists' => [
                    ['id' => 'aaaaaaaa-0000-0000-0000-000000000001', 'type' => 'Group', 'name' => 'Galija', 'country' => 'RS'],
                    ['id' => 'aaaaaaaa-0000-0000-0000-000000000002', 'type' => 'Group', 'name' => 'Galija', 'country' => 'HR'],
                ]]),
                $path === '/ws/2/artist' => Http::response(['count' => 150, 'offset' => (int) ($q['offset'] ?? 0), 'artists' => [
                    ['id' => self::BAND, 'type' => 'Group', 'name' => 'Bijelo Dugme', 'country' => 'YU'],
                ]]),
                $path === '/ws/2/artist/'.self::BAND => Http::response([
                    'id' => self::BAND, 'name' => 'Bijelo Dugme', 'type' => 'Group', 'country' => 'YU', 'begin-area' => ['name' => 'Sarajevo'],
                    'life-span' => ['begin' => '1974', 'end' => '1989', 'ended' => true],
                    'aliases' => [['name' => 'Bijelo dugme'], ['name' => 'White Button']],
                    'relations' => [
                        ['type' => 'member of band', 'direction' => 'backward', 'begin' => '1974', 'end' => '1989', 'attributes' => ['guitar', 'original'], 'artist' => ['id' => self::GUITAR, 'name' => 'Goran Bregović']],
                        ['type' => 'member of band', 'direction' => 'backward', 'begin' => '1974', 'end' => '1984', 'attributes' => ['lead vocals'], 'artist' => ['id' => self::SINGER, 'name' => 'Željko Bebek']],
                        ['type' => 'official homepage', 'url' => ['resource' => 'https://www.bijelodugme.example']],
                        ['type' => 'wikidata', 'url' => ['resource' => 'https://www.wikidata.org/wiki/Q1000']],
                    ]]),
                $path === '/ws/2/artist/'.self::SINGER => Http::response(['id' => self::SINGER, 'name' => 'Željko Bebek', 'type' => 'Person', 'gender' => 'Male', 'country' => 'BA',
                    'begin-area' => ['name' => 'Sarajevo'], 'life-span' => ['begin' => '1945-12-16'], 'relations' => []]),
                $path === '/ws/2/artist/'.self::GUITAR => Http::response(['id' => self::GUITAR, 'name' => 'Goran Bregović', 'type' => 'Person', 'country' => 'BA',
                    'begin-area' => ['name' => 'Sarajevo'], 'life-span' => ['begin' => '1950-03-22'], 'relations' => []]),
                $path === '/ws/2/release-group' => Http::response(['release-group-count' => 2, 'release-groups' => [
                    ['id' => self::RG, 'title' => 'Kad bi\' bio bijelo dugme', 'primary-type' => 'Album', 'secondary-types' => [], 'first-release-date' => '1974-11-29'],
                    ['id' => self::RG_COMP, 'title' => 'Najveći hitovi', 'primary-type' => 'Album', 'secondary-types' => ['Compilation'], 'first-release-date' => '1990'],
                ]]),
                $path === '/ws/2/release' => Http::response(['release-count' => 2, 'releases' => [
                    ['id' => self::REL_LATER, 'status' => 'Official', 'date' => '1999', 'country' => 'HR'],
                    ['id' => self::REL, 'status' => 'Official', 'date' => '1974-11-29', 'country' => 'YU'],
                ]]),
                $path === '/ws/2/release/'.self::REL => Http::response(['id' => self::REL, 'date' => '1974-11-29',
                    'label-info' => [['catalog-number' => 'LP 55-5208', 'label' => ['id' => self::LABEL, 'name' => 'Jugoton']]],
                    'media' => [['format' => '12" Vinyl', 'tracks' => [
                        ['position' => 1, 'title' => 'Kad bi\' bio bijelo dugme', 'length' => 245000, 'recording' => ['id' => 'r1', 'relations' => [
                            ['type' => 'performance', 'direction' => 'forward', 'work' => ['id' => 'w1', 'relations' => [
                                ['type' => 'composer', 'direction' => 'backward', 'artist' => ['name' => 'Goran Bregović']],
                                ['type' => 'lyricist', 'direction' => 'backward', 'artist' => ['name' => 'Goran Bregović']],
                            ]]],
                        ]]],
                        ['position' => 2, 'title' => 'Selma', 'length' => 300000, 'recording' => ['id' => 'r2', 'relations' => [
                            ['type' => 'performance', 'work' => ['id' => 'w2', 'relations' => [
                                ['type' => 'composer', 'artist' => ['name' => 'Goran Bregović']], ['type' => 'lyricist', 'artist' => ['name' => 'Vlado Dijak']],
                            ]]],
                        ]]],
                    ]]]]),
                default => Http::response(['error' => 'Not Found'], 404),
            };
        }
    }

    /** A real PNG (GD) so the picture goes through the same checks as an upload. */
    private function png(): string
    {
        $img = imagecreatetruecolor(640, 640);
        imagefill($img, 0, 0, imagecolorallocate($img, 200, 40, 40));
        ob_start();
        imagepng($img);

        return (string) ob_get_clean();
    }

    /** MusicBrainz + Cover Art Archive + Wikidata + Wikimedia Commons. $commonsLicense of the band photo. */
    private function fakeWithPictures(string $commonsLicense = 'CC BY-SA 4.0'): void
    {
        $png = $this->png();
        Http::fake(function (Request $r) use ($png, $commonsLicense) {
            $url = $r->url();
            $path = parse_url($url, PHP_URL_PATH);

            return match (true) {
                str_starts_with($url, 'https://coverartarchive.org/release-group/'.self::RG) => Http::response(['release' => 'https://musicbrainz.org/release/'.self::REL, 'images' => [
                    ['front' => false, 'types' => ['Back'], 'image' => 'https://img.example/back.png', 'thumbnails' => ['1200' => 'https://img.example/back.png']],
                    ['front' => true, 'types' => ['Front'], 'image' => 'https://img.example/front-full.png', 'thumbnails' => ['1200' => 'https://img.example/front.png']],
                ]]),
                str_starts_with($url, 'https://coverartarchive.org/') => Http::response('', 404),
                str_starts_with($url, 'https://www.wikidata.org/wiki/Special:EntityData/Q1000.json') => Http::response(['entities' => ['Q1000' => ['claims' => ['P18' => [
                    ['mainsnak' => ['datavalue' => ['value' => 'Bijelo dugme 1975.jpg']]],
                ]]]]]),
                str_starts_with($url, 'https://commons.wikimedia.org/w/api.php') => Http::response(['query' => ['pages' => [['title' => 'File:Bijelo dugme 1975.jpg', 'imageinfo' => [[
                    'mime' => 'image/png', 'url' => 'https://img.example/band-full.png', 'thumburl' => 'https://img.example/band.png', 'descriptionurl' => 'https://commons.wikimedia.org/wiki/File:Bijelo_dugme_1975.jpg',
                    'extmetadata' => ['LicenseShortName' => ['value' => $commonsLicense], 'Artist' => ['value' => '<a href="//commons.wikimedia.org/wiki/User:Foto">Petar Petrović</a>']],
                ]]]]]]),
                str_starts_with($url, 'https://img.example/') => Http::response($png, 200, ['Content-Type' => 'image/png']),
                default => null,
            } ?? $this->musicBrainzResponse($r);
        });
    }

    public function test_covers_and_artist_photos_with_author_license_and_source(): void
    {
        $this->fakeWithPictures();
        MusicBrainzImporter::saveConfig(['members' => false]);
        Artist::create(['name' => 'Bijelo dugme', 'slug' => 'bijelo-dugme', 'kind' => 'band']);
        $r = $this->importer()->run(60);
        $this->assertSame(0, $r['errors'], json_encode(EncyclopediaImportItem::where('status', 'error')->pluck('error')));

        $album = Album::with('cover')->where('musicbrainz_id', self::RG)->firstOrFail();
        $this->assertNotNull($album->cover, 'Album cover from the Cover Art Archive.');
        $this->assertSame('cover', $album->cover->license, 'Rights stay with the label – marked as a release cover.');
        $this->assertFalse($album->cover->hasUsageRights(), 'A cover is never offered to the AI journalist as a free photo.');
        $this->assertSame('https://musicbrainz.org/release/'.self::REL.'/cover-art', $album->cover->source_url);
        $this->assertSame(MusicBrainzImporter::IMAGE_FOLDER, $album->cover->folder);
        Http::assertSent(fn (Request $q) => $q->url() === 'https://img.example/front.png');
        Http::assertNotSent(fn (Request $q) => $q->url() === 'https://img.example/back.png');

        $band = Artist::with('image')->where('musicbrainz_id', self::BAND)->firstOrFail();
        $this->assertNotNull($band->image, 'Photo that Wikidata lists for the band.');
        $this->assertSame('cc', $band->image->license);
        $this->assertTrue($band->image->rights_confirmed);
        $this->assertSame('Petar Petrović, CC BY-SA 4.0 (Wikimedia Commons)', $band->image->credit);
        $this->assertSame('https://commons.wikimedia.org/wiki/File:Bijelo_dugme_1975.jpg', $band->image->source_url);
        $this->assertSame(1, EncyclopediaImportItem::where('type', 'artist_image')->where('status', 'done')->count());

        $this->get($band->url('sr'))->assertOk()->assertSee('data-artist-photo', false)->assertSee('Petar Petrović, CC BY-SA 4.0')->assertSee('https://commons.wikimedia.org/wiki/File:Bijelo_dugme_1975.jpg', false);
        $this->get($album->url('sr'))->assertOk()->assertSee('data-album-cover', false)->assertSee('data-cover-credit', false)->assertSee('Cover Art Archive');

        // a second run downloads nothing again
        $media = \App\Models\Media::count();
        $this->importer()->importCover(self::RG);
        $this->importer()->importArtistImage(self::BAND);
        $this->assertSame($media, \App\Models\Media::count());
    }

    public function test_photo_with_a_non_commercial_license_is_never_used(): void
    {
        $this->fakeWithPictures('CC BY-NC-SA 2.0');
        MusicBrainzImporter::saveConfig(['members' => false]);
        Artist::create(['name' => 'Bijelo dugme', 'slug' => 'bijelo-dugme', 'kind' => 'band']);
        $this->importer()->run(60);
        $band = Artist::where('musicbrainz_id', self::BAND)->firstOrFail();
        $this->assertNull($band->image_media_id);
        $item = EncyclopediaImportItem::where('type', 'artist_image')->firstOrFail();
        $this->assertSame('skipped', $item->status);
        $this->assertStringContainsString('Licenca', (string) $item->result['note']);
        Http::assertNotSent(fn (Request $q) => $q->url() === 'https://img.example/band.png');
        $this->get($band->url('sr'))->assertOk()->assertDontSee('data-artist-photo', false);
    }

    public function test_review_mode_approve_reject_and_the_images_button(): void
    {
        $this->fakeWithPictures();
        MusicBrainzImporter::saveConfig(['members' => false, 'images_covers' => false, 'images_artists' => false]);
        Artist::create(['name' => 'Bijelo dugme', 'slug' => 'bijelo-dugme', 'kind' => 'band']);
        $this->importer()->run(60);
        $this->assertSame(0, EncyclopediaImportItem::whereIn('type', ['cover', 'artist_image'])->count(), 'Pictures switched off.');

        $this->actingAsAdmin();
        $this->put(route('admin.encyclopedia-import.settings'), ['countries' => ['YU'], 'members' => 1, 'tracks' => 1, 'images_covers' => 1, 'images_artists' => 1, 'images_mode' => 'review'])->assertRedirect();
        $this->assertSame('review', MusicBrainzImporter::config()['images_mode']);
        // the button queues the pictures and starts the job; the first batch runs right after the response
        $this->post(route('admin.encyclopedia-import.images'))->assertRedirect()->assertSessionHas('success');
        $this->assertSame(2, EncyclopediaImportItem::whereIn('type', ['cover', 'artist_image'])->count());
        $this->assertSame(0, EncyclopediaImportItem::where('status', 'pending')->count());
        $this->assertNull(MusicBrainzImporter::job(), 'The job ended by itself.');

        $album = Album::where('musicbrainz_id', self::RG)->firstOrFail();
        $band = Artist::where('musicbrainz_id', self::BAND)->firstOrFail();
        $this->assertNull($album->cover_media_id, 'Review mode: nothing on the site before approval.');
        $this->assertNull($band->image_media_id);
        $this->assertSame(2, EncyclopediaImportItem::imagesForReview()->count());
        $this->get(route('admin.encyclopedia-import.index'))->assertOk()->assertSee('data-images-review', false)->assertSee('Petar Petrović');
        $n = \App\Models\User::first()->notifications()->latest()->first();
        $this->assertStringContainsString('čekaju vaše odobrenje: 2', json_encode($n?->data, JSON_UNESCAPED_UNICODE));

        $cover = EncyclopediaImportItem::where('type', 'cover')->firstOrFail();
        $photo = EncyclopediaImportItem::where('type', 'artist_image')->firstOrFail();
        $this->post(route('admin.encyclopedia-import.images.approve', $cover))->assertRedirect()->assertSessionHas('success');
        $this->assertNotNull($album->fresh()->cover_media_id);
        $mediaId = $photo->result['media_id'];
        $this->post(route('admin.encyclopedia-import.images.reject', $photo))->assertRedirect();
        $this->assertNull($band->fresh()->image_media_id);
        $this->assertNull(\App\Models\Media::find($mediaId), 'A rejected picture is deleted.');
        $this->assertSame(0, EncyclopediaImportItem::imagesForReview()->count());

        // "Preuzmi slike" again: the rejected photo is looked up again (maybe changed on Commons), approve-all works
        $this->post(route('admin.encyclopedia-import.images'))->assertRedirect();
        $this->assertSame(1, EncyclopediaImportItem::imagesForReview()->count());
        $this->post(route('admin.encyclopedia-import.images.approve-all'), ['ids' => EncyclopediaImportItem::imagesForReview()->pluck('id')->all()])->assertRedirect();
        $this->assertNotNull($band->fresh()->image_media_id);
    }

    public function test_full_import_of_a_band_with_members_albums_and_songs(): void
    {
        $this->fakeMusicBrainz();
        $existing = Artist::create(['name' => 'Bijelo dugme', 'slug' => 'bijelo-dugme', 'kind' => 'band', 'city' => 'Sarajevo, SFRJ', 'verified_fields' => ['city']]);
        // a song that is already in the radio library – only empty fields are filled, it stays a library track
        $selma = Track::create(['artist_id' => $existing->id, 'title' => 'Selma', 'slug' => 'selma', 'duration_seconds' => 290, 'broadcast_rights' => 'cleared']);

        $r = $this->importer()->run(60);
        $this->assertSame(0, $r['errors'], json_encode(EncyclopediaImportItem::where('status', 'error')->pluck('error')));

        $band = $existing->fresh();
        $this->assertSame(self::BAND, $band->musicbrainz_id, 'The existing entry is linked, not duplicated.');
        $this->assertSame(1, Artist::where('musicbrainz_id', self::BAND)->count());
        $this->assertSame('Sarajevo, SFRJ', $band->city, 'An existing value is never changed.');
        $this->assertSame('Jugoslavija', $band->country);
        $this->assertSame(1974, (int) $band->active_from);
        $this->assertSame(1989, (int) $band->active_to);
        $this->assertSame('https://www.bijelodugme.example', $band->website);
        $this->assertStringContainsString('White Button', (string) $band->aliases);
        $this->assertNotContains('country', (array) $band->verified_fields, 'Imported data is not marked as editor-verified.');
        $this->assertTrue(EncyclopediaSource::where('subject_id', $band->id)->where('subject_type', $band->getMorphClass())->where('url', 'https://musicbrainz.org/artist/'.self::BAND)->exists());
        $this->assertTrue(EncyclopediaSource::where('subject_id', $band->id)->where('url', 'https://www.wikidata.org/wiki/Q1000')->exists());

        $bebek = Artist::where('musicbrainz_id', self::SINGER)->firstOrFail();
        $this->assertSame('solo', $bebek->kind);
        $this->assertSame('singer', $bebek->roles);
        $this->assertSame('1945-12-16', $bebek->birth_date->format('Y-m-d'));
        $this->assertSame(1945, (int) $bebek->birth_year);
        $this->assertSame('Sarajevo', $bebek->birth_place);
        $this->assertSame('Bosna i Hercegovina', $bebek->country);
        $this->assertSame('guitarist', Artist::where('musicbrainz_id', self::GUITAR)->value('roles'));
        $m = ArtistMember::where('band_id', $band->id)->where('member_id', $bebek->id)->firstOrFail();
        $this->assertSame([1974, 1984], [(int) $m->from_year, (int) $m->to_year]);
        $this->assertSame(2, ArtistMember::where('band_id', $band->id)->count());

        $album = Album::where('musicbrainz_id', self::RG)->firstOrFail();
        $this->assertSame($band->id, $album->artist_id);
        $this->assertSame(1974, (int) $album->release_year);
        $this->assertSame('LP 55-5208', $album->catalog_no);
        $this->assertSame('12″ Vinyl', $album->format);
        $this->assertSame('Jugoton', $album->labelName());
        $this->assertSame(self::LABEL, Label::where('name', 'Jugoton')->value('musicbrainz_id'));
        $this->assertFalse(Album::where('title', 'Najveći hitovi')->exists(), 'Compilations are skipped by default.');

        $title = Track::where('title', "Kad bi' bio bijelo dugme")->firstOrFail();
        $this->assertSame('musicbrainz', $title->origin);
        $this->assertSame($album->id, $title->album_id);
        $this->assertSame(245, $title->duration_seconds);
        $this->assertSame('Goran Bregović', $title->composer);
        $this->assertSame('unknown', $title->broadcast_rights, 'Catalogue songs never enter the radio rotation.');
        $this->assertFalse((bool) $title->is_requestable);
        $this->assertStringStartsWith('EXYU-TRACK-', (string) $title->code);

        $selma->refresh();
        $this->assertNull($selma->origin, 'The library song stays a library song.');
        $this->assertSame(290, $selma->duration_seconds, 'Existing duration is kept.');
        $this->assertSame($album->id, $selma->album_id);
        $this->assertSame('Vlado Dijak', $selma->lyricist);
        $this->assertSame('cleared', $selma->broadcast_rights);
        $this->assertSame(2, Track::where('artist_id', $band->id)->count());

        Http::assertSent(fn (Request $r) => str_contains($r->header('User-Agent')[0] ?? '', 'ExYuRadio-CMS'));
        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/ws/2/release/'.self::REL));
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), '/ws/2/release/'.self::REL_LATER));

        // a second run imports nothing twice
        $counts = [Artist::count(), Album::count(), Track::count(), ArtistMember::count(), EncyclopediaSource::count()];
        foreach ([self::BAND, self::SINGER] as $id) {
            $this->importer()->importArtist($id);
        }
        $this->importer()->importDiscography(self::BAND);
        $this->importer()->importReleaseGroup(self::RG);
        $this->assertSame($counts, [Artist::count(), Album::count(), Track::count(), ArtistMember::count(), EncyclopediaSource::count()]);
    }

    public function test_country_search_is_paged_and_namesakes_are_not_linked(): void
    {
        $this->fakeMusicBrainz();
        Artist::create(['name' => 'Galija', 'slug' => 'galija', 'kind' => 'band']);
        $imp = $this->importer();
        $imp->seed();
        $this->assertTrue(EncyclopediaImportItem::where('type', 'search')->where('external_id', 'RS|1950-2000|0')->exists());

        $match = EncyclopediaImportItem::where('type', 'match')->firstOrFail();
        $imp->process($match);
        $this->assertSame('skipped', $match->fresh()->status, 'Two bands with the same name – nothing is linked automatically.');
        $this->assertNull(Artist::where('name', 'Galija')->value('musicbrainz_id'));

        $search = EncyclopediaImportItem::where('type', 'search')->where('external_id', 'RS|1950-2000|0')->firstOrFail();
        $imp->process($search);
        $this->assertSame('done', $search->fresh()->status);
        $this->assertTrue(EncyclopediaImportItem::where('type', 'artist')->where('external_id', self::BAND)->exists());
        $this->assertTrue(EncyclopediaImportItem::where('type', 'search')->where('external_id', 'RS|1950-2000|100')->exists(), 'The next page is queued.');
        Http::assertSent(fn (Request $r) => str_contains(urldecode($r->url()), 'country:RS AND begin:[1950 TO 2000]'));
    }

    public function test_errors_are_retried_and_the_import_is_off_by_default(): void
    {
        Http::fake(['musicbrainz.org/*' => Http::response('busy', 503)]);
        $this->assertFalse(MusicBrainzImporter::config()['enabled']);
        $this->artisan('exyu:import-musicbrainz')->assertSuccessful()->expectsOutputToContain('isključen');

        $imp = $this->importer();
        $imp->enqueue('artist', self::BAND, 'Bijelo Dugme', 1);
        $item = EncyclopediaImportItem::firstOrFail();
        foreach ([1, 2, 3] as $n) {
            $imp->process($item->fresh());
        }
        $item->refresh();
        $this->assertSame('error', $item->status);
        $this->assertSame(3, $item->attempts);
        $this->assertStringContainsString('503', $item->error);
        $this->assertSame(0, Artist::count());
    }

    public function test_admin_page_settings_and_actions(): void
    {
        $this->fakeMusicBrainz();
        $this->actingAsAdmin();
        $this->get(route('admin.encyclopedia-import.index'))->assertOk()->assertSee('MusicBrainz')->assertSee('Pokreni sada');
        $this->put(route('admin.encyclopedia-import.settings'), ['enabled' => 1, 'countries' => ['RS', 'HR'], 'year_from' => 1960, 'year_to' => 1990, 'tracks' => 1, 'members' => 1])
            ->assertSessionHasNoErrors()->assertRedirect();
        $cfg = MusicBrainzImporter::config();
        $this->assertTrue($cfg['enabled']);
        $this->assertSame(['RS', 'HR'], $cfg['countries']);
        $this->assertFalse($cfg['compilations']);
        $this->put(route('admin.encyclopedia-import.settings'), ['countries' => ['XX']])->assertSessionHasErrors('countries.0');

        $this->post(route('admin.encyclopedia-import.artist'), ['mbid' => 'https://musicbrainz.org/artist/'.self::BAND])->assertRedirect();
        $this->assertSame(1, EncyclopediaImportItem::where('type', 'artist')->where('external_id', self::BAND)->where('priority', 1)->count());
        $this->post(route('admin.encyclopedia-import.artist'), ['mbid' => 'nije link'])->assertSessionHas('error');

        EncyclopediaImportItem::query()->update(['status' => 'error', 'attempts' => 3]);
        $this->post(route('admin.encyclopedia-import.retry'))->assertRedirect();
        $this->assertSame(0, EncyclopediaImportItem::where('status', 'error')->count());
        $this->get(route('admin.encyclopedia-import.index', ['status' => 'pending']))->assertOk()->assertSee(self::BAND);
    }

    public function test_started_job_runs_to_the_end_and_notifies_in_admin(): void
    {
        $this->fakeMusicBrainz();
        $admin = $this->makeUser('super_admin');
        $imp = $this->importer();
        MusicBrainzImporter::saveConfig(['countries' => ['YU'], 'members' => false]);
        $imp->start($admin);
        $this->assertNotNull(MusicBrainzImporter::job());

        // the scheduler continues a started job even when the automatic import is off
        $this->assertFalse(MusicBrainzImporter::config()['enabled']);
        $p = $imp->progress();
        $this->assertTrue($p['active']);

        $imp->run(60, 3);
        $mid = $imp->progress();
        $this->assertGreaterThan(0, $mid['processed']);
        $this->assertGreaterThan(0, $mid['pending']);
        $this->assertSame(100 - $mid['percent'], $mid['remaining_percent']);
        $this->assertSame(0, $admin->notifications()->count(), 'No notification before the end.');

        $imp->run(60);
        $end = $imp->progress();
        $this->assertSame(0, $end['pending']);
        $this->assertSame(100, $end['percent']);
        $this->assertFalse($end['active'], 'The job ends by itself.');
        $this->assertNull(MusicBrainzImporter::job());
        $n = $admin->notifications()->first();
        $this->assertNotNull($n, 'Notification in Admin → Obaveštenja.');
        $this->assertStringContainsString('MusicBrainz', json_encode($n->data, JSON_UNESCAPED_UNICODE));
        $this->assertStringContainsString('Dodato: 1 izvođača', json_encode($n->data, JSON_UNESCAPED_UNICODE));
        $this->assertStringContainsString('Dodato', (string) $end['summary']);

        // a later empty run does not notify again
        $imp->run(5);
        $this->assertSame(1, $admin->notifications()->count());
    }

    public function test_admin_progress_bar_start_and_stop(): void
    {
        Http::fake(['musicbrainz.org/*' => Http::response(['count' => 0, 'artists' => []])]);
        $this->actingAsAdmin();
        $this->get(route('admin.encyclopedia-import.index'))->assertOk()->assertSee('data-import-progress', false)->assertSee('preostalo');
        $this->post(route('admin.encyclopedia-import.run'))->assertRedirect()->assertSessionHas('success');
        $this->getJson(route('admin.encyclopedia-import.progress'))->assertOk()->assertJsonStructure(['percent', 'remaining_percent', 'pending', 'processed', 'total', 'eta_minutes', 'running', 'active', 'imported']);

        app(MusicBrainzImporter::class)->start();
        MusicBrainzImporter::saveConfig(['enabled' => true]);
        $this->post(route('admin.encyclopedia-import.stop'))->assertRedirect();
        $this->assertNull(MusicBrainzImporter::job());
        $this->assertFalse(MusicBrainzImporter::config()['enabled'], 'Stop also turns the automatic import off.');
        $this->artisan('exyu:import-musicbrainz')->expectsOutputToContain('isključen')->assertSuccessful();
    }

    // ================================================================== 2.7.5 song and album details

    private const SINGLE = 'abababab-0000-0000-0000-000000000001';

    private const VA_RG = 'abababab-0000-0000-0000-000000000002';

    /** MusicBrainz releases of the band (own, other performers'), the composition of "Selma", Wikidata facts. */
    private function fakeWithDetails(): void
    {
        Http::fake(function (Request $r) {
            $url = $r->url();
            $path = parse_url($url, PHP_URL_PATH);
            parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
            $track = fn ($pos, $rid) => ['position' => $pos, 'title' => 'x', 'recording' => ['id' => $rid]];

            return match (true) {
                $path === '/ws/2/release' && ($q['artist'] ?? null) === self::BAND => Http::response(['release-count' => 3, 'releases' => [
                    ['id' => self::REL, 'date' => '1974-11-29', 'release-group' => ['id' => self::RG, 'title' => 'Kad bi\' bio bijelo dugme', 'primary-type' => 'Album'],
                        'artist-credit' => [['name' => 'Bijelo Dugme', 'artist' => ['id' => self::BAND]]], 'media' => [['position' => 1, 'tracks' => [$track(1, 'r1'), $track(2, 'r2')]]]],
                    ['id' => 'c1', 'date' => '1990', 'release-group' => ['id' => self::RG_COMP, 'title' => 'Najveći hitovi', 'primary-type' => 'Album', 'secondary-types' => ['Compilation'], 'first-release-date' => '1990'],
                        'artist-credit' => [['name' => 'Bijelo Dugme', 'artist' => ['id' => self::BAND]]], 'media' => [['position' => 1, 'tracks' => [$track(1, 'zz'), $track(3, 'r2')]]]],
                    ['id' => 's1', 'date' => '1974', 'release-group' => ['id' => self::SINGLE, 'title' => 'Selma / Kad bi\' bio', 'primary-type' => 'Single', 'first-release-date' => '1974'],
                        'artist-credit' => [['name' => 'Bijelo Dugme', 'artist' => ['id' => self::BAND]]], 'media' => [['position' => 1, 'tracks' => [$track('A', 'r2'), $track('B', 'r1')]]]],
                ]]),
                $path === '/ws/2/release' && ($q['track_artist'] ?? null) === self::BAND => Http::response(['release-count' => 1, 'releases' => [
                    ['id' => 'v1', 'date' => '1976', 'release-group' => ['id' => self::VA_RG, 'title' => 'Jugoslovenski rok 1975', 'primary-type' => 'Album', 'secondary-types' => ['Compilation'], 'first-release-date' => '1976'],
                        'artist-credit' => [['name' => 'Various Artists', 'artist' => ['id' => MusicBrainzImporter::VARIOUS_ARTISTS]]],
                        'media' => [['position' => 1, 'tracks' => [$track(1, 'other')]], ['position' => 2, 'tracks' => [$track(5, 'r2')]]]],
                ]]),
                $path === '/ws/2/recording/r2' => Http::response(['id' => 'r2', 'relations' => [['type' => 'performance', 'work' => ['id' => 'w2']]]]),
                $path === '/ws/2/work/w2' => Http::response(['id' => 'w2', 'relations' => [['type' => 'wikidata', 'url' => ['resource' => 'https://www.wikidata.org/wiki/Q2000']]]]),
                $path === '/ws/2/recording' && ($q['work'] ?? null) === 'w2' => Http::response(['recordings' => [
                    ['artist-credit' => [['name' => 'Bijelo Dugme', 'artist' => ['id' => self::BAND]]]],
                    ['artist-credit' => [['name' => 'Pevač Jedan', 'joinphrase' => ' & ', 'artist' => ['id' => 'p1']], ['name' => 'Pevač Dva', 'artist' => ['id' => 'p2']]]],
                    ['artist-credit' => [['name' => 'Grupa Tri', 'artist' => ['id' => 'p3']]]],
                    ['artist-credit' => [['name' => 'Grupa Tri', 'artist' => ['id' => 'p3']]]],
                ]]),
                $path === '/ws/2/release-group/'.self::RG => Http::response(['id' => self::RG, 'primary-type' => 'Album', 'relations' => [['type' => 'wikidata', 'url' => ['resource' => 'https://www.wikidata.org/wiki/Q5000']]]]),
                str_starts_with($url, 'https://www.wikidata.org/wiki/Special:EntityData/Q2000.json') => Http::response(['entities' => ['Q2000' => ['claims' => [
                    'P166' => [['mainsnak' => ['datavalue' => ['value' => ['id' => 'Q3000']]], 'qualifiers' => ['P585' => [['datavalue' => ['value' => ['time' => '+1976-00-00T00:00:00Z']]]]]]],
                    'P1344' => [['mainsnak' => ['datavalue' => ['value' => ['id' => 'Q4000']]], 'qualifiers' => ['P1352' => [['datavalue' => ['value' => ['amount' => '+2']]]]]]],
                ]]]]),
                str_starts_with($url, 'https://www.wikidata.org/wiki/Special:EntityData/Q5000.json') => Http::response(['entities' => ['Q5000' => ['claims' => [
                    'P162' => [['mainsnak' => ['datavalue' => ['value' => ['id' => 'Q6000']]]]],
                ]]]]),
                str_starts_with($url, 'https://www.wikidata.org/w/api.php') => Http::response(['entities' => [
                    'Q3000' => ['labels' => ['sr' => ['value' => 'Тест награда'], 'en' => ['value' => 'Test award']]],
                    'Q4000' => ['labels' => ['sr-el' => ['value' => 'Test festival'], 'en' => ['value' => 'Test festival']]],
                    'Q6000' => ['labels' => ['hr' => ['value' => 'Test Producent']]],
                ]]),
                str_starts_with($url, 'https://coverartarchive.org/') => Http::response('', 404),
                default => $this->musicBrainzResponse($r),
            };
        });
    }

    private function importBandWithDetails(): array
    {
        $this->fakeWithDetails();
        MusicBrainzImporter::saveConfig(['members' => false, 'images_artists' => false]);
        $band = Artist::create(['name' => 'Bijelo dugme', 'slug' => 'bijelo-dugme', 'kind' => 'band']);
        $selma = Track::create(['artist_id' => $band->id, 'title' => 'Selma', 'slug' => 'selma', 'broadcast_rights' => 'cleared']);
        $r = $this->importer()->run(60);
        $this->assertSame(0, $r['errors'], json_encode(EncyclopediaImportItem::where('status', 'error')->pluck('error', 'type')));

        return [$band->fresh(), $selma->fresh()];
    }

    public function test_song_order_compilations_singles_and_facts_are_imported_with_sources(): void
    {
        [$band, $selma] = $this->importBandWithDetails();
        $album = Album::where('musicbrainz_id', self::RG)->firstOrFail();
        $this->assertSame('album', $album->type);
        $this->assertSame(["Kad bi' bio bijelo dugme", 'Selma'], $album->tracklist->pluck('title')->all(), 'Release order, not alphabetical.');
        $this->assertSame(2, (int) $album->tracklist->last()->pivot->position);

        // compilations and singles the song is on
        $releases = $selma->releases()->get();
        $this->assertSame(['Kad bi\' bio bijelo dugme', 'Selma / Kad bi\' bio', 'Jugoslovenski rok 1975', 'Najveći hitovi'], $releases->pluck('title')->all());
        $comp = Album::where('musicbrainz_id', self::RG_COMP)->firstOrFail();
        $this->assertSame('compilation', $comp->type);
        $this->assertSame($band->id, $comp->artist_id);
        $this->assertSame(3, (int) $comp->tracklist->first()->pivot->position);
        $this->assertSame('single', Album::where('musicbrainz_id', self::SINGLE)->value('type'));
        $va = Album::with('artist')->where('musicbrainz_id', self::VA_RG)->firstOrFail();
        $this->assertSame('Razni izvođači', $va->artist->name);
        $this->assertSame([2, 5], [(int) $va->tracklist->first()->pivot->disc, (int) $va->tracklist->first()->pivot->position]);
        $this->assertSame(1, $va->tracklist->count(), 'Only songs that are in the archive are linked – nothing else is created.');
        $this->assertSame([], app(\App\Services\ArchiveSearch::class)->artists('razni')->pluck('name')->all(), '"Razni izvođači" is not listed as a performer.');
        $this->assertTrue(EncyclopediaSource::where('subject_id', $va->id)->where('url', 'https://musicbrainz.org/release-group/'.self::VA_RG)->exists());

        // facts – each with its source
        $this->assertSame('w2', $selma->work_mbid);
        $facts = $selma->facts()->get()->keyBy('kind');
        $this->assertSame('Pesmu su snimili i drugi izvođači: Pevač Jedan & Pevač Dva, Grupa Tri.', $facts['covers']->t('body', 'sr'));
        $this->assertSame('https://musicbrainz.org/work/w2', $facts['covers']->source_url);
        $this->assertSame('Nagrada: Test nagrada (1976).', $facts['award']->t('body', 'sr'), 'Serbian Cyrillic label in Latin script.');
        $this->assertSame('Award: Test award (1976).', $facts['award']->t('body', 'en'));
        $this->assertSame('Učešće: Test festival, 2. mesto.', $facts['festival']->t('body', 'sr'));
        $this->assertSame('https://www.wikidata.org/wiki/Q2000', $facts['festival']->source_url);
        $afacts = $album->facts()->get()->keyBy('kind');
        $this->assertSame('Album je objavljen u 2 različita izdanja (1974–1999).', $afacts['releases']->t('body', 'sr'));
        $this->assertSame('Producent: Test Producent.', $afacts['producer']->t('body', 'sr'));
        $this->assertFalse(EncyclopediaImportItem::where('type', 'song_facts')->where('external_id', 'r1')->exists(), 'Catalogue songs get facts only when a listener opens them.');

        // nothing twice
        $counts = [Album::count(), \App\Models\EncyclopediaFact::count(), \DB::table('album_track')->count()];
        $this->importer()->importAppearances(self::BAND);
        $this->importer()->importSongFacts('r2');
        $this->importer()->importAlbumFacts(self::RG);
        $this->assertSame($counts, [Album::count(), \App\Models\EncyclopediaFact::count(), \DB::table('album_track')->count()]);
    }

    public function test_listener_sees_everything_about_a_song_and_an_album(): void
    {
        [$band, $selma] = $this->importBandWithDetails();
        $selma->update(['composer' => 'Goran Bregović', 'lyricist' => 'Vlado Dijak']);
        $album = Album::where('musicbrainz_id', self::RG)->firstOrFail();

        $page = $this->get($selma->url('sr'))->assertOk();
        $page->assertSee('data-song-details', false)->assertSee('Goran Bregović')->assertSee('Vlado Dijak')
            ->assertSee('data-song-album', false)->assertSee('Studijski album')
            ->assertSee('data-song-compilations', false)->assertSee('Najveći hitovi')->assertSee('Jugoslovenski rok 1975')->assertSee('Razni izvođači')
            ->assertSee('data-song-facts', false)->assertSee('Pevač Jedan &amp; Pevač Dva', false)->assertSee('https://musicbrainz.org/work/w2', false)
            ->assertSee('Test festival, 2. mesto')->assertSee('"@type":"MusicRecording"', false)
            ->assertSee('data-request-track="'.$selma->id.'"', false);

        $panel = $this->get($selma->panelUrl('sr'))->assertOk()->assertHeader('X-Robots-Tag', 'noindex');
        $this->assertStringNotContainsString('<html', $panel->getContent(), 'The panel is a fragment.');
        $panel->assertSee('data-song-page', false)->assertSee('Najveći hitovi');

        $this->get($album->url('sr'))->assertOk()->assertSee('data-album-tracklist', false)->assertSee('Producent: Test Producent.')
            ->assertSee('data-album-also-on', false)->assertSee('Jugoslovenski rok 1975')->assertSeeInOrder(["Kad bi' bio bijelo dugme", 'Selma'], false);
        $this->get(lroute('album.panel', ['album' => $album->id], 'sr'))->assertOk()->assertSee('data-album-page', false);

        // the archive and the artist page open the panel
        $this->get(lroute('archive', [], 'sr').'?q=selma')->assertOk()->assertSee('data-panel="'.$selma->panelUrl('sr').'"', false);
        $this->get($band->url('sr'))->assertOk()->assertSee('data-panel="'.$selma->panelUrl('sr').'"', false);
        $this->get(lroute('song', ['slug' => 'nema-je'], 'sr'))->assertNotFound();
    }

    public function test_opening_a_catalogue_song_fetches_its_facts_first(): void
    {
        [$band] = $this->importBandWithDetails();
        $kad = Track::where('musicbrainz_id', 'r1')->firstOrFail();
        $this->get($kad->panelUrl('sr'))->assertOk();
        $item = EncyclopediaImportItem::where('type', 'song_facts')->where('external_id', 'r1')->firstOrFail();
        $this->assertSame(5, $item->priority);
        $this->assertSame('pending', $item->status);
        // the import is off: the scheduler still handles the facts of opened songs
        app(\App\Support\Settings::class)->set('encyclopedia.details_version', '2.7.5', 'encyclopedia'); // the one-time update already ran
        $this->artisan('exyu:import-musicbrainz')->expectsOutputToContain('Zanimljivosti za otvorene pesme')->assertSuccessful();
        $this->assertNotSame('pending', $item->fresh()->status);
    }

    public function test_already_imported_archive_is_updated_once_by_itself(): void
    {
        $this->fakeWithDetails();
        $band = Artist::create(['name' => 'Bijelo Dugme', 'slug' => 'bd', 'kind' => 'band', 'musicbrainz_id' => self::BAND]);
        $album = Album::create(['artist_id' => $band->id, 'title' => "Kad bi' bio bijelo dugme", 'slug' => 'kbbbd', 'musicbrainz_id' => self::RG]);
        Track::create(['artist_id' => $band->id, 'album_id' => $album->id, 'title' => 'Selma', 'slug' => 's', 'musicbrainz_id' => 'r2', 'broadcast_rights' => 'cleared']);
        // the state before 2.7.5: everything done, nothing about compilations or facts
        foreach ([['artist', self::BAND], ['albums', self::BAND], ['release_group', self::RG]] as [$t, $id]) {
            EncyclopediaImportItem::create(['type' => $t, 'external_id' => $id, 'status' => 'done']);
        }
        $admin = $this->makeUser('super_admin');

        $imp = $this->importer();
        $this->assertGreaterThan(0, $imp->upgradeIfNeeded());
        $this->assertNotNull(MusicBrainzImporter::job(), 'Runs as a job: progress bar and notification.');
        $this->assertSame('pending', EncyclopediaImportItem::where('type', 'albums')->value('status'));
        foreach (['appearances', 'album_facts', 'song_facts', 'release_group'] as $type) {
            $this->assertTrue(EncyclopediaImportItem::where('type', $type)->where('status', 'pending')->exists(), $type);
        }
        $this->assertNull($imp->upgradeIfNeeded(), 'Only once.');

        $imp->run(60);
        $this->assertSame('album', $album->fresh()->type);
        $this->assertSame(2, $album->fresh()->tracklist->count());
        $this->assertTrue(Album::where('musicbrainz_id', self::VA_RG)->exists());
        $this->assertTrue(Track::where('musicbrainz_id', 'r2')->first()->facts()->where('kind', 'covers')->exists());
        $this->assertNull(MusicBrainzImporter::job());
        $this->assertStringContainsString('zanimljivosti', json_encode($admin->notifications()->first()?->data, JSON_UNESCAPED_UNICODE));
    }

    public function test_admin_manages_facts_and_starts_the_update(): void
    {
        [$band, $selma] = $this->importBandWithDetails();
        $this->actingAsAdmin();
        $this->get(route('admin.encyclopedia-facts.index'))->assertOk()->assertSee('Pevač Jedan')->assertSee('data-fact-create', false);
        $this->get(route('admin.encyclopedia-facts.index', ['origin' => 'wikidata']))->assertOk()->assertSee('Test festival')->assertDontSee('Pevač Jedan');
        $this->get(route('admin.encyclopedia-facts.index', ['q' => 'selma']))->assertOk()->assertSee('Test festival');
        $this->getJson(route('admin.encyclopedia-facts.subjects', ['q' => 'selma']))->assertOk()->assertJsonFragment(['id' => 'track:'.$selma->id]);

        $this->post(route('admin.encyclopedia-facts.store'), ['subject' => 'track:'.$selma->id, 'body_sr' => 'Urednička činjenica.', 'source_url' => 'https://example.org/izvor'])->assertRedirect()->assertSessionHas('success');
        $editor = \App\Models\EncyclopediaFact::where('origin', 'editor')->firstOrFail();
        $this->get($selma->url('sr'))->assertSee('Urednička činjenica.')->assertSee('https://example.org/izvor', false);

        $covers = $selma->facts()->where('kind', 'covers')->firstOrFail();
        $this->put(route('admin.encyclopedia-facts.update', $covers), ['is_active' => 0])->assertRedirect();
        $this->get($selma->url('sr'))->assertDontSee('Pevač Jedan');
        $this->delete(route('admin.encyclopedia-facts.destroy', $covers))->assertRedirect();
        $this->assertNotNull($covers->fresh(), 'Facts from open sources are hidden, not deleted (they would come back).');
        $this->importer()->importSongFacts('r2');
        $this->assertFalse($covers->fresh()->is_active, 'A hidden fact stays hidden after the next import.');
        $this->delete(route('admin.encyclopedia-facts.destroy', $editor))->assertRedirect();
        $this->assertNull($editor->fresh());

        $this->get(route('admin.encyclopedia-import.index'))->assertOk()->assertSee('data-upgrade-card', false);
        $this->post(route('admin.encyclopedia-import.upgrade'))->assertRedirect()->assertSessionHas('success');
    }
}
