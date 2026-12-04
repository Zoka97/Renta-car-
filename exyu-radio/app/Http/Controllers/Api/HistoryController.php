<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HistoricalEvent;
use App\Models\SongOfDay;
use Illuminate\Http\Request;

/** Public read-only API for the encyclopedia and retro features (widgets, partners, mobile app). */
class HistoryController extends Controller
{
    private function locale(Request $r): string
    {
        $l = $r->query('lang', config('exyu.default_locale'));
        $l = in_array($l, locales(), true) ? $l : config('exyu.default_locale');
        app()->setLocale($l);

        return $l;
    }

    private function event(HistoricalEvent $e, string $l): array
    {
        return array_filter([
            'id' => $e->id, 'year' => $e->event_year, 'month' => $e->event_month, 'day' => $e->event_day,
            'title' => $e->t('title', $l), 'body' => $e->t('body', $l),
            'artist' => $e->artist ? ['name' => $e->artist->name, 'url' => $e->artist->url($l)] : null,
            'festival' => $e->festival ? ['name' => $e->festival->name, 'url' => $e->festival->url($l)] : null,
            'source' => $e->source, 'source_url' => $e->source_url,
        ], fn ($v) => $v !== null);
    }

    public function songOfDay(Request $r)
    {
        $l = $this->locale($r);
        $s = SongOfDay::today();
        if (! $s) {
            return response()->json(['data' => null, 'message' => 'No song of the day has been chosen for today.']);
        }
        $t = $s->track;

        return response()->json(['data' => array_filter([
            'date' => $s->day->toDateString(), 'title' => $t?->title, 'artist' => $t?->artist?->name, 'artist_url' => $t?->artist?->url($l),
            'album' => $t?->album?->title, 'year' => $t?->release_year, 'cover' => $t?->coverUrl(), 'note' => $s->t('note', $l), 'automatic' => $s->is_auto,
        ], fn ($v) => $v !== null)]);
    }

    public function onThisDay(Request $r)
    {
        $l = $this->locale($r);
        $month = $r->integer('month', today()->month);
        $day = $r->integer('day', today()->day);
        abort_unless(checkdate($month, $day, 2000), 422, 'Invalid date.');
        $events = module_enabled('encyclopedia')
            ? HistoricalEvent::published()->onDay($month, $day)->with('artist', 'festival')->orderBy('event_year')->get()
            : collect();

        return response()->json(['month' => $month, 'day' => $day, 'data' => $events->map(fn ($e) => $this->event($e, $l))->values()]);
    }

    public function events(Request $r)
    {
        $l = $this->locale($r);
        $data = $r->validate(['from' => 'nullable|integer|min:1900|max:2100', 'to' => 'nullable|integer|min:1900|max:2100', 'per_page' => 'nullable|integer|min:1|max:100']);
        $p = HistoricalEvent::published()->with('artist', 'festival')
            ->when($data['from'] ?? null, fn ($q, $y) => $q->where('event_year', '>=', $y))
            ->when($data['to'] ?? null, fn ($q, $y) => $q->where('event_year', '<=', $y))
            ->orderBy('event_year')->orderBy('event_month')->orderBy('event_day')->paginate($data['per_page'] ?? 50);

        return response()->json(['data' => $p->getCollection()->map(fn ($e) => $this->event($e, $l))->values(),
            'meta' => ['current_page' => $p->currentPage(), 'last_page' => $p->lastPage(), 'total' => $p->total()]]);
    }
}
