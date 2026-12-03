<?php

namespace App\Services\Analytics;

use App\Services\Seo\SearchConsole;
use App\Support\Settings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * GA4 reports in the admin (optional). Uses the owner's Google connection (the same OAuth client as Search Console,
 * read-only "analytics.readonly" scope) and the Google Analytics Data API runReport. Numbers come only from GA4;
 * nothing is estimated. Reports are cached for 3 hours.
 */
class Ga4Reports
{
    public const DATA_API = 'https://analyticsdata.googleapis.com/v1beta';

    public const ADMIN_API = 'https://analyticsadmin.googleapis.com/v1beta';

    public function __construct(private SearchConsole $google, private Settings $settings) {}

    public function property(): ?string
    {
        $p = (string) setting('analytics.ga4_property', '');

        return preg_match('/^\d{4,20}$/', $p) ? $p : null;
    }

    /** not_configured | not_connected | no_scope | no_property | error | connected */
    public function status(): string
    {
        return match (true) {
            ! $this->google->configured() => 'not_configured',
            ! $this->google->connected() => 'not_connected',
            ! $this->google->hasAnalyticsScope() => 'no_scope',
            ! $this->property() => 'no_property',
            filled(setting('analytics.ga4_error')) => 'error',
            default => 'connected',
        };
    }

    /** GA4 properties the connected Google account can read. */
    public function properties(): array
    {
        $res = Http::withToken($this->google->accessToken())->timeout(20)->get(self::ADMIN_API.'/accountSummaries', ['pageSize' => 200]);
        if (! $res->ok()) {
            throw new \RuntimeException(__('Lista GA4 svojstava nije dostupna: HTTP :s :m', ['s' => $res->status(), 'm' => (string) $res->json('error.message')]));
        }
        $out = [];
        foreach ((array) $res->json('accountSummaries', []) as $acc) {
            foreach ((array) ($acc['propertySummaries'] ?? []) as $p) {
                $out[] = ['id' => str_replace('properties/', '', (string) $p['property']), 'name' => ($p['displayName'] ?? '').' ('.($acc['displayName'] ?? '').')'];
            }
        }

        return $out;
    }

    public function setProperty(?string $id): void
    {
        $this->settings->set('analytics.ga4_property', $id, 'analytics');
        $this->settings->set('analytics.ga4_error', null, 'analytics');
        $this->forget();
    }

    public function forget(): void
    {
        foreach ([7, 28, 90] as $d) {
            Cache::forget("exyu.ga4.$d");
        }
    }

    private function run(array $body): array
    {
        $res = Http::withToken($this->google->accessToken())->timeout(30)->post(self::DATA_API.'/properties/'.$this->property().':runReport', $body);
        if (! $res->ok()) {
            throw new \RuntimeException(__('GA4 izveštaj nije uspeo: HTTP :s :m', ['s' => $res->status(), 'm' => (string) $res->json('error.message')]));
        }

        return (array) $res->json('rows', []);
    }

    private static function val(array $row, string $kind, int $i): string
    {
        return (string) ($row[$kind][$i]['value'] ?? '');
    }

    /** @return array{days:int, totals:array, daily:array, pages:array, countries:array, channels:array, fetched_at:string} */
    public function report(int $days = 28): array
    {
        $days = in_array($days, [7, 28, 90], true) ? $days : 28;

        return Cache::remember("exyu.ga4.$days", 3 * 3600, function () use ($days) {
            try {
                $range = [['startDate' => $days.'daysAgo', 'endDate' => 'yesterday']];
                $metrics = [['name' => 'activeUsers'], ['name' => 'sessions'], ['name' => 'screenPageViews'], ['name' => 'averageSessionDuration']];
                $total = $this->run(['dateRanges' => $range, 'metrics' => $metrics])[0] ?? [];
                $daily = $this->run(['dateRanges' => $range, 'dimensions' => [['name' => 'date']], 'metrics' => [['name' => 'activeUsers'], ['name' => 'sessions'], ['name' => 'screenPageViews'], ['name' => 'averageSessionDuration']], 'orderBys' => [['dimension' => ['dimensionName' => 'date']]]]);
                $pages = $this->run(['dateRanges' => $range, 'dimensions' => [['name' => 'pagePath']], 'metrics' => [['name' => 'screenPageViews'], ['name' => 'activeUsers']], 'orderBys' => [['metric' => ['metricName' => 'screenPageViews'], 'desc' => true]], 'limit' => 15]);
                $countries = $this->run(['dateRanges' => $range, 'dimensions' => [['name' => 'country']], 'metrics' => [['name' => 'activeUsers']], 'orderBys' => [['metric' => ['metricName' => 'activeUsers'], 'desc' => true]], 'limit' => 10]);
                $channels = $this->run(['dateRanges' => $range, 'dimensions' => [['name' => 'sessionDefaultChannelGroup']], 'metrics' => [['name' => 'sessions']], 'orderBys' => [['metric' => ['metricName' => 'sessions'], 'desc' => true]], 'limit' => 10]);
            } catch (\Throwable $e) {
                $this->settings->set('analytics.ga4_error', mb_substr($e->getMessage(), 0, 490), 'analytics');
                throw $e;
            }
            $this->settings->set('analytics.ga4_error', null, 'analytics');
            $d = collect($daily)->map(fn ($r) => ['date' => self::val($r, 'dimensionValues', 0), 'users' => (int) self::val($r, 'metricValues', 0), 'sessions' => (int) self::val($r, 'metricValues', 1), 'views' => (int) self::val($r, 'metricValues', 2), 'duration' => (float) self::val($r, 'metricValues', 3)]);

            return [
                'days' => $days,
                // Users are counted once for the whole period (a separate GA4 query), not summed per day.
                'totals' => ['users' => (int) self::val($total, 'metricValues', 0), 'sessions' => (int) self::val($total, 'metricValues', 1), 'views' => (int) self::val($total, 'metricValues', 2), 'duration' => (int) round((float) self::val($total, 'metricValues', 3))],
                'daily' => $d->values()->all(),
                'pages' => collect($pages)->map(fn ($r) => ['path' => self::val($r, 'dimensionValues', 0), 'views' => (int) self::val($r, 'metricValues', 0), 'users' => (int) self::val($r, 'metricValues', 1)])->all(),
                'countries' => collect($countries)->map(fn ($r) => ['country' => self::val($r, 'dimensionValues', 0), 'users' => (int) self::val($r, 'metricValues', 0)])->all(),
                'channels' => collect($channels)->map(fn ($r) => ['channel' => self::val($r, 'dimensionValues', 0), 'sessions' => (int) self::val($r, 'metricValues', 0)])->all(),
                'fetched_at' => now()->toIso8601String(),
            ];
        });
    }
}
