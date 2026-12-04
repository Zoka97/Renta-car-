<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\ArchiveItem;
use App\Models\Artist;
use App\Models\ArtistMember;
use App\Models\Festival;
use App\Models\FestivalEdition;
use App\Models\FestivalPerformance;
use App\Models\HistoricalEvent;
use App\Models\Label;
use App\Models\Media;
use App\Models\Place;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\SongOfDay;
use App\Models\Track;
use App\Services\Retro\SongOfDayPicker;
use Tests\TestCase;

class EncyclopediaRetroTest extends TestCase
{
    private function band(array $attrs = []): Artist
    {
        return Artist::create($attrs + ['name' => 'Test Bend', 'slug' => 'test-bend', 'kind' => 'band']);
    }

    private function track(Artist $artist, array $attrs = []): Track
    {
        return Track::create($attrs + ['artist_id' => $artist->id, 'title' => 'Test Pesma', 'slug' => 'test-pesma-'.uniqid(), 'match_key' => uniqid(), 'broadcast_rights' => 'cleared']);
    }

    public function test_admin_crud_pages_for_encyclopedia_and_retro_open(): void
    {
        $this->actingAsAdmin();
        foreach (['encyclopedia', 'labels.index', 'labels.create', 'festivals.index', 'festivals.create', 'festival-editions.index', 'festival-editions.create',
            'festival-performances.index', 'festival-performances.create', 'artist-members.index', 'artist-members.create', 'historical-events.index',
            'historical-events.create', 'places.index', 'places.create', 'songs-of-day.index', 'songs-of-day.create', 'archive-items.index',
            'archive-items.create', 'quizzes.index', 'quizzes.create', 'quiz-questions.create'] as $r) {
            $this->get(route('admin.'.$r))->assertOk();
        }
    }

    public function test_editor_creates_encyclopedia_entries_through_the_admin(): void
    {
        $this->actingAsAdmin('editor');
        $band = $this->band();
        $member = Artist::create(['name' => 'Test Muzičar', 'slug' => 'test-muzicar', 'kind' => 'solo']);

        $this->post(route('admin.places.store'), ['name' => 'Sarajevo', 'country' => 'BiH', 'lat' => '43.8563', 'lng' => '18.4131'])->assertRedirect();
        $place = Place::firstOrFail();
        $this->post(route('admin.labels.store'), ['name' => 'Test Label', 'city' => 'Zagreb', 'founded_year' => 1947, 'description' => ['sr' => '<p>Opis</p><script>x</script>']])->assertRedirect();
        $label = Label::firstOrFail();
        $this->assertSame('test-label', $label->slug);
        $this->assertStringNotContainsString('<script', (string) $label->t('description'));

        $this->post(route('admin.artist-members.store'), ['band_id' => $band->id, 'member_id' => $member->id, 'role' => 'gitara', 'from_year' => 1974, 'to_year' => 1989])->assertRedirect();
        $this->post(route('admin.artist-members.store'), ['band_id' => $band->id, 'member_id' => $band->id])->assertSessionHasErrors('member_id');
        $this->assertSame(1, ArtistMember::count());

        $this->post(route('admin.festivals.store'), ['name' => 'Test Festival', 'city' => 'Split', 'place_id' => $place->id, 'first_year' => 1960])->assertRedirect();
        $fest = Festival::firstOrFail();
        $this->post(route('admin.festival-editions.store'), ['festival_id' => $fest->id, 'year' => 1975, 'starts_on' => '1975-07-10'])->assertRedirect();
        $this->post(route('admin.festival-editions.store'), ['festival_id' => $fest->id, 'year' => 1975])->assertSessionHasErrors('year');
        $edition = FestivalEdition::firstOrFail();
        $this->post(route('admin.festival-performances.store'), ['festival_edition_id' => $edition->id, 'artist_id' => $band->id, 'song_title' => 'Pobednička pesma', 'placement' => 1, 'award' => 'Prva nagrada'])->assertRedirect();

        // Events need a source; impossible dates are rejected; day without month is dropped.
        $this->post(route('admin.historical-events.store'), ['title' => ['sr' => 'Bez izvora'], 'event_year' => 1980])->assertSessionHasErrors('source');
        $this->post(route('admin.historical-events.store'), ['title' => ['sr' => 'Loš datum'], 'event_year' => 1981, 'event_month' => 2, 'event_day' => 30, 'source' => 'Knjiga'])->assertSessionHasErrors('event_day');
        $this->post(route('admin.historical-events.store'), ['title' => ['sr' => 'Osnivanje benda'], 'event_year' => 1974, 'event_month' => 1, 'event_day' => 1, 'artist_id' => $band->id, 'source' => 'Knjiga', 'is_published' => 1])->assertRedirect();
        $this->assertSame('1. 1. 1974.', HistoricalEvent::firstOrFail()->dateLabel());

        $this->get(route('admin.festivals.edit', $fest))->assertOk()->assertSee('1975');
        $this->get(route('admin.festival-editions.edit', $edition))->assertOk()->assertSee('Pobednička pesma');
        $this->assertDatabaseHas('audit_logs', ['event' => 'created', 'auditable_type' => Label::class]);
    }

    public function test_public_encyclopedia_pages_show_only_stored_data(): void
    {
        $place = Place::create(['name' => 'Sarajevo', 'country' => 'BiH', 'lat' => 43.8563, 'lng' => 18.4131]);
        $band = $this->band(['origin_place_id' => $place->id, 'active_from' => 1974, 'active_to' => 1989]);
        $member = Artist::create(['name' => 'Test Muzičar', 'slug' => 'test-muzicar', 'kind' => 'solo']);
        ArtistMember::create(['band_id' => $band->id, 'member_id' => $member->id, 'role' => 'gitara', 'from_year' => 1974]);
        $label = Label::create(['name' => 'Test Label', 'slug' => 'test-label', 'city' => 'Zagreb']);
        $album = Album::create(['artist_id' => $band->id, 'title' => 'Prvi Album', 'slug' => 'prvi-album', 'release_year' => 1974, 'label_id' => $label->id, 'format' => 'LP']);
        $fest = Festival::create(['name' => 'Test Festival', 'slug' => 'test-festival', 'place_id' => $place->id]);
        $ed = FestivalEdition::create(['festival_id' => $fest->id, 'year' => 1976, 'starts_on' => '1976-07-10']);
        FestivalPerformance::create(['festival_edition_id' => $ed->id, 'artist_id' => $band->id, 'song_title' => 'Festivalska', 'placement' => 1]);
        HistoricalEvent::create(['title' => ['sr' => 'Objavljen događaj', 'en' => 'Published event'], 'event_year' => 1977, 'artist_id' => $band->id, 'source' => 'Časopis', 'is_published' => true]);
        HistoricalEvent::create(['title' => ['sr' => 'Skriveni događaj'], 'event_year' => 1977, 'source' => 'Časopis', 'is_published' => false]);

        $this->get(lroute('encyclopedia', [], 'sr'))->assertOk()->assertSee('Test Label')->assertSee('Test Festival')->assertSee('Objavljen događaj')->assertDontSee('Skriveni događaj');
        $this->get($label->url('sr'))->assertOk()->assertSee('Prvi Album');
        $this->get($fest->url('sr'))->assertOk()->assertSee('1976')->assertSee('Festivalska');
        $this->get(lroute('timeline', [], 'sr').'?decade=1970')->assertOk()->assertSee('Prvi Album')->assertSee('Objavljen događaj')->assertSee('Festivalska')->assertDontSee('Skriveni događaj');
        $this->get(lroute('timeline', [], 'sr').'?decade=1975')->assertNotFound();
        $this->get(lroute('map', [], 'sr'))->assertOk()->assertSee('Sarajevo')->assertSee('Prikaži mapu');
        $this->get($band->url('sr'))->assertOk()->assertSee('Test Muzičar')->assertSee('gitara')->assertSee('Festivalska')->assertSee('Objavljen događaj');
        $this->get($member->url('sr'))->assertOk()->assertSee('Test Bend');
        $this->get($album->url('sr'))->assertOk()->assertSee('Test Label')->assertSee('LP');
        $this->get(lroute('encyclopedia', [], 'en'))->assertOk()->assertSee('Published event');
        $this->get('/sitemap.xml')->assertOk()->assertSee($label->url('sr'), false);
        $this->getJson(route('api.events'))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.source', 'Časopis');
    }

    public function test_disabled_modules_hide_public_pages(): void
    {
        $this->actingAsAdmin();
        $this->post(route('admin.modules.toggle', 'encyclopedia'), ['enabled' => 0])->assertRedirect();
        $this->get(lroute('encyclopedia', [], 'sr'))->assertNotFound();
        $this->get(route('admin.labels.index'))->assertStatus(403);
        $this->get(route('admin.encyclopedia'))->assertOk(); // overview still works for the retro module
        // Both modules require the music archive: it cannot be switched off while they are on.
        $this->post(route('admin.modules.toggle', 'encyclopedia'), ['enabled' => 1]);
        $this->post(route('admin.modules.toggle', 'music_archive'), ['enabled' => 0])->assertSessionHas('error');
        $this->assertTrue(module_enabled('music_archive'));
        $this->post(route('admin.modules.toggle', 'retro_features'), ['enabled' => 0]);
        $this->get(lroute('song_of_day', [], 'sr'))->assertNotFound();
        $this->get(route('admin.quizzes.index'))->assertStatus(403);
        $this->post(route('admin.modules.toggle', 'encyclopedia'), ['enabled' => 0]);
        $this->post(route('admin.modules.toggle', 'automation'), ['enabled' => 0]);
        $this->post(route('admin.modules.toggle', 'music_archive'), ['enabled' => 0])->assertSessionMissing('error');
        $this->assertFalse(module_enabled('music_archive'));
        $this->post(route('admin.modules.toggle', 'encyclopedia'), ['enabled' => 1])->assertSessionHas('error');
    }

    public function test_song_of_day_manual_and_automatic(): void
    {
        $user = $this->actingAsAdmin();
        $band = $this->band();
        $t1 = $this->track($band, ['title' => 'Prava pesma']);
        $this->track($band, ['title' => 'Bez prava', 'broadcast_rights' => 'unknown']);

        $this->get(lroute('song_of_day', [], 'sr'))->assertOk()->assertSee('još nije izabrana');
        $this->get(lroute('home', [], 'sr'))->assertOk()->assertDontSee('Prava pesma');

        $this->post(route('admin.songs-of-day.store'), ['day' => today()->toDateString(), 'track_id' => $t1->id, 'note' => ['sr' => 'Zato što je dobra']])->assertRedirect();
        $this->post(route('admin.songs-of-day.store'), ['day' => today()->toDateString(), 'track_id' => $t1->id])->assertSessionHasErrors('day');
        $song = SongOfDay::firstOrFail();
        $this->assertSame($user->id, $song->chosen_by);
        $this->assertFalse($song->is_auto);
        $this->get(lroute('song_of_day', [], 'sr'))->assertOk()->assertSee('Prava pesma')->assertSee('Zato što je dobra');
        $this->getJson(route('api.song-of-day'))->assertOk()->assertJsonPath('data.title', 'Prava pesma');

        // Automatic pick: only cleared tracks, never one used in the last year.
        $song->delete();
        $picked = app(SongOfDayPicker::class)->pick();
        $this->assertSame($t1->id, $picked->track_id);
        $this->assertTrue($picked->is_auto);
        $this->assertNull(app(SongOfDayPicker::class)->pick(today()->addDay()), 'The only cleared track was used today.');
        $this->setting('retro.song_of_day_auto', false, 'retro');
        $this->artisan('exyu:song-of-day')->expectsOutputToContain('isključen')->assertExitCode(0);
    }

    public function test_on_this_day_uses_exact_dates_only(): void
    {
        HistoricalEvent::create(['title' => ['sr' => 'Tačan datum'], 'event_year' => 1980, 'event_month' => today()->month, 'event_day' => today()->day, 'source' => 'X', 'is_published' => true]);
        HistoricalEvent::create(['title' => ['sr' => 'Samo godina'], 'event_year' => 1980, 'source' => 'X', 'is_published' => true]);
        $this->get(lroute('on_this_day', [], 'sr'))->assertOk()->assertSee('Tačan datum')->assertDontSee('Samo godina');
        $this->get(lroute('on_this_day', [], 'sr').'?d=02-29')->assertOk()->assertSee('29.');
        $this->get(lroute('on_this_day', [], 'sr').'?d=13-45')->assertOk(); // invalid → today
        $this->getJson(route('api.on-this-day'))->assertOk()->assertJsonCount(1, 'data');
        $this->getJson(route('api.on-this-day', ['month' => 2, 'day' => 30]))->assertStatus(422);
    }

    public function test_decade_page(): void
    {
        $band = $this->band(['active_from' => 1978, 'active_to' => 1990]);
        Album::create(['artist_id' => $band->id, 'title' => 'Osamdesete', 'slug' => 'osamdesete', 'release_year' => 1984]);
        $this->track($band, ['title' => 'Hit 84', 'release_year' => 1984])->forceFill(['play_count' => 12])->save();
        $this->get(lroute('decade', ['decade' => 1980], 'sr'))->assertOk()->assertSee('Osamdesete')->assertSee('Hit 84')->assertSee('Test Bend');
        $this->get(lroute('decade', ['decade' => 1960], 'sr'))->assertOk()->assertSee('još nema podataka');
        $this->get(lroute('decade', ['decade' => 1985], 'sr'))->assertNotFound();
        $this->get(lroute('decade', ['decade' => 1940], 'sr'))->assertNotFound();
    }

    public function test_quiz_flow_and_validation(): void
    {
        $this->actingAsAdmin();
        $this->post(route('admin.quizzes.store'), ['title' => ['sr' => 'Kviz 80-ih'], 'decade' => 1980, 'is_published' => 1])->assertRedirect();
        $quiz = Quiz::firstOrFail();
        // Not visible without questions.
        $this->get($quiz->url('sr'))->assertNotFound();
        $this->post(route('admin.quiz-questions.store'), ['quiz_id' => $quiz->id, 'question' => ['sr' => 'P1'], 'options' => ['sr' => "A\nB"], 'correct' => 3])->assertSessionHasErrors('options');
        $this->post(route('admin.quiz-questions.store'), ['quiz_id' => $quiz->id, 'question' => ['sr' => 'Koji je tačan?'], 'options' => ['sr' => "Prvi\nDrugi\nTreći"], 'correct' => 2, 'explanation' => ['sr' => 'Zato']])
            ->assertRedirect(route('admin.quizzes.edit', $quiz));
        $this->post(route('admin.quiz-questions.store'), ['quiz_id' => $quiz->id, 'question' => ['sr' => 'Drugo pitanje'], 'options' => ['sr' => "Da\nNe"], 'correct' => 1]);
        [$q1, $q2] = QuizQuestion::orderBy('id')->get()->all();

        $this->get(lroute('quizzes', [], 'sr'))->assertOk()->assertSee('Kviz 80-ih');
        $this->get($quiz->url('sr'))->assertOk()->assertSee('Koji je tačan?')->assertDontSee('Zato');
        $this->post(lroute('quiz.submit', ['slug' => $quiz->slug], 'sr'), ['answers' => [$q1->id => 2, $q2->id => 2]])
            ->assertOk()->assertSee('1/2')->assertSee('Zato');
        $this->assertDatabaseHas('quiz_attempts', ['quiz_id' => $quiz->id, 'score' => 1, 'total' => 2]);
        $this->get(lroute('decade', ['decade' => 1980], 'sr'))->assertSee('Kviz 80-ih');
        $this->delete(route('admin.quiz-questions.destroy', $q2))->assertRedirect(route('admin.quizzes.edit', $quiz));
    }

    public function test_retro_archive(): void
    {
        $media = Media::create(['disk' => 'public', 'path' => 'media/test.jpg', 'filename' => 'test.jpg', 'original_name' => 'test.jpg', 'mime_type' => 'image/jpeg', 'extension' => 'jpg', 'size' => 100]);
        ArchiveItem::create(['type' => 'poster', 'title' => ['sr' => 'Plakat koncerta'], 'media_id' => $media->id, 'year' => 1982, 'is_published' => true]);
        ArchiveItem::create(['type' => 'cover', 'title' => ['sr' => 'Skriveni omot'], 'media_id' => $media->id, 'year' => 1982, 'is_published' => false]);
        $this->get(lroute('retro_archive', [], 'sr'))->assertOk()->assertSee('Plakat koncerta')->assertDontSee('Skriveni omot');
        $this->get(lroute('retro_archive', [], 'sr').'?type=cover')->assertOk()->assertDontSee('Plakat koncerta');
        $this->get(lroute('retro_archive', [], 'sr').'?decade=1970')->assertOk()->assertDontSee('Plakat koncerta');
        $this->get(lroute('retro_archive', [], 'sr').'?type=albums')->assertOk();
    }

    public function test_navigation_tabs_follow_modules(): void
    {
        $this->actingAsAdmin();
        $this->get(route('admin.encyclopedia'))->assertOk()->assertSee('Izdavačke kuće')->assertSee('Pesma dana');
        $this->post(route('admin.modules.toggle', 'retro_features'), ['enabled' => 0]);
        $this->get(route('admin.encyclopedia'))->assertOk()->assertDontSee('Retro arhiva');
    }
}
