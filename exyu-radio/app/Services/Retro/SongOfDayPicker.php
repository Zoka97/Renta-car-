<?php

namespace App\Services\Retro;

use App\Models\SongOfDay;
use App\Models\Track;
use Illuminate\Support\Carbon;

/**
 * Automatic "song of the day": only used when enabled in settings and no editor picked a song.
 * Picks a real track from the library (broadcast rights cleared, not featured in the last 365 days).
 */
class SongOfDayPicker
{
    public function pick(?Carbon $day = null): ?SongOfDay
    {
        $day = ($day ?? today())->copy()->startOfDay();
        if ($existing = SongOfDay::whereDate('day', $day)->first()) {
            return $existing;
        }
        $recent = SongOfDay::where('day', '>=', $day->copy()->subDays(365))->pluck('track_id');
        $track = Track::where('broadcast_rights', 'cleared')->whereNotIn('id', $recent)->inRandomOrder()->first();
        if (! $track) {
            return null;
        }

        return SongOfDay::create(['day' => $day->toDateString(), 'track_id' => $track->id, 'is_auto' => true]);
    }
}
