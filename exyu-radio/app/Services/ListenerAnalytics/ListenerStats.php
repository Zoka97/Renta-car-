<?php

namespace App\Services\ListenerAnalytics;

use App\Models\ListenerGeo;
use App\Models\ListenerHourly;
use App\Models\ListenerSnapshot;
use App\Models\TrackHistory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Read side of listener analytics: everything is computed from stored samples and the broadcast history. */
class ListenerStats
{
    public function __construct(public int $days = 7) {}

    public function since(): Carbon
    {
        return now()->subDays($this->days);
    }

    public function summary(): array
    {
        $since = $this->since();
        if ($this->days <= 2) {
            $q = ListenerSnapshot::where('sampled_at', '>=', $since);
            $samples = (clone $q)->count();

            return ['samples' => $samples, 'avg' => $samples ? round((clone $q)->avg('listeners'), 1) : null, 'peak' => $samples ? (clone $q)->max('listeners') : null,
                'listener_hours' => $samples ? round((clone $q)->sum('listeners') / 60, 1) : null,
                'coverage' => round(min(1, $samples / max(1, $this->days * 1440)) * 100)];
        }
        $q = ListenerHourly::where('hour', '>=', $since);
        $hours = (clone $q)->count();
        $samples = (int) (clone $q)->sum('samples');

        return ['samples' => $samples, 'avg' => $samples ? round((float) (clone $q)->sum(DB::raw('avg_listeners * samples')) / $samples, 1) : null,
            'peak' => $hours ? (clone $q)->max('peak_listeners') : null, 'listener_hours' => $hours ? round((float) (clone $q)->sum('listener_minutes') / 60, 1) : null,
            'coverage' => round(min(1, $samples / max(1, $this->days * 1440)) * 100)];
    }

    /** Time series for the chart: minute samples (≤ 2 days) or hourly averages. */
    public function series(): array
    {
        if ($this->days <= 2) {
            return ListenerSnapshot::where('sampled_at', '>=', $this->since())->orderBy('sampled_at')->get(['sampled_at', 'listeners'])
                ->map(fn ($r) => ['t' => $r->sampled_at->format('d.m. H:i'), 'v' => $r->listeners])->all();
        }

        return ListenerHourly::where('hour', '>=', $this->since())->orderBy('hour')->get()
            ->map(fn ($r) => ['t' => $r->hour->format('d.m. H:00'), 'v' => round($r->avg_listeners, 1), 'peak' => $r->peak_listeners])->all();
    }

    /** Average listeners by weekday (1–7) × hour (0–23), from hourly rollups. */
    public function heatmap(): array
    {
        $grid = [];
        foreach (ListenerHourly::where('hour', '>=', $this->since())->get() as $r) {
            $grid[$r->hour->isoWeekday()][$r->hour->hour][] = $r->avg_listeners;
        }
        $out = [];
        foreach ($grid as $d => $hours) {
            foreach ($hours as $h => $vals) {
                $out[$d][$h] = round(array_sum($vals) / count($vals), 1);
            }
        }

        return $out;
    }

    /** Most played tracks/artists in the period, with the average listener count recorded at play time (when known). */
    public function topTracks(int $limit = 15): array
    {
        return TrackHistory::where('played_at', '>=', $this->since())->whereNotNull('track_title')
            ->select('artist_name', 'track_title', DB::raw('count(*) as plays'), DB::raw('avg(listeners) as avg_listeners'))
            ->groupBy('artist_name', 'track_title')->orderByDesc('plays')->orderByDesc('avg_listeners')->limit($limit)->get()->all();
    }

    public function topArtists(int $limit = 15): array
    {
        return TrackHistory::where('played_at', '>=', $this->since())->whereNotNull('artist_name')
            ->select('artist_name', DB::raw('count(*) as plays'), DB::raw('avg(listeners) as avg_listeners'))
            ->groupBy('artist_name')->orderByDesc('plays')->limit($limit)->get()->all();
    }

    /** Tracks that were on air when the audience was largest (listeners recorded with the play). */
    public function bestAudience(int $limit = 10): array
    {
        return TrackHistory::where('played_at', '>=', $this->since())->whereNotNull('listeners')->whereNotNull('track_title')
            ->orderByDesc('listeners')->limit($limit)->get(['artist_name', 'track_title', 'listeners', 'played_at'])->all();
    }

    public function countries(int $limit = 20): array
    {
        return ListenerGeo::where('day', '>=', $this->since()->toDateString())
            ->select('country_code', DB::raw('sum(connected_seconds) as secs'), DB::raw('sum(sessions) as sessions'))
            ->groupBy('country_code')->orderByDesc('secs')->limit($limit)->get()->all();
    }

    public function cities(int $limit = 20): array
    {
        return ListenerGeo::where('day', '>=', $this->since()->toDateString())->whereNotNull('city')
            ->select('country_code', 'city', DB::raw('sum(connected_seconds) as secs'), DB::raw('sum(sessions) as sessions'))
            ->groupBy('country_code', 'city')->orderByDesc('secs')->limit($limit)->get()->all();
    }
}
