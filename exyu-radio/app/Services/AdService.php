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
            ->get();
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

    public function clickUrl(Advertisement $ad): string
    {
        return URL::signedRoute('ads.click', ['ad' => $ad->id]);
    }

    public function isBot(): bool
    {
        return (bool) preg_match('/bot|crawl|spider|slurp|facebookexternalhit|preview|monitor|curl|wget/i', (string) request()->userAgent());
    }
}
