<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Track;
use App\Models\TrackHistory;
use Tests\TestCase;

/** BUG-03 (audit 2.5.0): broken history titles are repaired and linked to the archive. */
class RepairStreamTitlesTest extends TestCase
{
    public function test_history_titles_are_repaired_and_linked(): void
    {
        $artist = Artist::create(['name' => 'Bajaga', 'slug' => 'bajaga-'.uniqid(), 'kind' => 'band']);
        $track = Track::create(['artist_id' => $artist->id, 'title' => 'Đurđevdan', 'slug' => 'djurdjevdan-'.uniqid()]);
        $entities = TrackHistory::create(['raw_title' => 'Bajaga - &#272;ur&#273;evdan', 'artist_name' => 'Bajaga', 'track_title' => '&#272;ur&#273;evdan', 'source' => 'stream', 'played_at' => now()]);
        $mojibake = TrackHistory::create(['raw_title' => mb_convert_encoding('Bajaga - Đurđevdan', 'UTF-8', 'ISO-8859-1'), 'source' => 'stream', 'played_at' => now()]);
        $ok = TrackHistory::create(['raw_title' => 'Azra - Balkan', 'source' => 'stream', 'played_at' => now()]);

        $this->artisan('exyu:repair-stream-titles --dry-run')->expectsOutputToContain('Ispravljeno naslova: 2')->assertSuccessful();
        $this->assertNull($entities->fresh()->track_id);

        $this->artisan('exyu:repair-stream-titles')->expectsOutputToContain('povezano sa arhivom: 2')->assertSuccessful();
        foreach ([$entities, $mojibake] as $h) {
            $this->assertSame('Bajaga - Đurđevdan', $h->fresh()->raw_title);
            $this->assertSame($track->id, $h->fresh()->track_id);
        }
        $this->assertSame('Azra - Balkan', $ok->fresh()->raw_title);
        $this->artisan('exyu:repair-stream-titles')->expectsOutputToContain('Ispravljeno naslova: 0')->assertSuccessful();
    }

    public function test_automation_push_cleans_titles(): void
    {
        app(\App\Services\StreamService::class)->automationPush(['raw' => 'Bajaga - &#272;ur&#273;evdan']);
        $this->assertSame('Bajaga - Đurđevdan', TrackHistory::latest('id')->first()->raw_title);
    }
}
