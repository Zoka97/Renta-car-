<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Jingle;
use App\Models\PlaylistTrack;
use App\Models\RotationCategory;
use App\Models\RotationClock;
use App\Models\RotationSchedule;
use App\Models\Track;
use App\Services\Automation\PlaylistGenerator;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** 2.3.0: rotation shares in percent and jingles / station IDs in generated schedules. */
class RotationJinglesTest extends TestCase
{
    private function category(string $name, int $share, int $from, int $to): RotationCategory
    {
        $cat = RotationCategory::create(['name' => $name, 'color' => '#e4762f', 'share_percent' => $share, 'year_from' => $from, 'year_to' => $to, 'is_enabled' => true]);
        for ($a = 1; $a <= 12; $a++) {
            $artist = Artist::create(['name' => "$name izvođač $a", 'slug' => uniqid('a'), 'kind' => 'band']);
            Track::create(['artist_id' => $artist->id, 'title' => "$name pesma $a", 'slug' => uniqid('p'), 'broadcast_rights' => 'cleared', 'release_year' => $from + 1, 'duration_seconds' => 240]);
        }

        return $cat;
    }

    private function schedule(RotationClock $clock): void
    {
        for ($h = 0; $h < 24; $h++) {
            RotationSchedule::create(['weekday' => 1, 'hour' => $h, 'rotation_clock_id' => $clock->id]);
        }
    }

    public function test_percent_clock_follows_category_shares(): void
    {
        $pop = $this->category('Ex-Yu Pop', 25, 1980, 1989);
        $rock = $this->category('Ex-Yu Rok', 25, 1990, 1999);
        $hits = $this->category('Hitovi', 50, 1970, 1979);
        $clock = RotationClock::create(['name' => 'Procenti', 'mode' => 'percent', 'slots' => []]);
        $seq = $clock->sequence();
        $this->assertCount(4, $seq);
        $this->assertSame(2, count(array_keys($seq, $hits->id)));
        $this->assertSame(1, count(array_keys($seq, $pop->id)));
        $this->assertSame(100, RotationCategory::shareTotal());

        $this->schedule($clock);
        $p = app(PlaylistGenerator::class)->generate(Carbon::parse('2027-02-01 00:00'), 1); // Monday, 15 songs × 4 min
        $counts = PlaylistTrack::where('playlist_id', $p->id)->get()->countBy('rotation_category_id');
        $this->assertSame(15, $counts->sum());
        $this->assertEqualsWithDelta(7.5, $counts[$hits->id], 1);
        $this->assertEqualsWithDelta(3.75, $counts[$rock->id], 1);
    }

    public function test_jingles_and_station_ids_are_inserted_only_when_they_exist(): void
    {
        $cat = $this->category('80-e', 100, 1980, 1989);
        $clock = RotationClock::create(['name' => 'Sa džinglovima', 'mode' => 'slots', 'slots' => [$cat->id], 'jingle_every' => 3, 'station_id_at_top' => true]);
        $this->schedule($clock);

        // No jingles in the library: positions are reported, nothing is invented.
        $p = app(PlaylistGenerator::class)->generate(Carbon::parse('2027-02-01 00:00'), 1);
        $this->assertSame(0, PlaylistTrack::where('playlist_id', $p->id)->whereNotNull('jingle_id')->count());
        $this->assertSame(1, $p->report['missing_jingles']['station_id']);
        $this->assertGreaterThan(0, $p->report['missing_jingles']['jingle']);

        $id = Jingle::create(['name' => 'ID – ExYu Radio', 'type' => 'station_id', 'audio_path' => 'ids/exyu.mp3', 'duration_seconds' => 8]);
        Jingle::create(['name' => 'Džingl bez fajla', 'type' => 'jingle']); // not usable: no audio file or playout ID
        Jingle::create(['name' => 'Džingl', 'type' => 'jingle', 'external_id' => 'az-j1', 'duration_seconds' => 12]);
        $p = app(PlaylistGenerator::class)->generate(Carbon::parse('2027-02-01 01:00'), 1);
        $items = PlaylistTrack::where('playlist_id', $p->id)->orderBy('scheduled_at')->orderBy('position')->get();
        $this->assertSame($id->id, $items->first()->jingle_id);
        $this->assertNull($items->first()->track_id);
        $this->assertNull($items[3]->jingle_id);
        $this->assertNotNull($items[4]->jingle_id); // after 3 songs
        $this->assertSame(0, $items->whereNotNull('jingle_id')->where('jingle_id', '!=', $id->id)->filter(fn ($i) => $i->jingle->name === 'Džingl bez fajla')->count());

        // The automation API returns typed items (track / jingle / station_id).
        $up = app(PlaylistGenerator::class)->upcoming(Carbon::parse('2027-02-01 01:00'));
        $this->assertSame('station_id', $up['items'][0]['type']);
        $this->assertSame('track', $up['items'][1]['type']);
        $this->assertStringStartsWith('EXYU-TRACK-', $up['items'][1]['code']);
    }

    public function test_admin_manages_jingles_and_percent_clocks(): void
    {
        $this->actingAsAdmin();
        $this->get(route('admin.jingles.index'))->assertOk()->assertSee('Džinglovi i ID stanice');
        $this->post(route('admin.jingles.store'), ['name' => 'Bez fajla', 'type' => 'jingle'])->assertSessionHasErrors('audio_path');
        $this->post(route('admin.jingles.store'), ['name' => 'ID stanice', 'type' => 'station_id', 'audio_path' => 'ids/a.mp3', 'duration' => 7, 'is_enabled' => 1])->assertRedirect();
        $this->assertSame(7, Jingle::first()->duration_seconds);

        $this->category('Ex-Yu Pop', 25, 1980, 1989);
        $this->get(route('admin.rotation-categories.index'))->assertOk()->assertSee('25 %')->assertSee('data-share-total="25"', false);
        $this->post(route('admin.rotation-clocks.store'), ['name' => 'Procentualni', 'mode' => 'percent', 'jingle_every' => 4])->assertRedirect();
        $clock = RotationClock::where('name', 'Procentualni')->first();
        $this->assertSame('percent', $clock->mode);
        $this->assertSame(4, $clock->jingle_every);
        $this->post(route('admin.rotation-clocks.store'), ['name' => 'Ručni', 'mode' => 'slots'])->assertSessionHasErrors('slots');
        $this->get(route('admin.rotation-clocks.edit', $clock))->assertOk()->assertSee('Zbir: 25 %');
    }
}
