<?php

namespace App\Services\Providers;

use App\Models\StreamSetting;
use App\Models\Track;
use App\Services\Requests\Drivers\AzuraCastDriver;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * AzuraCast REST API (X-API-Key):
 *   GET /api/station/{id}            – station, frontend/backend (AutoDJ), mounts, listen URL
 *   GET /api/nowplaying/{id}         – live status, current song, listeners (shown only as reported)
 *   GET /api/station/{id}/files      – media library (unique_id, path, artist, title, length)
 *   GET /api/station/{id}/playlists  – playlists
 * Sync only matches and marks tracks; it never deletes tracks or creates songs that are not in the library.
 */
class AzuraCastProvider
{
    public function __construct(private StreamSetting $s) {}

    private function base(): string
    {
        return rtrim((string) $this->s->request_api_url, '/');
    }

    private function station(): string
    {
        return rawurlencode((string) $this->s->request_station);
    }

    private function http()
    {
        try {
            $key = $this->s->request_api_key ? Crypt::decryptString($this->s->request_api_key) : '';
        } catch (\Throwable) {
            $key = '';
        }

        return Http::timeout(20)->acceptJson()->withHeaders(['X-API-Key' => $key]);
    }

    public function health(): array
    {
        return (new AzuraCastDriver($this->s))->health();
    }

    private function get(string $path): array
    {
        $r = $this->http()->get($this->base().$path);
        if (! $r->successful()) {
            throw new \RuntimeException(__('AzuraCast je odgovorio HTTP :status.', ['status' => $r->status()]));
        }

        return (array) $r->json();
    }

    /** Station and AutoDJ information, saved on the stream settings. */
    public function refreshInfo(): array
    {
        $this->assertConnected();
        $st = $this->get('/api/station/'.$this->station());
        $info = [
            'name' => data_get($st, 'name'),
            'backend' => data_get($st, 'backend'),          // liquidsoap = AutoDJ, none = no AutoDJ
            'frontend' => data_get($st, 'frontend'),        // icecast / shoutcast2 / remote
            'listen_url' => data_get($st, 'listen_url'),
            'is_public' => data_get($st, 'is_public'),
            'mounts' => collect((array) data_get($st, 'mounts', []))->map(fn ($m) => ['name' => data_get($m, 'name'), 'url' => data_get($m, 'url'), 'bitrate' => data_get($m, 'bitrate'), 'format' => data_get($m, 'format')])->all(),
            'checked_at' => now()->toIso8601String(),
        ];
        try {
            $np = $this->get('/api/nowplaying/'.$this->station());
            $info['is_online'] = data_get($np, 'is_online');
            $info['now_playing'] = data_get($np, 'now_playing.song.text');
            $info['playing_next'] = data_get($np, 'playing_next.song.text');
            $info['playlist'] = data_get($np, 'now_playing.playlist');
            $info['live'] = (bool) data_get($np, 'live.is_live');
            $info['streamer'] = data_get($np, 'live.streamer_name');
        } catch (\Throwable) {
            // Now-playing is optional; station info is still useful.
        }
        $this->s->forceFill(['provider_info' => array_merge((array) $this->s->provider_info, $info)])->save();

        return $info;
    }

    public function syncPlaylists(): array
    {
        $this->assertConnected();
        $rows = collect($this->get('/api/station/'.$this->station().'/playlists'))->map(fn ($p) => [
            'id' => data_get($p, 'id'), 'name' => data_get($p, 'name'), 'type' => data_get($p, 'type'), 'source' => data_get($p, 'source'),
            'is_enabled' => (bool) data_get($p, 'is_enabled'), 'songs' => data_get($p, 'num_songs'), 'weight' => data_get($p, 'weight'),
        ])->values()->all();
        $this->s->forceFill(['provider_info' => array_merge((array) $this->s->provider_info, ['playlists' => $rows, 'playlists_synced_at' => now()->toIso8601String()])])->save();

        return $rows;
    }

    /** Matches the AzuraCast media library to the tracks: by playout ID, then file path, then normalised artist + title. */
    public function syncMedia(): array
    {
        $this->assertConnected();
        $files = $this->get('/api/station/'.$this->station().'/files');
        $byExternal = Track::whereNotNull('external_id')->pluck('id', 'external_id');
        $byPath = Track::whereNotNull('audio_path')->pluck('id', 'audio_path');
        $byKey = Track::whereNotNull('match_key')->pluck('id', 'match_key');
        $seen = [];
        $report = ['files' => count($files), 'matched' => 0, 'missing' => 0, 'unmatched' => 0, 'unmatched_sample' => []];
        foreach ($files as $f) {
            $uid = (string) (data_get($f, 'unique_id') ?: data_get($f, 'song_id'));
            $path = (string) data_get($f, 'path');
            $artist = (string) data_get($f, 'artist');
            $title = (string) data_get($f, 'title');
            $id = ($uid !== '' ? ($byExternal[$uid] ?? null) : null) ?? ($path !== '' ? ($byPath[$path] ?? null) : null)
                ?? ($title !== '' ? ($byKey[Track::makeMatchKey($artist, $title)] ?? null) : null);
            if (! $id) {
                $report['unmatched']++;
                if (count($report['unmatched_sample']) < 30) {
                    $report['unmatched_sample'][] = trim($artist.' – '.$title, ' –') ?: $path;
                }

                continue;
            }
            if (isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            $t = Track::find($id);
            $t->forceFill(array_filter([
                'external_id' => $t->external_id ?: ($uid ?: null),
                'audio_path' => $path ?: $t->audio_path,
                'duration_seconds' => $t->duration_seconds ?: ((int) round((float) data_get($f, 'length')) ?: null),
            ], fn ($v) => $v !== null) + ['audio_status' => 'available', 'sync_status' => 'synced', 'synced_at' => now(), 'sync_error' => null])->saveQuietly(); // no "changed" marking for sync's own edits
            $report['matched']++;
        }
        // Tracks that point to AzuraCast but were not found there.
        Track::where(fn ($q) => $q->whereNotNull('external_id')->orWhereNotNull('audio_path'))->whereNotIn('id', array_keys($seen) ?: [0])
            ->chunkById(500, function ($tracks) use (&$report) {
                foreach ($tracks as $t) {
                    $t->forceFill(['audio_status' => 'missing', 'sync_status' => 'error', 'sync_error' => sr_text('Nije pronađeno u AzuraCast medijima.'), 'synced_at' => now()])->saveQuietly();
                    $report['missing']++;
                }
            });
        $report['at'] = now()->toIso8601String();
        $this->s->forceFill(['provider_synced_at' => now(), 'provider_sync_report' => $report])->save();

        return $report;
    }

    private function assertConnected(): void
    {
        $h = $this->health();
        if ($h['state'] !== 'connected') {
            throw new \RuntimeException($h['message']);
        }
    }
}
