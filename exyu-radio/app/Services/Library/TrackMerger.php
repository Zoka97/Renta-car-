<?php

namespace App\Services\Library;

use App\Models\Track;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Duplicate tracks in the library: the same normalised "artist|title" key (Track::makeMatchKey).
 * Merging moves every reference (history, playlists, votes, requests, favourites, encyclopedia…) to the kept track,
 * fills the kept track's empty fields from the duplicate and deletes the duplicate. Nothing is merged automatically.
 */
class TrackMerger
{
    /** @return Collection<int, Collection<int, Track>> groups of two or more tracks with the same key */
    public function groups(int $limit = 200): Collection
    {
        $keys = Track::query()->select('match_key')->whereNotNull('match_key')->where('match_key', '!=', '|')
            ->groupBy('match_key')->havingRaw('count(*) > 1')->orderBy('match_key')->limit($limit)->pluck('match_key');
        if ($keys->isEmpty()) {
            return collect();
        }

        return Track::with('artist', 'album')->whereIn('match_key', $keys)->orderBy('id')->get()->groupBy('match_key')->values();
    }

    public function count(): int
    {
        return Track::query()->select('match_key')->whereNotNull('match_key')->where('match_key', '!=', '|')
            ->groupBy('match_key')->havingRaw('count(*) > 1')->get()->count();
    }

    /** Tables (other than tracks) that hold a track_id reference. */
    public function referencingTables(): array
    {
        return collect(Schema::getTables())->pluck('name')
            ->reject(fn ($t) => $t === 'tracks' || str_starts_with($t, 'sqlite_'))
            ->filter(fn ($t) => Schema::hasColumn($t, 'track_id'))->values()->all();
    }

    /** @return array<string,int> moved rows per table */
    public function merge(Track $keep, Track $duplicate): array
    {
        if ($keep->is($duplicate)) {
            throw new \InvalidArgumentException(__('Pesma ne može biti spojena sama sa sobom.'));
        }

        return DB::transaction(function () use ($keep, $duplicate) {
            $moved = [];
            foreach ($this->referencingTables() as $table) {
                $ids = DB::table($table)->where('track_id', $duplicate->id)->pluck('id');
                $n = 0;
                foreach ($ids as $id) {
                    try {
                        DB::transaction(fn () => DB::table($table)->where('id', $id)->update(['track_id' => $keep->id]));
                        $n++;
                    } catch (QueryException) {
                        // A unique rule (e.g. the same listener already voted for / saved the kept track): the duplicate row is redundant.
                        DB::table($table)->where('id', $id)->delete();
                    }
                }
                if ($n) {
                    $moved[$table] = $n;
                }
            }

            foreach (['album_id', 'genre_id', 'release_year', 'duration_seconds', 'cover_media_id', 'external_id', 'audio_path', 'rights_expires_at'] as $f) {
                if (blank($keep->{$f}) && filled($duplicate->{$f})) {
                    $keep->{$f} = $duplicate->{$f};
                }
            }
            $aliases = collect(preg_split('/\R/', (string) $keep->aliases))->merge(preg_split('/\R/', (string) $duplicate->aliases));
            if (mb_strtolower($duplicate->title) !== mb_strtolower($keep->title)) {
                $aliases->push($duplicate->title);
            }
            $keep->aliases = $aliases->map(fn ($a) => trim($a))->filter()->unique()->implode("\n") ?: null;
            $keep->play_count = (int) $keep->play_count + (int) $duplicate->play_count;
            if ($duplicate->last_played_at && (! $keep->last_played_at || $duplicate->last_played_at->gt($keep->last_played_at))) {
                $keep->last_played_at = $duplicate->last_played_at;
            }
            $keep->save();
            $duplicate->delete();

            return $moved;
        });
    }
}
