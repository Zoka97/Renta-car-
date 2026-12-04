<?php

namespace App\Services;

use App\Models\AdEvent;
use App\Models\Advertisement;
use App\Models\AdPlacement;
use Illuminate\Support\Facades\URL;

class AdService
{
    /** Picks one running ad for a placement (highest priority, then weighted random) and logs an impression. */
    public function pick(string $placementCode, ?string $device = null): ?Advertisement
    {
        if (! module_enabled('advertising')) {
            return null;
        }
        $placement = AdPlacement::where('code', $placementCode)->where('is_active', true)->first();
        if (! $placement) {
            return null;
        }
        $locale = app()->getLocale();
        $ads = Advertisement::with(['media', 'mobileMedia'])
            ->where('ad_placement_id', $placement->id)->running()
            ->where(fn ($q) => $q->whereNull('locale')->orWhere('locale', $locale))
            ->when($device, fn ($q) => $q->whereIn('device', ['all', $device]))
            ->get()
            ->filter(fn ($a) => $a->inSchedule());
        // Frequency cap: impressions of this ad to the same (hashed) visitor today.
        $capped = $ads->filter(fn ($a) => $a->max_per_visitor_day);
        if ($capped->isNotEmpty()) {
            $seen = AdEvent::whereIn('advertisement_id', $capped->pluck('id'))->where('type', 'impression')->whereDate('occurred_on', now()->toDateString())
                ->where('ip_hash', ip_hash(null, 'ad'))->selectRaw('advertisement_id, COUNT(*) as n')->groupBy('advertisement_id')->pluck('n', 'advertisement_id');
            $ads = $ads->reject(fn ($a) => $a->max_per_visitor_day && (int) ($seen[$a->id] ?? 0) >= $a->max_per_visitor_day);
        }
        if ($ads->isEmpty()) {
            return null;
        }
        $top = $ads->max('priority');
        $pool = $ads->where('priority', $top)->values();
        $total = $pool->sum(fn ($a) => max(1, $a->weight));
        $r = random_int(1, $total);
        $chosen = $pool->first();
        foreach ($pool as $ad) {
            $r -= max(1, $ad->weight);
            if ($r <= 0) {
                $chosen = $ad;
                break;
            }
        }
        $this->record($chosen, 'impression');

        return $chosen;
    }

    public function record(Advertisement $ad, string $type): void
    {
        if ($this->isBot()) {
            return;
        }
        AdEvent::create([
            'advertisement_id' => $ad->id, 'type' => $type, 'occurred_on' => now()->toDateString(),
            'ip_hash' => ip_hash(null, 'ad'), 'page_path' => mb_substr('/'.ltrim(request()->path(), '/'), 0, 191), 'created_at' => now(),
        ]);
        $ad->increment($type === 'click' ? 'clicks_count' : 'impressions_count');
    }

    /**
     * Campaign alerts (hourly): budget or impression/click limit at 90 % or reached, end date within 3 days.
     * Each alert is sent once per campaign; numbers come from the recorded impressions and clicks.
     *
     * @return int alerts sent
     */
    public function alerts(): int
    {
        if (! module_enabled('advertising')) {
            return 0;
        }
        $sent = 0;
        foreach (Advertisement::where('is_active', true)->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()->subDay()))->get() as $ad) {
            $done = (array) $ad->alerts_sent;
            $checks = [];
            $spend = $ad->spend();
            if ($ad->budget && $spend !== null && in_array($ad->price_model, ['cpm', 'cpc'], true)) {
                $pct = $spend / max(0.01, (float) $ad->budget) * 100;
                $checks['budget100'] = $pct >= 100 ? sr_text('Budžet kampanje „:name“ je potrošen – kampanja je zaustavljena.', ['name' => $ad->name]) : null;
                $checks['budget90'] = $pct >= 90 && $pct < 100 ? sr_text('Kampanja „:name“ je potrošila :pct% budžeta.', ['name' => $ad->name, 'pct' => (int) $pct]) : null;
            }
            foreach (['impressions' => sr_text('prikaza'), 'clicks' => sr_text('klikova')] as $k => $word) {
                $max = $ad->{'max_'.$k};
                if ($max) {
                    $pct = $ad->{$k.'_count'} / $max * 100;
                    $checks[$k.'100'] = $pct >= 100 ? sr_text('Kampanja „:name“ je dostigla limit :word (:n).', ['name' => $ad->name, 'word' => $word, 'n' => $max]) : null;
                    $checks[$k.'90'] = $pct >= 90 && $pct < 100 ? sr_text('Kampanja „:name“: :pct% limita :word.', ['name' => $ad->name, 'pct' => (int) $pct, 'word' => $word]) : null;
                }
            }
            if ($ad->ends_at && $ad->ends_at->isFuture() && $ad->ends_at->lte(now()->addDays(3))) {
                $checks['ends3'] = sr_text('Kampanja „:name“ se završava :date.', ['name' => $ad->name, 'date' => $ad->ends_at->format('d.m.Y H:i')]);
            }
            foreach (array_filter($checks) as $key => $text) {
                if (isset($done[$key])) {
                    continue;
                }
                NotificationCenter::send('ad_alert', sr_text('Oglašavanje: :name', ['name' => $ad->name]), $text, route('admin.advertisements.edit', $ad), 'ad:'.$ad->id.':'.$key, 1);
                $done[$key] = now()->toIso8601String();
                $sent++;
            }
            if ($done !== (array) $ad->alerts_sent) {
                $ad->forceFill(['alerts_sent' => $done])->saveQuietly();
            }
        }

        return $sent;
    }

    public function clickUrl(Advertisement $ad): string
    {
        return URL::signedRoute('ads.click', ['ad' => $ad->id]);
    }

    public function isBot(): bool
    {
        return (bool) preg_match('/bot|crawl|spider|slurp|facebookexternalhit|preview|monitor|curl|wget/i', (string) request()->userAgent());
    }
}
