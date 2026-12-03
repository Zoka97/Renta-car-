<?php

namespace App\Services\Seo;

use App\Models\SearchConsoleStat;
use App\Support\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * Google Search Console (Search Analytics API) over OAuth 2.0. The site owner creates an OAuth client in
 * Google Cloud and enters the client ID/secret; the refresh token is stored encrypted. Read-only scope.
 * Data arrives in Search Console with a delay of ~2–3 days, so syncing stops 3 days before today.
 */
class SearchConsole
{
    public const SCOPE = 'https://www.googleapis.com/auth/webmasters.readonly';

    /** One Google connection for Search Console and (since 2.4) GA4 reports – both read-only. */
    public const SCOPES = [self::SCOPE, 'https://www.googleapis.com/auth/analytics.readonly'];

    public const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';

    public const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    public const API = 'https://www.googleapis.com/webmasters/v3';

    public function __construct(private Settings $settings) {}

    public function configured(): bool
    {
        return filled(setting('seo.gsc_client_id')) && filled(secret_setting('seo.gsc_client_secret'));
    }

    public function connected(): bool
    {
        return $this->configured() && filled(secret_setting('seo.gsc_refresh_token'));
    }

    public function property(): ?string
    {
        return setting('seo.gsc_property') ?: null;
    }

    public function status(): string
    {
        return match (true) {
            ! $this->configured() => 'not_configured',
            ! $this->connected() => 'not_connected',
            ! $this->property() => 'no_property',
            filled(setting('seo.gsc_error')) => 'error',
            default => 'connected',
        };
    }

    public function redirectUri(): string
    {
        return route('admin.seo.gsc.callback');
    }

    public function saveClient(string $id, ?string $secret): void
    {
        $this->settings->set('seo.gsc_client_id', trim($id), 'seo');
        if (filled($secret)) {
            $this->settings->set('seo.gsc_client_secret', Crypt::encryptString(trim($secret)), 'seo');
        }
    }

    public function authUrl(string $state): string
    {
        return self::AUTH_URL.'?'.http_build_query([
            'client_id' => setting('seo.gsc_client_id'), 'redirect_uri' => $this->redirectUri(), 'response_type' => 'code',
            'scope' => implode(' ', self::SCOPES), 'access_type' => 'offline', 'prompt' => 'consent', 'include_granted_scopes' => 'true', 'state' => $state,
        ]);
    }

    public function exchange(string $code): void
    {
        $res = Http::asForm()->timeout(20)->post(self::TOKEN_URL, [
            'code' => $code, 'client_id' => setting('seo.gsc_client_id'), 'client_secret' => secret_setting('seo.gsc_client_secret'),
            'redirect_uri' => $this->redirectUri(), 'grant_type' => 'authorization_code',
        ]);
        if (! $res->ok() || ! $res->json('refresh_token')) {
            throw new \RuntimeException('Google nije izdao token: '.($res->json('error_description') ?: $res->json('error') ?: 'HTTP '.$res->status()));
        }
        $this->settings->set('seo.gsc_refresh_token', Crypt::encryptString($res->json('refresh_token')), 'seo');
        $this->settings->set('seo.gsc_error', null, 'seo');
        $this->settings->set('seo.gsc_scopes', (string) $res->json('scope', self::SCOPE), 'seo');
        Cache::put('exyu.gsc_token', $res->json('access_token'), max(60, (int) $res->json('expires_in', 3600) - 120));
    }

    /** Granted read-only access to GA4 (connections made before 2.4 only have Search Console). */
    public function hasAnalyticsScope(): bool
    {
        return str_contains((string) setting('seo.gsc_scopes', ''), 'analytics.readonly');
    }

    public function accessToken(): string
    {
        return $this->token();
    }

    private function token(): string
    {
        return Cache::remember('exyu.gsc_token', 3000, function () {
            $res = Http::asForm()->timeout(20)->post(self::TOKEN_URL, [
                'client_id' => setting('seo.gsc_client_id'), 'client_secret' => secret_setting('seo.gsc_client_secret'),
                'refresh_token' => secret_setting('seo.gsc_refresh_token'), 'grant_type' => 'refresh_token',
            ]);
            if (! $res->ok() || ! $res->json('access_token')) {
                throw new \RuntimeException('Osvežavanje Google tokena nije uspelo: '.($res->json('error_description') ?: $res->json('error') ?: 'HTTP '.$res->status()).'. Povežite nalog ponovo.');
            }

            return $res->json('access_token');
        });
    }

    /** @return array<int,array{siteUrl:string,permissionLevel:string}> */
    public function sites(): array
    {
        $res = Http::withToken($this->token())->timeout(20)->get(self::API.'/sites');
        if (! $res->ok()) {
            throw new \RuntimeException('Lista svojstava nije dostupna: HTTP '.$res->status().' '.($res->json('error.message') ?? ''));
        }

        return array_values(array_filter((array) $res->json('siteEntry', []), fn ($s) => ($s['permissionLevel'] ?? '') !== 'siteUnverifiedUser'));
    }

    public function setProperty(string $site): void
    {
        $this->settings->set('seo.gsc_property', $site, 'seo');
        $this->settings->set('seo.gsc_last_date', null, 'seo');
    }

    private function query(string $start, string $end, array $dims, int $startRow = 0): array
    {
        $res = Http::withToken($this->token())->timeout(60)->post(self::API.'/sites/'.rawurlencode((string) $this->property()).'/searchAnalytics/query', [
            'startDate' => $start, 'endDate' => $end, 'dimensions' => $dims, 'rowLimit' => 5000, 'startRow' => $startRow, 'dataState' => 'final',
        ]);
        if (! $res->ok()) {
            throw new \RuntimeException('Search Console upit nije uspeo: HTTP '.$res->status().' '.($res->json('error.message') ?? ''));
        }

        return (array) $res->json('rows', []);
    }

    /** Imports finished days (up to $maxDays per run). Returns the number of imported days. */
    public function sync(int $maxDays = 10): int
    {
        if (! $this->connected() || ! $this->property() || is_staging()) {
            return 0;
        }
        $last = setting('seo.gsc_last_date');
        $from = $last ? Carbon::parse($last)->addDay() : now()->subDays(33)->startOfDay();
        $until = now()->subDays(3)->startOfDay();
        $days = 0;
        try {
            for ($d = $from->copy(); $d->lte($until) && $days < $maxDays; $d->addDay(), $days++) {
                $date = $d->toDateString();
                SearchConsoleStat::where('date', $date)->delete();
                $rows = [];
                // Totals per day (include anonymised queries that are omitted from the page × query breakdown)
                foreach ($this->query($date, $date, ['date']) as $r) {
                    $rows[] = $this->row($date, '', '', $r);
                }
                for ($start = 0; $start < 25000; $start += 5000) {
                    $chunk = $this->query($date, $date, ['page', 'query'], $start);
                    foreach ($chunk as $r) {
                        $rows[] = $this->row($date, (string) $r['keys'][0], (string) $r['keys'][1], $r);
                    }
                    if (count($chunk) < 5000) {
                        break;
                    }
                }
                foreach (array_chunk($rows, 500) as $c) {
                    SearchConsoleStat::insert($c);
                }
                $this->settings->set('seo.gsc_last_date', $date, 'seo');
            }
            $this->settings->set('seo.gsc_error', null, 'seo');
            $this->settings->set('seo.gsc_synced_at', now()->toDateTimeString(), 'seo');
        } catch (\Throwable $e) {
            $this->settings->set('seo.gsc_error', mb_substr($e->getMessage(), 0, 400), 'seo');
            throw $e;
        }
        SearchConsoleStat::where('date', '<', now()->subMonths(16)->toDateString())->delete();

        return $days;
    }

    private function row(string $date, string $page, string $query, array $r): array
    {
        return ['date' => $date, 'row_hash' => sha1($date."\n".$page."\n".$query), 'page' => mb_substr($page, 0, 700), 'query' => mb_substr($query, 0, 500),
            'clicks' => (int) ($r['clicks'] ?? 0), 'impressions' => (int) ($r['impressions'] ?? 0), 'ctr' => round((float) ($r['ctr'] ?? 0), 4), 'position' => round((float) ($r['position'] ?? 0), 2)];
    }

    public function disconnect(): void
    {
        if ($t = secret_setting('seo.gsc_refresh_token')) {
            try {
                Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/revoke', ['token' => $t]);
            } catch (\Throwable) {
                // the token is removed locally either way
            }
        }
        foreach (['seo.gsc_refresh_token', 'seo.gsc_property', 'seo.gsc_error', 'seo.gsc_last_date', 'seo.gsc_scopes'] as $k) {
            $this->settings->set($k, null, 'seo');
        }
        Cache::forget('exyu.gsc_token');
    }

    /** Aggregates for the admin and the weekly report: totals + top queries/pages, from stored rows only. */
    public function summary(Carbon $from, Carbon $to): array
    {
        $base = SearchConsoleStat::whereBetween('date', [$from->toDateString(), $to->toDateString()]);
        $tot = (clone $base)->where('page', '')->where('query', '')->selectRaw('SUM(clicks) c, SUM(impressions) i, SUM(position * impressions) pw')->first();
        $rows = (clone $base)->where('query', '!=', '');

        return [
            'days' => (clone $base)->where('page', '')->where('query', '')->count(),
            'clicks' => (int) ($tot->c ?? 0), 'impressions' => (int) ($tot->i ?? 0),
            'ctr' => ($tot->i ?? 0) ? round($tot->c / $tot->i * 100, 2) : null,
            'position' => ($tot->i ?? 0) ? round($tot->pw / $tot->i, 1) : null,
            'queries' => (clone $rows)->selectRaw('query, SUM(clicks) c, SUM(impressions) i, SUM(position * impressions) / SUM(impressions) p')->groupBy('query')->orderByDesc('c')->orderByDesc('i')->limit(20)->get()->toArray(),
            'pages' => (clone $rows)->selectRaw('page, SUM(clicks) c, SUM(impressions) i')->groupBy('page')->orderByDesc('c')->orderByDesc('i')->limit(20)->get()->toArray(),
            // many impressions, few clicks, position 5–20: the best opportunities for better titles/descriptions
            'opportunities' => (clone $rows)->selectRaw('query, page, SUM(clicks) c, SUM(impressions) i, SUM(position * impressions) / SUM(impressions) p')->groupBy('query', 'page')
                ->havingRaw('SUM(impressions) >= 50 AND SUM(clicks) * 100 < SUM(impressions) * 2 AND SUM(position * impressions) / SUM(impressions) BETWEEN 4 AND 20')->orderByDesc('i')->limit(15)->get()->toArray(),
        ];
    }
}
