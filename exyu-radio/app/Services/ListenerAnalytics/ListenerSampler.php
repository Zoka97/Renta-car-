<?php

namespace App\Services\ListenerAnalytics;

use App\Models\ListenerGeo;
use App\Models\ListenerHourly;
use App\Models\ListenerSnapshot;
use App\Models\StreamSetting;
use App\Services\StreamService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use MaxMind\Db\Reader;

/**
 * Records real listener counts from the streaming server (one sample per minute).
 * When the server cannot be read, nothing is written – gaps stay visible as gaps.
 * Optional: per-country/city aggregates from the Icecast admin listener list + a local MaxMind GeoLite2/GeoIP2 City database.
 * IP addresses are only used in memory for the lookup and are never stored.
 */
class ListenerSampler
{
    public const GEO_INTERVAL = 300; // seconds between geo samples

    public function __construct(private StreamService $stream) {}

    public static function geoDbPath(): string
    {
        $p = (string) setting('analytics.geoip_path', '');

        return $p !== '' ? $p : storage_path('app/geoip/GeoLite2-City.mmdb');
    }

    public static function geoDbAvailable(): bool
    {
        return is_file(self::geoDbPath()) && is_readable(self::geoDbPath());
    }

    /** One listener sample. Returns the snapshot or null (not configured / not readable / server reports no count). */
    public function sample(?Carbon $at = null): ?ListenerSnapshot
    {
        $s = StreamSetting::current();
        if (! $s->isConfigured() || (! $s->metadata_url && ! $this->stream->guessMetadataUrl($s))) {
            return null;
        }
        try {
            $meta = $this->stream->fetchMetadata($s);
        } catch (\Throwable) {
            return null;
        }
        if (! isset($meta['listeners']) || $meta['listeners'] === null) {
            return null;
        }

        return ListenerSnapshot::create(['sampled_at' => ($at ?? now())->copy()->startOfMinute(), 'listeners' => max(0, (int) $meta['listeners']), 'source' => $s->stream_type]);
    }

    /** Parse the Icecast admin listclients XML into [['ip' => …, 'connected' => seconds, 'id' => …], …]. */
    public static function parseListClients(string $xml): array
    {
        $prev = libxml_use_internal_errors(true);
        $doc = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NONET);
        libxml_use_internal_errors($prev);
        if (! $doc) {
            throw new \RuntimeException('Icecast admin API nije vratio ispravan XML.');
        }
        $out = [];
        foreach ($doc->xpath('//listener') ?: [] as $l) {
            $out[] = ['ip' => (string) ($l->IP ?? ''), 'connected' => (int) ($l->Connected ?? 0), 'id' => (string) ($l['id'] ?? $l->ID ?? '')];
        }

        return $out;
    }

    public function fetchListClients(StreamSetting $s): array
    {
        $mount = '/'.ltrim((string) $s->icecast_mount, '/');
        $res = Http::timeout(8)->withBasicAuth((string) $s->icecast_admin_user, (string) $s->icecastAdminPassword())
            ->get(rtrim((string) $s->icecast_admin_url, '/').'/admin/listclients', ['mount' => $mount]);
        if (! $res->successful()) {
            throw new \RuntimeException('Icecast admin API: HTTP '.$res->status());
        }

        return self::parseListClients($res->body());
    }

    /** Country/city aggregation for one geo sample. Returns number of listeners processed, or null when not configured. */
    public function sampleGeo(?Carbon $at = null): ?int
    {
        $s = StreamSetting::current();
        if (! $s->isConfigured() || ! $s->hasIcecastAdmin() || ! self::geoDbAvailable()) {
            return null;
        }
        $at ??= now();
        try {
            $listeners = $this->fetchListClients($s);
            Cache::put('exyu.geo_status', ['ok' => true, 'at' => now()->toIso8601String()], now()->addDay());
        } catch (\Throwable $e) {
            Cache::put('exyu.geo_status', ['ok' => false, 'at' => now()->toIso8601String(), 'error' => mb_substr($e->getMessage(), 0, 200)], now()->addDay());

            return null;
        }
        $reader = new Reader(self::geoDbPath());
        $day = $at->toDateString();
        $seenKey = 'exyu.geo_seen.'.$day;
        $seen = Cache::get($seenKey, []);
        $agg = [];
        try {
            foreach ($listeners as $l) {
                $rec = filter_var($l['ip'], FILTER_VALIDATE_IP) ? $reader->get($l['ip']) : null;
                $cc = $rec['country']['iso_code'] ?? null;
                $city = $rec['city']['names']['en'] ?? null;
                $k = ($cc ?? '').'|'.($city ?? '');
                $agg[$k] ??= ['cc' => $cc, 'city' => $city ? mb_substr($city, 0, 120) : null, 'n' => 0, 'new' => 0];
                $agg[$k]['n']++;
                $sid = hash('sha256', $l['id'].'|'.$l['ip'].'|'.$day.'|'.config('app.key'));
                if (! isset($seen[$sid])) {
                    $seen[$sid] = 1;
                    $agg[$k]['new']++;
                }
            }
        } finally {
            $reader->close();
        }
        Cache::put($seenKey, $seen, now()->addDays(2));
        foreach ($agg as $a) {
            $row = ListenerGeo::firstOrCreate(['day' => $day, 'country_code' => $a['cc'], 'city' => $a['city']]);
            $row->increment('samples', 1, [
                'listener_samples' => DB::raw('listener_samples + '.(int) $a['n']),
                'connected_seconds' => DB::raw('connected_seconds + '.((int) $a['n'] * self::GEO_INTERVAL)),
                'sessions' => DB::raw('sessions + '.(int) $a['new']),
            ]);
        }

        return count($listeners);
    }

    /** Hourly rollups for the last N complete hours (idempotent). */
    public function rollup(int $hours = 3): int
    {
        $n = 0;
        $end = now()->startOfHour();
        for ($h = $end->copy()->subHours($hours); $h->lt($end); $h->addHour()) {
            $rows = ListenerSnapshot::where('sampled_at', '>=', $h)->where('sampled_at', '<', $h->copy()->addHour())->pluck('listeners');
            if ($rows->isEmpty()) {
                continue;
            }
            ListenerHourly::updateOrCreate(['hour' => $h->copy()], [
                'samples' => $rows->count(), 'avg_listeners' => round($rows->avg(), 2), 'peak_listeners' => $rows->max(),
                'listener_minutes' => $rows->sum(), // one sample per minute → each listener counted = one listener-minute
            ]);
            $n++;
        }

        return $n;
    }

    public function purge(): void
    {
        $days = max(7, (int) setting('analytics.snapshot_days', 90));
        ListenerSnapshot::where('sampled_at', '<', now()->subDays($days))->delete();
        ListenerHourly::where('hour', '<', now()->subYears(3))->delete();
        ListenerGeo::where('day', '<', now()->subYears(3)->toDateString())->delete();
    }
}
