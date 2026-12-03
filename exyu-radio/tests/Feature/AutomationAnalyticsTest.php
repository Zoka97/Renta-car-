<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\ListenerGeo;
use App\Models\ListenerHourly;
use App\Models\ListenerSnapshot;
use App\Models\Playlist;
use App\Models\PlaylistTrack;
use App\Models\RotationCategory;
use App\Models\RotationClock;
use App\Models\RotationSchedule;
use App\Models\StreamSetting;
use App\Models\Track;
use App\Models\TrackHistory;
use App\Services\Automation\PlaylistGenerator;
use App\Services\ListenerAnalytics\ListenerSampler;
use App\Services\ListenerAnalytics\ListenerStats;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class AutomationAnalyticsTest extends TestCase
{
    private function tracks(int $artists, int $perArtist, array $attrs = []): void
    {
        for ($a = 1; $a <= $artists; $a++) {
            $artist = Artist::create(['name' => "Izvođač $a", 'slug' => "izvodjac-$a-".uniqid(), 'kind' => 'band']);
            for ($t = 1; $t <= $perArtist; $t++) {
                Track::create($attrs + ['artist_id' => $artist->id, 'title' => "Pesma $a-$t", 'slug' => uniqid('p'), 'match_key' => uniqid(),
                    'broadcast_rights' => 'cleared', 'release_year' => 1985, 'duration_seconds' => 600]);
            }
        }
    }

    private function setupClock(array $catAttrs = []): RotationCategory
    {
        $cat = RotationCategory::create($catAttrs + ['name' => '80-e', 'color' => '#ff0000', 'year_from' => 1980, 'year_to' => 1989, 'is_enabled' => true]);
        $clock = RotationClock::create(['name' => 'Standard', 'slots' => [$cat->id]]);
        for ($d = 1; $d <= 7; $d++) {
            for ($h = 0; $h < 24; $h++) {
                RotationSchedule::create(['weekday' => $d, 'hour' => $h, 'rotation_clock_id' => $clock->id]);
            }
        }

        return $cat;
    }

    public function test_admin_pages_open(): void
    {
        $this->actingAsAdmin();
        $cat = $this->setupClock();
        foreach (['automation', 'rotation-categories.index', 'rotation-categories.create', 'rotation-clocks.index', 'rotation-clocks.create',
            'automation.schedule', 'automation.playlists', 'automation.report', 'analytics.listeners'] as $r) {
            $this->get(route('admin.'.$r))->assertOk();
        }
        $this->get(route('admin.rotation-categories.edit', $cat))->assertOk()->assertSee('Kategorija je prazna', false);
        $this->get(route('admin.analytics.listeners'))->assertSee('Nije povezan')->assertSee('Još nema nijednog uzorka');
    }

    public function test_generator_respects_rights_and_separation_and_reports_empty_slots(): void
    {
        $this->setting('automation.sep_track_minutes', 180, 'automation');
        $this->setting('automation.sep_artist_minutes', 30, 'automation');
        $this->setting('automation.sep_album_minutes', 0, 'automation');
        $this->setupClock();
        $this->tracks(3, 2);                                   // 6 eligible tracks, 10 min each, 3 artists
        $this->tracks(1, 3, ['broadcast_rights' => 'unknown']); // never eligible
        $this->tracks(1, 3, ['release_year' => 1995]);          // outside the category

        $from = Carbon::parse('2027-02-01 10:00');
        $p = app(PlaylistGenerator::class)->generate($from, 2);
        $items = PlaylistTrack::where('playlist_id', $p->id)->with('track')->orderBy('scheduled_at')->get();

        $this->assertSame('generator', $p->generated_by);
        $this->assertNotEmpty($items);
        foreach ($items as $i) {
            $this->assertSame('cleared', $i->track->broadcast_rights);
            $this->assertSame(1985, (int) $i->track->release_year);
        }
        // a track never repeats within 180 minutes → each of 6 tracks at most once in 2 hours
        $this->assertSame($items->count(), $items->pluck('track_id')->unique()->count());
        // same artist never within 30 minutes
        $byArtist = $items->groupBy(fn ($i) => $i->track->artist_id);
        foreach ($byArtist as $rows) {
            $times = $rows->pluck('scheduled_at')->values();
            for ($k = 1; $k < $times->count(); $k++) {
                $this->assertGreaterThanOrEqual(30, $times[$k - 1]->diffInMinutes($times[$k], true));
            }
        }
        // 6 tracks × 10 min cannot fill 2 hours: the rest is reported, not filled with other music
        $this->assertSame(6, $items->count());
        $this->assertNotEmpty($p->report['empty_slots']);
    }

    public function test_overlap_is_refused_unless_replaced(): void
    {
        $this->setupClock();
        $this->tracks(5, 3);
        $gen = app(PlaylistGenerator::class);
        $first = $gen->generate(Carbon::parse('2027-02-01 00:00'), 3);
        try {
            $gen->generate(Carbon::parse('2027-02-01 02:00'), 3);
            $this->fail('Overlap should be refused');
        } catch (\RuntimeException) {
        }
        $gen->generate(Carbon::parse('2027-02-01 02:00'), 3, null, true);
        $this->assertNull(Playlist::find($first->id));
        $this->assertSame(1, Playlist::generated()->count());
    }

    public function test_hours_without_clock_are_reported(): void
    {
        $this->setupClock();
        $this->tracks(5, 3);
        RotationSchedule::where('weekday', 1)->where('hour', 1)->delete();
        $p = app(PlaylistGenerator::class)->generate(Carbon::parse('2027-02-01 00:00'), 2); // Monday
        $this->assertSame(['2027-02-01 01:00'], $p->report['no_clock']);
        $this->assertFalse(PlaylistTrack::where('playlist_id', $p->id)->where('scheduled_at', '>=', '2027-02-01 01:00:00')->exists());
    }

    public function test_admin_generates_views_exports_and_deletes_schedule(): void
    {
        $this->actingAsAdmin();
        $this->setupClock();
        $this->tracks(5, 3);
        $this->post(route('admin.automation.generate'), ['date' => '2027-03-01', 'hour' => 6, 'hours' => 1])->assertRedirect();
        $p = Playlist::generated()->firstOrFail();
        $this->get(route('admin.automation.playlists.show', $p))->assertOk()->assertSee('Pesma');
        $csv = $this->get(route('admin.automation.playlists.export', $p));
        $csv->assertOk();
        $this->assertStringContainsString('scheduled_at,type,code,artist,title', $csv->streamedContent());
        // a second run over the same period without "replace" is refused
        $this->post(route('admin.automation.generate'), ['date' => '2027-03-01', 'hour' => 6, 'hours' => 1])->assertSessionHas('error');
        // generated schedules are not editable as manual playlists
        $this->get(route('admin.playlists.edit', $p))->assertNotFound();
        $this->delete(route('admin.automation.playlists.destroy', $p))->assertRedirect();
        $this->assertSame(0, Playlist::generated()->count());
    }

    public function test_schedule_grid_and_clock_are_saved(): void
    {
        $this->actingAsAdmin();
        $cat = RotationCategory::create(['name' => 'Rok', 'color' => '#00ff00', 'is_enabled' => true]);
        $this->post(route('admin.rotation-clocks.store'), ['name' => 'Jutro', 'slots' => [$cat->id, $cat->id]])->assertRedirect();
        $clock = RotationClock::firstOrFail();
        $this->assertSame([$cat->id, $cat->id], $clock->slots);
        $this->put(route('admin.automation.schedule.save'), ['grid' => [1 => [7 => $clock->id, 8 => $clock->id], 2 => [9 => '']]])->assertRedirect();
        $this->assertSame(2, RotationSchedule::count());
    }

    public function test_schedule_api_requires_token_and_uses_fallback(): void
    {
        $this->getJson('/api/v1/automation/schedule')->assertStatus(401);
        StreamSetting::current()->forceFill(['automation_token_hash' => hash('sha256', 'secret-token')])->save();
        $this->getJson('/api/v1/automation/schedule', ['Authorization' => 'Bearer wrong'])->assertStatus(401);

        $this->getJson('/api/v1/automation/schedule', ['Authorization' => 'Bearer secret-token'])->assertOk()->assertJson(['ok' => true, 'source' => 'none', 'items' => []]);

        $this->tracks(1, 2);
        $fb = Playlist::create(['name' => 'Rezerva', 'type' => 'rotation', 'is_fallback' => true]);
        foreach (Track::all() as $i => $t) {
            PlaylistTrack::create(['playlist_id' => $fb->id, 'track_id' => $t->id, 'position' => $i + 1]);
        }
        $this->getJson('/api/v1/automation/schedule', ['Authorization' => 'Bearer secret-token'])->assertOk()->assertJson(['source' => 'fallback', 'playlist' => 'Rezerva'])->assertJsonCount(2, 'items');

        $this->setupClock();
        app(PlaylistGenerator::class)->generate(now()->addHour()->startOfHour(), 1);
        $this->getJson('/api/v1/automation/schedule', ['Authorization' => 'Bearer secret-token'])->assertOk()->assertJson(['source' => 'schedule']);
    }

    public function test_listclients_xml_is_parsed(): void
    {
        $xml = '<?xml version="1.0"?><icestats><source mount="/live"><Listeners>2</Listeners>'
            .'<listener id="11"><IP>81.0.0.1</IP><UserAgent>VLC</UserAgent><Connected>120</Connected><ID>11</ID></listener>'
            .'<listener id="12"><IP>2a00::1</IP><Connected>5</Connected><ID>12</ID></listener></source></icestats>';
        $list = ListenerSampler::parseListClients($xml);
        $this->assertCount(2, $list);
        $this->assertSame(['ip' => '81.0.0.1', 'connected' => 120, 'id' => '11'], $list[0]);
        $this->expectException(\RuntimeException::class);
        ListenerSampler::parseListClients('not xml');
    }

    public function test_sampler_records_nothing_without_a_stream_and_geo_needs_configuration(): void
    {
        $sampler = app(ListenerSampler::class);
        $this->assertNull($sampler->sample());
        $this->assertNull($sampler->sampleGeo());
        $this->assertSame(0, ListenerSnapshot::count());
        $this->assertSame(0, ListenerGeo::count());
        $this->artisan('exyu:listeners')->assertSuccessful();
        $this->assertSame(0, ListenerSnapshot::count());
    }

    public function test_rollup_and_stats_use_only_real_samples(): void
    {
        $this->travelTo(Carbon::parse('2027-02-03 12:30'));
        foreach ([10, 20, 30] as $i => $n) {
            ListenerSnapshot::create(['sampled_at' => Carbon::parse('2027-02-03 10:0'.$i), 'listeners' => $n, 'source' => 'icecast']);
        }
        ListenerSnapshot::create(['sampled_at' => Carbon::parse('2027-02-03 11:15'), 'listeners' => 50, 'source' => 'icecast']);
        $this->assertSame(2, app(ListenerSampler::class)->rollup(3));
        $h = ListenerHourly::where('hour', Carbon::parse('2027-02-03 10:00'))->firstOrFail();
        $this->assertSame(3, $h->samples);
        $this->assertEquals(20, $h->avg_listeners);
        $this->assertSame(30, $h->peak_listeners);
        $this->assertEquals(60, $h->listener_minutes);

        $day = (new ListenerStats(1))->summary();
        $this->assertSame(4, $day['samples']);
        $this->assertSame(50, (int) $day['peak']);
        $this->assertEquals(27.5, $day['avg']);
        $week = (new ListenerStats(7))->summary();
        $this->assertEquals(27.5, $week['avg']); // weighted by samples: (20×3 + 50×1) / 4
        $this->assertArrayHasKey(3, (new ListenerStats(7))->heatmap()); // Wednesday

        TrackHistory::create(['artist_name' => 'Idoli', 'track_title' => 'Rusija', 'raw_title' => 'Idoli - Rusija', 'played_at' => now()->subHour(), 'source' => 'stream', 'listeners' => 40]);
        TrackHistory::create(['artist_name' => 'Idoli', 'track_title' => 'Rusija', 'raw_title' => 'Idoli - Rusija', 'played_at' => now()->subMinutes(10), 'source' => 'stream']);
        $top = (new ListenerStats(1))->topTracks();
        $this->assertSame(2, (int) $top[0]->plays);
        $this->assertEquals(40, $top[0]->avg_listeners); // unknown listener count is ignored, not treated as 0
    }

    public function test_icecast_password_is_encrypted_and_never_shown(): void
    {
        $this->actingAsAdmin();
        $this->put(route('admin.analytics.icecast'), ['icecast_admin_url' => 'https://stream.example.com:8000', 'icecast_admin_user' => 'admin',
            'icecast_admin_password' => 'tajna-lozinka', 'icecast_mount' => '/live'])->assertRedirect();
        $s = StreamSetting::current()->fresh();
        $this->assertNotSame('tajna-lozinka', $s->icecast_admin_password);
        $this->assertSame('tajna-lozinka', Crypt::decryptString($s->icecast_admin_password));
        $this->assertTrue($s->hasIcecastAdmin());
        $this->get(route('admin.analytics.listeners'))->assertOk()->assertDontSee('tajna-lozinka');
        $this->assertArrayNotHasKey('icecast_admin_password', $s->toArray());
    }

    public function test_modules_and_permissions_gate_access(): void
    {
        $this->actingAsAdmin('editor');
        $this->get(route('admin.automation'))->assertForbidden();
        $this->get(route('admin.analytics.listeners'))->assertForbidden();

        $this->actingAsAdmin();
        $this->setting('modules.automation', false, 'modules');
        $this->setting('modules.listener_analytics', false, 'modules');
        $this->get(route('admin.automation'))->assertForbidden();
        $this->get(route('admin.analytics.listeners'))->assertForbidden();
        StreamSetting::current()->forceFill(['automation_token_hash' => hash('sha256', 't')])->save();
        $this->getJson('/api/v1/automation/schedule', ['Authorization' => 'Bearer t'])->assertNotFound();
    }
}
