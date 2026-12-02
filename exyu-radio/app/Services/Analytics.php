<?php

namespace App\Services;

use App\Models\PageView;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Lightweight, privacy-friendly first-party analytics (no cookies, daily-rotating visitor hash). */
class Analytics
{
    public function record(Request $request, ?string $title = null): void
    {
        if (! module_enabled('analytics') || $this->isBot($request) || $request->header('DNT') === '1' && setting('analytics.respect_dnt', true)) {
            return;
        }
        $ua = (string) $request->userAgent();
        $device = preg_match('/tablet|ipad/i', $ua) ? 'tablet' : (preg_match('/mobi|android|iphone/i', $ua) ? 'mobile' : 'desktop');
        $ref = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
        if ($ref === $request->getHost()) {
            $ref = null;
        }
        PageView::create([
            'path' => mb_substr('/'.ltrim($request->path(), '/'), 0, 191),
            'locale' => app()->getLocale(),
            'title' => $title ? mb_substr($title, 0, 255) : null,
            'referrer_host' => $ref ? mb_substr($ref, 0, 191) : null,
            'device' => $device,
            'visitor_hash' => hash_hmac('sha256', $request->ip().'|'.$ua.'|'.now()->toDateString(), (string) config('app.key')),
            'viewed_on' => now()->toDateString(),
            'created_at' => now(),
        ]);
    }

    public function isBot(Request $request): bool
    {
        return (bool) preg_match('/bot|crawl|spider|slurp|bingpreview|facebookexternalhit|lighthouse|headless|monitor|curl|wget|python|httpclient/i', (string) $request->userAgent());
    }

    public function totals(int $days = 30): array
    {
        $since = now()->subDays($days - 1)->toDateString();

        return [
            'views' => PageView::where('viewed_on', '>=', $since)->count(),
            'visitors' => PageView::where('viewed_on', '>=', $since)->distinct()->count('visitor_hash'),
            'all_time' => PageView::count(),
            'today' => PageView::where('viewed_on', now()->toDateString())->count(),
        ];
    }

    public function daily(int $days = 30): array
    {
        $since = now()->subDays($days - 1)->startOfDay();
        $rows = PageView::select('viewed_on', DB::raw('COUNT(*) as c'))->where('viewed_on', '>=', $since->toDateString())->groupBy('viewed_on')->pluck('c', 'viewed_on');
        $out = [];
        for ($d = $since->copy(); $d->lte(now()); $d->addDay()) {
            $key = $d->toDateString();
            $out[$key] = (int) ($rows[$key] ?? $rows[$key.' 00:00:00'] ?? 0);
        }

        return $out;
    }

    public function topPages(int $days = 30, int $limit = 10)
    {
        return PageView::select('path', DB::raw('MAX(title) as title'), DB::raw('COUNT(*) as c'))
            ->where('viewed_on', '>=', now()->subDays($days - 1)->toDateString())
            ->groupBy('path')->orderByDesc('c')->limit($limit)->get();
    }

    public function topReferrers(int $days = 30, int $limit = 10)
    {
        return PageView::select('referrer_host', DB::raw('COUNT(*) as c'))->whereNotNull('referrer_host')
            ->where('viewed_on', '>=', now()->subDays($days - 1)->toDateString())
            ->groupBy('referrer_host')->orderByDesc('c')->limit($limit)->get();
    }

    public function devices(int $days = 30): array
    {
        return PageView::select('device', DB::raw('COUNT(*) as c'))->where('viewed_on', '>=', now()->subDays($days - 1)->toDateString())
            ->groupBy('device')->pluck('c', 'device')->all();
    }
}
