<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Track;
use App\Models\TrackHistory;
use App\Models\Vote;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** 2.3.0: internal track ID, audio file status, sync status, decade filter and duplicate merging. */
class LibraryTest extends TestCase
{
    private function track(string $title, array $attrs = [], ?Artist $artist = null): Track
    {
        $artist ??= Artist::firstOrCreate(['name' => 'Bijelo dugme'], ['slug' => 'bijelo-dugme']);

        return Track::create($attrs + ['artist_id' => $artist->id, 'title' => $title, 'slug' => 'p-'.uniqid()]);
    }

    public function test_tracks_get_a_stable_internal_id_and_audio_and_sync_statuses(): void
    {
        $t = $this->track('Lipe cvatu');
        $this->assertSame(Track::codeFor($t->id), $t->fresh()->code);
        $this->assertMatchesRegularExpression('/^EXYU-TRACK-\d{6}$/', $t->fresh()->code);
        $this->assertSame('none', $t->fresh()->audio_status);
        $this->assertSame('not_synced', $t->fresh()->sync_status);

        $t->update(['audio_path' => 'ExYu/Lipe cvatu.mp3']);
        $this->assertSame('linked', $t->fresh()->audio_status); // only a provider sync can mark it "available"

        $t->forceFill(['sync_status' => 'synced', 'synced_at' => now()])->save();
        $t->update(['title' => 'Lipe cvatu (remaster)']);
        $this->assertSame('changed', $t->fresh()->sync_status);
    }

    public function test_list_filters_by_decade_audio_and_sync_and_searches_by_code(): void
    {
        $this->actingAsAdmin();
        $a = $this->track('Pesma osamdesetih', ['release_year' => 1984]);
        $b = $this->track('Pesma devedesetih', ['release_year' => 1993]);
        $this->get(route('admin.tracks.index', ['decade' => 1980]))->assertOk()->assertSee('Pesma osamdesetih')->assertDontSee('Pesma devedesetih')->assertSee($a->fresh()->code);
        $this->get(route('admin.tracks.index', ['q' => $b->fresh()->code]))->assertOk()->assertSee('Pesma devedesetih')->assertDontSee('Pesma osamdesetih');
        $this->get(route('admin.tracks.index', ['audio' => 'available']))->assertOk()->assertDontSee('Pesma devedesetih');
        $this->get(route('admin.tracks.index', ['sync' => 'not_synced']))->assertOk()->assertSee('Pesma devedesetih')->assertSee('Nije sinhronizovano');
    }

    public function test_duplicates_are_listed_and_merged_with_all_references(): void
    {
        $this->actingAsAdmin();
        $keep = $this->track('Đurđevdan', ['release_year' => 1988]);
        $dup = $this->track('Djurdjevdan (Live)', ['external_id' => 'az-55', 'duration_seconds' => 250]);
        $this->track('Druga pesma');
        TrackHistory::create(['track_id' => $dup->id, 'raw_title' => 'Bijelo dugme - Djurdjevdan', 'artist_name' => 'Bijelo dugme', 'track_title' => 'Djurdjevdan', 'played_at' => now()]);
        // The same voter voted for both: the duplicate's vote is redundant and is dropped, the other one is moved.
        Vote::create(['track_id' => $keep->id, 'voter_hash' => 'v1', 'ip_hash' => 'i', 'period_week' => '2027-01', 'period_month' => '2027-01', 'created_at' => now()]);
        Vote::create(['track_id' => $dup->id, 'voter_hash' => 'v1', 'ip_hash' => 'i', 'period_week' => '2027-01', 'period_month' => '2027-01', 'created_at' => now()]);
        Vote::create(['track_id' => $dup->id, 'voter_hash' => 'v2', 'ip_hash' => 'i', 'period_week' => '2027-01', 'period_month' => '2027-01', 'created_at' => now()]);

        $this->get(route('admin.tracks.duplicates'))->assertOk()->assertSee('Đurđevdan')->assertSee('Djurdjevdan (Live)')->assertDontSee('Druga pesma');

        // Confirmation is required.
        $this->post(route('admin.tracks.merge'), ['keep' => $keep->id, 'duplicate' => $dup->id])->assertSessionHasErrors('confirm');
        $this->post(route('admin.tracks.merge'), ['keep' => $keep->id, 'duplicate' => $dup->id, 'confirm' => 1])->assertSessionHas('success');

        $this->assertNull(Track::find($dup->id));
        $keep->refresh();
        $this->assertSame(1, TrackHistory::where('track_id', $keep->id)->count());
        $this->assertSame(2, Vote::where('track_id', $keep->id)->count());
        $this->assertSame('az-55', $keep->external_id);
        $this->assertSame(250, $keep->duration_seconds);
        $this->assertSame(1988, $keep->release_year);
        $this->assertStringContainsString('Djurdjevdan (Live)', (string) $keep->aliases);
        $this->assertTrue(DB::table('audit_logs')->where('event', 'track_merged')->exists());
        $this->get(route('admin.tracks.duplicates'))->assertSee('Nema duplikata');
    }
}
