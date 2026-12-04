<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Jingle;
use App\Models\Playlist;
use App\Models\PlaylistTrack;
use App\Models\RequestQueueItem;
use App\Models\StreamSetting;
use App\Models\Track;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** 2.3.0: Provider Manager – one active provider, AzuraCast sync, SHOUTcast + Liquidsoap. */
class ProviderManagerTest extends TestCase
{
    private function track(string $artist, string $title, array $attrs = []): Track
    {
        $a = Artist::firstOrCreate(['name' => $artist], ['slug' => uniqid('a')]);

        return Track::create($attrs + ['artist_id' => $a->id, 'title' => $title, 'slug' => uniqid('t'), 'broadcast_rights' => 'cleared']);
    }

    private function azuracast(): void
    {
        StreamSetting::current()->forceFill(['provider' => 'azuracast', 'request_driver' => 'azuracast', 'request_api_url' => 'https://radio.example.test', 'request_station' => 'exyu',
            'request_api_key' => Crypt::encryptString('az-key')])->save();
    }

    public function test_exactly_one_provider_is_active_and_sets_the_request_driver(): void
    {
        $this->actingAsAdmin();
        $page = $this->get(route('admin.stream.edit'))->assertOk()->assertSee('Provider Manager')->assertSee('data-provider="none"', false);
        $page->assertSee('Failover')->assertSee('Uskoro')->assertSee('Icecast admin API');

        Http::fake();
        $this->put(route('admin.stream.provider'), ['provider' => 'shoutcast'])->assertRedirect();
        $s = StreamSetting::current()->fresh();
        $this->assertSame('shoutcast', $s->provider);
        $this->assertSame('automation_pull', $s->request_driver);
        $this->get(route('admin.stream.edit'))->assertSee('request.dynamic')->assertSee(route('api.automation.liquidsoap'));

        $this->put(route('admin.stream.provider'), ['provider' => 'azuracast'])->assertRedirect();
        $this->assertSame('azuracast', StreamSetting::current()->fresh()->request_driver);
        $this->put(route('admin.stream.provider'), ['provider' => 'failover'])->assertSessionHasErrors('provider');
        $this->assertTrue(\App\Models\AuditLog::where('event', 'provider_changed')->exists());

        // AzuraCast credentials are required for the AzuraCast provider.
        $this->put(route('admin.stream.requests'), [])->assertSessionHasErrors(['request_api_url', 'request_station']);
    }

    public function test_azuracast_sync_matches_media_marks_missing_and_reads_autodj_and_playlists(): void
    {
        $this->actingAsAdmin();
        $this->azuracast();
        $byId = $this->track('Bijelo dugme', 'Lipe cvatu', ['external_id' => 'u-1']);
        $byName = $this->track('Parni valjak', 'Jesen u meni');
        $missing = $this->track('Riblja čorba', 'Lutka sa naslovne strane', ['audio_path' => 'stari/lutka.mp3']);
        $untouched = $this->track('Azra', 'Balkan');
        Http::fake([
            'radio.example.test/api/station/exyu' => Http::response(['name' => 'ExYu Radio', 'backend' => 'liquidsoap', 'frontend' => 'icecast', 'mounts' => [['name' => '/radio.mp3', 'url' => 'https://radio.example.test/radio.mp3', 'bitrate' => 192, 'format' => 'mp3']]]),
            'radio.example.test/api/nowplaying/exyu' => Http::response(['is_online' => true, 'now_playing' => ['song' => ['text' => 'Bijelo dugme - Lipe cvatu'], 'playlist' => 'Rotacija'], 'live' => ['is_live' => false]]),
            'radio.example.test/api/station/exyu/playlists' => Http::response([['id' => 1, 'name' => 'Rotacija', 'type' => 'default', 'is_enabled' => true, 'num_songs' => 2, 'weight' => 3]]),
            'radio.example.test/api/station/exyu/files' => Http::response([
                ['unique_id' => 'u-1', 'path' => 'ExYu/lipe.mp3', 'artist' => 'Bijelo Dugme', 'title' => 'Lipe cvatu', 'length' => 260.4],
                ['unique_id' => 'u-2', 'path' => 'ExYu/jesen.mp3', 'artist' => 'Parni Valjak', 'title' => 'Jesen u meni (Remaster)', 'length' => 231],
                ['unique_id' => 'u-3', 'path' => 'Strano/x.mp3', 'artist' => 'Nepoznat', 'title' => 'Pesma van biblioteke', 'length' => 200],
            ]),
        ]);
        $this->post(route('admin.stream.sync'))->assertSessionHas('warning');

        $byId->refresh();
        $byName->refresh();
        $this->assertSame(['available', 'synced', 'ExYu/lipe.mp3', 260], [$byId->audio_status, $byId->sync_status, $byId->audio_path, $byId->duration_seconds]);
        $this->assertSame(['available', 'synced', 'u-2'], [$byName->audio_status, $byName->sync_status, $byName->external_id]);
        $this->assertSame(['missing', 'error'], [$missing->fresh()->audio_status, $missing->fresh()->sync_status]);
        $this->assertSame('not_synced', $untouched->fresh()->sync_status);
        $this->assertSame(4, Track::count()); // nothing is created from server files

        $s = StreamSetting::current()->fresh();
        $this->assertSame(['files' => 3, 'matched' => 2, 'missing' => 1, 'unmatched' => 1], \Illuminate\Support\Arr::only($s->provider_sync_report, ['files', 'matched', 'missing', 'unmatched']));
        $this->assertSame('liquidsoap', $s->provider_info['backend']);
        $this->assertSame('Rotacija', $s->provider_info['playlists'][0]['name']);
        Http::assertSent(fn ($r) => $r->hasHeader('X-API-Key', 'az-key'));

        $this->get(route('admin.stream.edit'))->assertOk()->assertSee('ExYu Radio')->assertSee('Rotacija')->assertSee('Nepoznat – Pesma van biblioteke');
        // A later edit of a synced track marks it as changed.
        $byId->update(['title' => 'Lipe cvatu (live)']);
        $this->assertSame('changed', $byId->fresh()->sync_status);
    }

    public function test_sync_is_refused_without_azuracast(): void
    {
        $this->actingAsAdmin();
        Http::fake();
        $this->post(route('admin.stream.sync'))->assertSessionHas('error');
        Http::assertNothingSent();
    }

    public function test_liquidsoap_gets_requests_first_then_the_schedule_and_never_invented_items(): void
    {
        $token = 'exyu_test_token';
        StreamSetting::current()->forceFill(['provider' => 'shoutcast', 'request_driver' => 'automation_pull', 'automation_token_hash' => hash('sha256', $token), 'provider_info' => ['media_root' => '/var/music']])->save();
        $url = route('api.automation.liquidsoap');
        $this->get($url)->assertStatus(401);
        $this->get($url, ['Authorization' => 'Bearer '.$token])->assertNoContent();

        $req = $this->track('Bijelo dugme', 'Đurđevdan', ['audio_path' => 'ExYu/djurdjevdan.mp3']);
        $item = RequestQueueItem::enqueue($req->fresh());
        $item->update(['status' => 'ready']);
        $sched = $this->track('Parni valjak', 'Jesen u meni', ['audio_path' => '/abs/jesen.mp3']);
        $noFile = $this->track('Azra', 'Balkan');
        $p = Playlist::create(['name' => 'Raspored', 'type' => 'generated', 'generated_by' => 'generator', 'starts_at' => now()->startOfHour(), 'ends_at' => now()->addHours(2)]);
        $j = Jingle::create(['name' => 'ID stanice', 'type' => 'station_id', 'audio_path' => 'ids/id.mp3']);
        PlaylistTrack::create(['playlist_id' => $p->id, 'track_id' => $noFile->id, 'position' => 1, 'scheduled_at' => now()->addMinute()]);
        PlaylistTrack::create(['playlist_id' => $p->id, 'track_id' => null, 'jingle_id' => $j->id, 'position' => 2, 'scheduled_at' => now()->addMinutes(2)]);
        PlaylistTrack::create(['playlist_id' => $p->id, 'track_id' => $sched->id, 'position' => 3, 'scheduled_at' => now()->addMinutes(3)]);

        $h = ['Authorization' => 'Bearer '.$token];
        $first = $this->get($url, $h)->assertOk()->getContent();
        $this->assertStringStartsWith('annotate:title="Đurđevdan",artist="Bijelo dugme",exyu_code="'.$req->fresh()->code.'"', $first);
        $this->assertStringEndsWith(':/var/music/ExYu/djurdjevdan.mp3', $first);
        $this->assertSame('confirmed', $item->fresh()->status);

        $this->assertStringEndsWith(':/var/music/ids/id.mp3', $this->get($url, $h)->getContent()); // the track without a file is skipped
        $this->assertStringEndsWith(':/abs/jesen.mp3', $this->get($url, $h)->getContent());
        $this->get($url, $h)->assertNoContent();

        // Only for the SHOUTcast + playout provider.
        // Valid token while another provider is active: 409 with an explanation (2.5.3); a wrong token is still 401.
        StreamSetting::current()->forceFill(['provider' => 'azuracast'])->save();
        $this->get($url, $h)->assertStatus(409)->assertSee('Provider mismatch');
        $this->get($url, ['Authorization' => 'Bearer wrong-token'])->assertStatus(401);
    }
}
