<?php

namespace App\Services;

use App\Models\PlaylistTrack;
use App\Models\StreamSetting;
use App\Models\Track;
use App\Models\TrackHistory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Reads REAL metadata from Icecast / SHOUTcast / JSON (AzuraCast-compatible) endpoints.
 * Nothing is invented: if the stream is not configured or unreachable the API says so.
 */
class StreamService
{
    public function settings(): StreamSetting
    {
        return Cache::remember('exyu.stream_settings', 30, fn () => StreamSetting::current());
    }

    public function forgetSettings(): void
    {
        Cache::forget('exyu.stream_settings');
        Cache::forget('exyu.nowplaying');
    }

    /** Default metadata endpoint derived from the stream URL. */
    public function guessMetadataUrl(StreamSetting $s): ?string
    {
        if (! $s->stream_url) {
            return null;
        }
        $p = parse_url($s->stream_url);
        if (! isset($p['host'])) {
            return null;
        }
        $base = ($p['scheme'] ?? 'http').'://'.$p['host'].(isset($p['port']) ? ':'.$p['port'] : '');

        return match ($s->stream_type) {
            'icecast' => $base.'/status-json.xsl',
            'shoutcast_v2' => $base.'/stats?sid=1&json=1',
            'shoutcast_v1' => $base.'/7.html',
            default => null,
        };
    }

    /** Fetch + parse metadata. Returns normalised array or throws. */
    /**
     * Stream servers are often on the same machine or LAN (127.0.0.1, 10.x, 192.168.x), so private addresses are allowed.
     * Link-local (169.254.x.x – cloud metadata services), "this network" (0.x) and multicast addresses are refused.
     */
    public static function assertFetchableUrl(string $url): void
    {
        $parts = parse_url($url);
        if (! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || empty($parts['host'])) {
            throw new \RuntimeException('Dozvoljeni su samo http:// i https:// URL-ovi.');
        }
        $host = trim($parts['host'], '[]');
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : array_merge(gethostbynamel($host) ?: [], array_column(@dns_get_record($host, DNS_AAAA) ?: [], 'ipv6'));
        // Unresolvable host: nothing to protect here – the request itself fails with a clear error.
        foreach ($ips as $ip) {
            $bin = inet_pton($ip);
            $blocked = strlen($bin) === 4
                ? in_array(ord($bin[0]), [0], true) || (ord($bin[0]) === 169 && ord($bin[1]) === 254) || ord($bin[0]) >= 224
                : str_starts_with(bin2hex($bin), 'fe8') || str_starts_with(bin2hex($bin), 'fe9') || str_starts_with(bin2hex($bin), 'fea') || str_starts_with(bin2hex($bin), 'feb') || str_starts_with(bin2hex($bin), 'ff') || $ip === '::';
            if ($blocked) {
                throw new \RuntimeException('Adresa '.$ip.' nije dozvoljena (link-local, multicast ili nevažeća adresa).');
            }
        }
    }

    public function fetchMetadata(StreamSetting $s): array
    {
        $url = $s->metadata_url ?: $this->guessMetadataUrl($s);
        if (! $url) {
            throw new \RuntimeException('Metadata URL nije podešen.');
        }
        self::assertFetchableUrl($url);
        $res = Http::connectTimeout(2)->timeout(3)->withoutRedirecting()->withHeaders(['User-Agent' => 'ExYuRadio-Metadata/1.0'])->get($url);
        if ($res->redirect()) {
            throw new \RuntimeException('Metadata URL preusmerava na '.mb_substr((string) $res->header('Location'), 0, 150).' – unesite konačnu adresu.');
        }
        if (! $res->successful()) {
            throw new \RuntimeException('Metadata server je vratio HTTP '.$res->status());
        }

        return $this->cleanMetadata(match ($s->stream_type) {
            'icecast' => $this->parseIcecast($res->json() ?? [], $s->stream_url),
            'shoutcast_v2' => $this->parseShoutcastV2($res->json() ?? []),
            'shoutcast_v1' => $this->parseShoutcastV1($res->body()),
            default => $this->parseJson($res->json() ?? []),
        });
    }

    /** Applies cleanText() to every title field of a parsed metadata array. */
    public function cleanMetadata(array $meta): array
    {
        foreach (['raw', 'artist', 'title', 'next_raw', 'next_artist', 'next_title'] as $k) {
            if (isset($meta[$k]) && is_string($meta[$k])) {
                $meta[$k] = self::cleanText($meta[$k]);
            }
        }
        if (isset($meta['next']) && is_array($meta['next'])) {
            foreach (['artist', 'title'] as $k) {
                if (isset($meta['next'][$k]) && is_string($meta['next'][$k])) {
                    $meta['next'][$k] = self::cleanText($meta['next'][$k]);
                }
            }
        }

        return $meta;
    }

    /**
     * Normalises a title coming from a stream server:
     * - HTML entities (Icecast status-json with charset=UTF-8 returns "&#272;ur&#273;evdan") are decoded;
     * - double-encoded UTF-8 (Icecast without charset reads UTF-8 bytes as Latin-1: "Ä\u{90}urÄ\u{91}evdan") is repaired;
     * - control characters are removed and whitespace collapsed.
     */
    public static function cleanText(string $s): string
    {
        if (! mb_check_encoding($s, 'UTF-8')) {
            $s = mb_convert_encoding($s, 'UTF-8', 'Windows-1252');
        }
        for ($i = 0; $i < 2 && str_contains($s, '&'); $i++) {
            $s = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        // Mojibake: only characters up to U+00FF, at least one of them above U+007F, and the Latin-1 bytes form valid UTF-8.
        if (preg_match('/[\x{80}-\x{FF}]/u', $s) && ! preg_match('/[^\x{00}-\x{FF}]/u', $s)) {
            $bytes = mb_convert_encoding($s, 'ISO-8859-1', 'UTF-8');
            if ($bytes !== $s && mb_check_encoding($bytes, 'UTF-8') && preg_match('/[^\x{00}-\x{7F}]/u', $bytes)) {
                $s = $bytes;
            }
        }
        $s = preg_replace('/[\x{00}-\x{1F}\x{7F}-\x{9F}]/u', ' ', $s) ?? $s;

        return trim(preg_replace('/\s+/u', ' ', $s) ?? $s);
    }

    public function parseIcecast(array $json, ?string $streamUrl): array
    {
        $source = $json['icestats']['source'] ?? null;
        if (! $source) {
            return ['online' => false];
        }
        if (array_is_list($source)) {
            $mount = $streamUrl ? parse_url($streamUrl, PHP_URL_PATH) : null;
            $match = collect($source)->first(fn ($src) => $mount && str_ends_with((string) ($src['listenurl'] ?? ''), (string) $mount));
            $source = $match ?? $source[0];
        }
        $title = $source['title'] ?? null;
        if (! $title && isset($source['artist'])) {
            $title = $source['artist'].' - '.($source['title'] ?? '');
        }

        return [
            'online' => true,
            'raw' => $title ? trim((string) $title) : null,
            'listeners' => isset($source['listeners']) ? (int) $source['listeners'] : null,
            'bitrate' => (int) ($source['bitrate'] ?? $source['audio_bitrate'] ?? $source['ice-bitrate'] ?? 0) ?: null,
            'format' => $source['server_type'] ?? null,
        ];
    }

    public function parseShoutcastV2(array $json): array
    {
        return [
            'online' => (int) ($json['streamstatus'] ?? 0) === 1,
            'raw' => isset($json['songtitle']) ? trim((string) $json['songtitle']) : null,
            'listeners' => isset($json['currentlisteners']) ? (int) $json['currentlisteners'] : null,
            'bitrate' => isset($json['bitrate']) ? (int) $json['bitrate'] : null,
            'format' => $json['content'] ?? null,
            'next_raw' => $json['nexttitle'] ?? null,
        ];
    }

    public function parseShoutcastV1(string $html): array
    {
        $body = trim(strip_tags($html));
        $parts = explode(',', $body, 7);
        if (count($parts) < 7) {
            return ['online' => false];
        }

        return ['online' => (int) $parts[1] === 1, 'raw' => trim($parts[6]), 'listeners' => (int) $parts[0], 'bitrate' => (int) $parts[5] ?: null];
    }

    /** Generic JSON / AzuraCast "nowplaying" format. */
    public function parseJson(array $json): array
    {
        if (isset($json['now_playing'])) { // AzuraCast
            $song = $json['now_playing']['song'] ?? [];
            $next = $json['playing_next']['song'] ?? null;

            return [
                'online' => (bool) ($json['is_online'] ?? true),
                'artist' => $song['artist'] ?? null, 'title' => $song['title'] ?? null,
                'raw' => $song['text'] ?? trim(($song['artist'] ?? '').' - '.($song['title'] ?? ''), ' -'),
                'art' => $song['art'] ?? null,
                'listeners' => $json['listeners']['current'] ?? null,
                'next' => $next ? ['artist' => $next['artist'] ?? null, 'title' => $next['title'] ?? null] : null,
            ];
        }

        return [
            'online' => (bool) ($json['online'] ?? true),
            'artist' => $json['artist'] ?? null,
            'title' => $json['title'] ?? null,
            'raw' => $json['raw'] ?? (isset($json['artist']) ? $json['artist'].' - '.($json['title'] ?? '') : ($json['title'] ?? null)),
            'listeners' => $json['listeners'] ?? null,
            'bitrate' => $json['bitrate'] ?? null,
            'next' => $json['next'] ?? null,
        ];
    }

    /** Splits "Artist - Title" into parts. */
    public static function splitTitle(?string $raw): array
    {
        if (! $raw) {
            return [null, null];
        }
        foreach ([' - ', ' – ', ' — ', ' -', '- '] as $sep) {
            if (str_contains($raw, $sep)) {
                [$a, $t] = explode($sep, $raw, 2);

                return [trim($a) ?: null, trim($t) ?: null];
            }
        }

        return [null, trim($raw)];
    }

    /** Main entry: cached now-playing payload for the public API. */
    public function nowPlaying(): array
    {
        $ttl = (int) setting('stream.cache_seconds', 10);
        if (($cached = Cache::get('exyu.nowplaying')) !== null) {
            return $cached;
        }
        $np = $this->buildNowPlaying();
        // Stream server down or unreachable: every page waits for the metadata request, so remember the failure for longer (60 s)
        // instead of making a visitor wait for a timeout every 10 s.
        Cache::put('exyu.nowplaying', $np, ($np['live'] ?? false) || ! ($np['configured'] ?? false) ? $ttl : max($ttl, 60));

        return $np;
    }

    public function buildNowPlaying(): array
    {
        $s = StreamSetting::current();
        $base = [
            'configured' => $s->isConfigured(),
            'live' => false,
            'status' => $s->isConfigured() ? 'unknown' : 'not_configured',
            'stream' => $s->isConfigured() ? [
                'url' => $s->stream_url,
                'fallback' => $s->fallback_stream_url,
                'format' => $s->stream_format,
                'bitrate' => $s->bitrate,
                'type' => $s->stream_type,
            ] : null,
            'current' => null,
            'next' => null,
            'listeners' => null,
            'history' => $this->history(10),
            'updated_at' => now()->toIso8601String(),
        ];
        if (! $s->isConfigured()) {
            return $base;
        }

        $meta = null;
        $automationCurrent = Cache::get('exyu.automation_current');
        try {
            if ($s->metadata_url || $this->guessMetadataUrl($s)) {
                $meta = $this->fetchMetadata($s);
                $s->forceFill(['status' => $meta['online'] ? 'online' : 'offline', 'last_checked_at' => now(), 'last_error' => null])->save();
                if (! $meta['online']) {
                    $this->alertDown($s, 'Streaming server javlja da stream nije aktivan.');
                }
            }
        } catch (\Throwable $e) {
            $s->forceFill(['status' => 'offline', 'last_checked_at' => now(), 'last_error' => mb_substr($e->getMessage(), 0, 250)])->save();
            $this->alertDown($s, 'Metapodaci nisu dostupni: '.mb_substr($e->getMessage(), 0, 200));
        }

        $base['status'] = $s->status;
        $base['live'] = $s->status === 'online';

        $artist = $title = $raw = null;
        $art = null;
        if ($automationCurrent && $s->next_track_source === 'automation_api') {
            [$artist, $title, $raw] = [$automationCurrent['artist'] ?? null, $automationCurrent['title'] ?? null, $automationCurrent['raw'] ?? null];
        } elseif ($meta && ($meta['online'] ?? false)) {
            $raw = $meta['raw'] ?? null;
            $artist = $meta['artist'] ?? null;
            $title = $meta['title'] ?? null;
            if (! $artist && ! $title) {
                [$artist, $title] = self::splitTitle($raw);
            }
            $art = $meta['art'] ?? null;
            if (isset($meta['bitrate']) && $meta['bitrate']) {
                $base['stream']['bitrate'] = (int) $meta['bitrate'];
            }
            if (isset($meta['listeners']) && $meta['listeners'] !== null) {
                $listeners = (int) $meta['listeners'];
                $s->forceFill(['current_listeners' => $listeners, 'peak_listeners' => max((int) $s->peak_listeners, $listeners)])->save();
                if (setting('stream.show_listeners', false)) {
                    $base['listeners'] = $listeners;
                }
            }
        }

        if ($raw || $title) {
            $track = $this->matchTrack($artist, $title);
            $base['current'] = $this->trackPayload($artist, $title, $raw, $track, $art);
            $this->recordHistory($raw ?: trim($artist.' - '.$title), $artist, $title, $track, $automationCurrent ? 'automation' : 'stream', $s->current_listeners);
            $s->forceFill(['current_title' => mb_substr($raw ?: "$artist - $title", 0, 300)])->save();
            $base['next'] = $this->nextTrack($s, $track, $meta);
            $base['history'] = $this->history(10);
        }

        return $base;
    }

    /** Notification Center: stream problem (at most once per hour for the same stream). */
    private function alertDown(StreamSetting $s, string $why): void
    {
        \App\Services\NotificationCenter::send('stream_down', sr_text('Problem sa streaming serverom'), $why, route('admin.stream.edit'), 'stream:'.$s->stream_url, 60);
    }

    public function matchTrack(?string $artist, ?string $title): ?Track
    {
        if (! $title) {
            return null;
        }

        return Track::with(['artist', 'album.cover', 'cover'])->where('match_key', Track::makeMatchKey((string) $artist, $title))->first();
    }

    public function trackPayload(?string $artist, ?string $title, ?string $raw, ?Track $track, ?string $art = null): array
    {
        return [
            'artist' => $track?->artist?->name ?? $artist,
            'title' => $track?->title ?? $title,
            'raw' => $raw,
            'album' => $track?->album?->title,
            'year' => $track?->release_year ?? $track?->album?->release_year,
            'cover' => $track?->coverUrl() ?? $art,
            'url' => $track?->artist ? $track->artist->url() : null,
            'track_id' => $track?->id,
            'song_url' => $track?->artist && $track->slug && module_enabled('music_archive') ? $track->url() : null,
            'panel' => $track?->artist && $track->slug && module_enabled('music_archive') ? $track->panelUrl() : null,
        ];
    }

    private function nextTrack(StreamSetting $s, ?Track $current, ?array $meta): ?array
    {
        switch ($s->next_track_source) {
            case 'automation_api':
                $n = $s->automation_next;
                if ($n && ($n['title'] ?? null)) {
                    $t = $this->matchTrack($n['artist'] ?? null, $n['title']);

                    return $this->trackPayload($n['artist'] ?? null, $n['title'], null, $t);
                }

                return null;
            case 'playlist':
                if (! $s->active_playlist_id || ! $current) {
                    return null;
                }
                $item = PlaylistTrack::where('playlist_id', $s->active_playlist_id)->where('track_id', $current->id)->orderBy('position')->first();
                if (! $item) {
                    return null;
                }
                $next = PlaylistTrack::with('track.artist', 'track.album.cover', 'track.cover')->where('playlist_id', $s->active_playlist_id)->whereNotNull('track_id')
                    ->where('position', '>', $item->position)->orderBy('position')->first()
                    ?? PlaylistTrack::with('track.artist', 'track.album.cover', 'track.cover')->where('playlist_id', $s->active_playlist_id)->whereNotNull('track_id')->orderBy('position')->first();

                return $next?->track ? $this->trackPayload(null, null, null, $next->track) : null;
            case 'schedule':
                $next = PlaylistTrack::with('track.artist', 'track.album.cover', 'track.cover')
                    ->whereIn('playlist_id', \App\Models\Playlist::generated()->where('ends_at', '>', now())->select('id'))
                    ->whereNotNull('track_id')->where('scheduled_at', '>', now())->orderBy('scheduled_at')->first();

                return $next?->track ? $this->trackPayload(null, null, null, $next->track) : null;
            default:
                if (! empty($meta['next']['title'])) {
                    $t = $this->matchTrack($meta['next']['artist'] ?? null, $meta['next']['title']);

                    return $this->trackPayload($meta['next']['artist'] ?? null, $meta['next']['title'], null, $t);
                }

                return null;
        }
    }

    public function recordHistory(string $raw, ?string $artist, ?string $title, ?Track $track, string $source, ?int $listeners = null): void
    {
        $raw = mb_substr(trim($raw), 0, 300);
        if ($raw === '' || $raw === '-') {
            return;
        }
        $last = TrackHistory::latest('played_at')->latest('id')->first();
        if ($last && $last->raw_title === $raw && $last->played_at->gt(now()->subHours(2))) {
            return;
        }
        $lock = Cache::lock('exyu.history-write', 5);
        if (! $lock->get()) {
            return;
        }
        try {
            TrackHistory::create([
                'track_id' => $track?->id,
                'raw_title' => $raw,
                'artist_name' => $artist ? mb_substr($artist, 0, 150) : null,
                'track_title' => $title ? mb_substr($title, 0, 200) : null,
                'source' => $source,
                'listeners' => $listeners,
                'played_at' => now(),
            ]);
            if ($track) {
                $track->increment('play_count');
                $track->forceFill(['last_played_at' => now()])->saveQuietly();
            }
        } finally {
            $lock->release();
        }
    }

    public function history(int $limit = 10, int $skip = 0): array
    {
        return TrackHistory::with(['track.artist', 'track.album.cover', 'track.cover'])
            ->latest('played_at')->latest('id')->skip($skip)->take($limit)->get()
            ->map(fn ($h) => [
                'artist' => $h->track?->artist?->name ?? $h->artist_name,
                'title' => $h->track?->title ?? $h->track_title ?? $h->raw_title,
                'cover' => $h->track?->coverUrl(),
                'song_url' => $h->track?->artist && $h->track->slug && module_enabled('music_archive') ? $h->track->url() : null,
                'panel' => $h->track?->artist && $h->track->slug && module_enabled('music_archive') ? $h->track->panelUrl() : null,
                'played_at' => $h->played_at->toIso8601String(),
                'time' => $h->played_at->timezone(config('app.timezone'))->format('H:i'),
            ])->all();
    }

    /** Handles a push from radio automation software (RadioDJ, mAirList, PlayIt, SAM…). */
    public function automationPush(array $data): void
    {
        $data = $this->cleanMetadata($data);
        $artist = $data['artist'] ?? null;
        $title = $data['title'] ?? null;
        if (! $artist && ! $title && ! empty($data['raw'])) {
            [$artist, $title] = self::splitTitle($data['raw']);
        }
        $raw = $data['raw'] ?? trim(($artist ? $artist.' - ' : '').$title);
        Cache::put('exyu.automation_current', ['artist' => $artist, 'title' => $title, 'raw' => $raw], now()->addMinutes(30));
        $s = StreamSetting::current();
        $s->forceFill(['automation_next' => ! empty($data['next_title']) ? ['artist' => $data['next_artist'] ?? null, 'title' => $data['next_title']] : null, 'current_title' => mb_substr($raw, 0, 300)])->save();
        $this->recordHistory($raw, $artist, $title, $this->matchTrack($artist, $title), 'automation', $s->current_listeners);
        Cache::forget('exyu.nowplaying');
    }
}
