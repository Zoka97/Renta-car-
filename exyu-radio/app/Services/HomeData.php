<?php

namespace App\Services;

use App\Models\Album;
use App\Models\Article;
use App\Models\Artist;
use App\Models\MusicFact;
use App\Models\Track;
use App\Models\TrackHistory;
use App\Models\Vote;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Data for the homepage sections. Everything comes from the music archive and the real
 * broadcast history – nothing is generated or invented for display.
 */
class HomeData
{
    public const DECADES = [1970 => '70-e', 1980 => '80-e', 1990 => '90-e'];

    /** Tracks and albums grouped by decade (release year from the archive). */
    public function generations(int $perDecade = 5, array $decades = [1970, 1980, 1990]): array
    {
        $out = [];
        foreach ($decades as $start) {
            $start = (int) $start;
            $tracks = Track::with('artist', 'album')
                ->whereBetween('release_year', [$start, $start + 9])
                ->withCount('votes')
                ->orderByDesc('play_count')->orderByDesc('votes_count')->orderBy('title')
                ->take($perDecade)->get();
            $albums = Album::with('artist', 'cover')->whereBetween('release_year', [$start, $start + 9])
                ->orderBy('release_year')->take(4)->get();
            $count = Track::whereBetween('release_year', [$start, $start + 9])->count();
            if ($count || $albums->isNotEmpty()) {
                $out[$start] = ['label' => self::DECADES[$start] ?? ($start.'s'), 'tracks' => $tracks, 'albums' => $albums, 'track_count' => $count];
            }
        }

        return $out;
    }

    /** Most played tracks from the broadcast history in the last $days days. */
    public function mostPlayed(int $days = 30, int $limit = 10): Collection
    {
        $rows = TrackHistory::query()->whereNotNull('track_id')->where('played_at', '>=', now()->subDays($days))
            ->select('track_id', DB::raw('COUNT(*) as plays'))->groupBy('track_id')->orderByDesc('plays')->limit($limit)->get();
        $tracks = Track::with('artist')->whereIn('id', $rows->pluck('track_id'))->get()->keyBy('id');

        return $rows->filter(fn ($r) => isset($tracks[$r->track_id]))->map(fn ($r) => (object) ['track' => $tracks[$r->track_id], 'plays' => (int) $r->plays])->values();
    }

    /** Tracks with the most listener votes in the last $days days. */
    public function mostVoted(int $days = 30, int $limit = 10): Collection
    {
        $rows = Vote::query()->where('created_at', '>=', now()->subDays($days))
            ->select('track_id', DB::raw('COUNT(*) as votes'))->groupBy('track_id')->orderByDesc('votes')->limit($limit)->get();
        $tracks = Track::with('artist')->whereIn('id', $rows->pluck('track_id'))->get()->keyBy('id');

        return $rows->filter(fn ($r) => isset($tracks[$r->track_id]))->map(fn ($r) => (object) ['track' => $tracks[$r->track_id], 'votes' => (int) $r->votes])->values();
    }

    /** Artists ranked by broadcast plays in the last $days days. */
    public function popularArtists(int $days = 30, int $limit = 8): Collection
    {
        $rows = TrackHistory::query()->join('tracks', 'tracks.id', '=', 'track_history.track_id')
            ->where('track_history.played_at', '>=', now()->subDays($days))
            ->select('tracks.artist_id', DB::raw('COUNT(*) as plays'))->groupBy('tracks.artist_id')->orderByDesc('plays')->limit($limit)->get();
        $artists = Artist::whereIn('id', $rows->pluck('artist_id'))->get()->keyBy('id');

        return $rows->filter(fn ($r) => isset($artists[$r->artist_id]))->map(fn ($r) => (object) ['artist' => $artists[$r->artist_id], 'plays' => (int) $r->plays])->values();
    }

    public function featuredArticles(int $limit = 3): Collection
    {
        if (! module_enabled('magazine')) {
            return collect();
        }

        return Article::visibleIn()->with('cover')->orderByDesc('is_featured')->latest('published_at')->take($limit)->get();
    }

    public function facts(int $limit = 3): Collection
    {
        return MusicFact::where('is_active', true)->inRandomOrder()->take($limit)->get();
    }
}
