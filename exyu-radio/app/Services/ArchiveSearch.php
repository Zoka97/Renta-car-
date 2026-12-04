<?php

namespace App\Services;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Track;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Public music archive search (2.7.2).
 *
 * Every word must match, in any order, without diacritics ("riblja lutka", "corba", "DJORDJE" → "Đorđe"):
 *  - songs: artist + title (match key), album title, composer, lyricist, arranger and alternative titles;
 *  - artists: name and alternative names (search key);
 *  - albums: title and artist.
 * Results are ordered by relevance (exact name, starts with, contains) and then by how often a song was played.
 */
class ArchiveSearch
{
    public const SORTS = ['relevance' => 'Najrelevantnije', 'title' => 'Po nazivu (A–Ž)', 'year_desc' => 'Najnovije', 'year_asc' => 'Najstarije', 'plays' => 'Najviše emitovane'];

    public const KINDS = ['band' => 'Grupe i bendovi', 'solo' => 'Solo izvođači'];

    /** Normalised text: lower case ASCII, đ → dj, only letters/digits separated by single spaces. */
    public static function norm(?string $s): string
    {
        $s = str_replace(['đ', 'Đ'], ['dj', 'Dj'], (string) $s);

        return trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($s))));
    }

    /** Search key stored on artists and albums: " name | alias | alias " (spaces around make word-start matching easy). */
    public static function key(string $name, ?string $aliases = null): string
    {
        $parts = collect([$name])->merge(preg_split('/\R/', (string) $aliases))->map(fn ($x) => self::norm($x))->filter()->unique();

        return Str::limit(' '.$parts->implode(' | ').' ', 495, '');
    }

    /** Normalised composer, lyricist, arranger and alternative titles of a song (column tracks.search_credits). */
    public static function credits(?string ...$parts): ?string
    {
        $t = collect($parts)->flatMap(fn ($p) => preg_split('/\R|,/', (string) $p))->map(fn ($x) => self::norm($x))->filter()->unique()->implode(' | ');

        return $t !== '' ? Str::limit(' '.$t.' ', 495, '') : null;
    }

    /** Words of the query (at most 6, at least 1 character, without duplicates). */
    public static function words(string $q): array
    {
        return array_values(array_slice(array_unique(array_filter(explode(' ', self::norm($q)), fn ($w) => $w !== '')), 0, 6));
    }

    public function tracks(string $q, array $f = []): Builder
    {
        $words = self::words($q);
        $query = Track::query()->with(['artist', 'album.cover', 'cover', 'genre']);
        foreach ($words as $w) {
            $query->where(function ($x) use ($w) {
                $like = '%'.$w.'%';
                $x->where('match_key', 'like', $like)->orWhere('search_credits', 'like', $like)
                    ->orWhereIn('album_id', Album::select('id')->where('search_key', 'like', $like))
                    ->orWhereIn('artist_id', Artist::select('id')->where('search_key', 'like', $like));
            });
        }
        $query->when($f['genre'] ?? null, fn ($w, $g) => $w->whereHas('genre', fn ($x) => $x->where('slug', $g)))
            ->when($f['decade'] ?? null, fn ($w, $d) => $w->whereBetween('release_year', [$d, $d + 9]))
            ->when($f['country'] ?? null, fn ($w, $c) => $w->whereIn('artist_id', Artist::select('id')->where('country', $c)))
            ->when(! empty($f['played']), fn ($w) => $w->where('play_count', '>', 0));

        $sort = $f['sort'] ?? 'relevance';
        if ($sort === 'relevance' && $words) {
            $title = implode(' ', $words);
            $query->orderByRaw("CASE WHEN match_key LIKE ? THEN 0 WHEN match_key LIKE ? THEN 1 ELSE 2 END", ['%|'.$title, '%|'.$title.'%']);
        }

        return $this->sorted($query, $sort, 'title', 'release_year');
    }

    public function artists(string $q, array $f = []): Builder
    {
        $words = self::words($q);
        $query = Artist::query()->with('image')->withCount('tracks')
            // "Razni izvođači" (artist of compilations by several performers) is not a performer of its own
            ->where(fn ($x) => $x->whereNull('musicbrainz_id')->orWhere('musicbrainz_id', '!=', \App\Services\Encyclopedia\MusicBrainzImporter::VARIOUS_ARTISTS));
        foreach ($words as $w) {
            $query->where('search_key', 'like', '%'.$w.'%');
        }
        $query->when($f['decade'] ?? null, fn ($w, $d) => $w->where(fn ($x) => $x->whereBetween('active_from', [$d, $d + 9])
            ->orWhere(fn ($y) => $y->whereNull('active_from')->whereBetween('birth_year', [$d - 30, $d - 11]))))
            ->when($f['country'] ?? null, fn ($w, $c) => $w->where('country', $c))
            ->when(isset(self::KINDS[$f['kind'] ?? '']), fn ($w) => $w->where('kind', $f['kind']))
            ->when(isset(Artist::ROLES[$f['role'] ?? '']), fn ($w) => $w->where(fn ($x) => $x->where('roles', $f['role'])->orWhere('roles', 'like', $f['role'].',%')
                ->orWhere('roles', 'like', '%,'.$f['role'])->orWhere('roles', 'like', '%,'.$f['role'].',%')))
            ->when(preg_match('/^[a-z]$/', (string) ($f['letter'] ?? '')), fn ($w) => $w->where('search_key', 'like', ' '.$f['letter'].'%'))
            ->when(($f['letter'] ?? null) === '0', fn ($w) => $w->where(fn ($x) => collect(range(0, 9))->each(fn ($d) => $x->orWhere('search_key', 'like', ' '.$d.'%'))))
            ->when(! empty($f['played']), fn ($w) => $w->whereHas('tracks', fn ($t) => $t->where('play_count', '>', 0)));

        $sort = $f['sort'] ?? 'relevance';
        if ($sort === 'relevance' && $words) {
            $name = implode(' ', $words);
            $query->orderByRaw('CASE WHEN search_key LIKE ? THEN 0 WHEN search_key LIKE ? THEN 1 WHEN search_key LIKE ? THEN 2 ELSE 3 END', ['% '.$name.' %', '% '.$name.'%', '% '.$words[0].'%'])
                ->orderByDesc('tracks_count');
        }

        return $this->sorted($query, $sort, 'name', 'active_from');
    }

    public function albums(string $q, array $f = []): Builder
    {
        $words = self::words($q);
        $query = Album::query()->with(['artist', 'cover']);
        foreach ($words as $w) {
            $like = '%'.$w.'%';
            $query->where(fn ($x) => $x->where('search_key', 'like', $like)->orWhereIn('artist_id', Artist::select('id')->where('search_key', 'like', $like)));
        }
        $query->when($f['genre'] ?? null, fn ($w, $g) => $w->whereHas('genre', fn ($x) => $x->where('slug', $g)))
            ->when($f['decade'] ?? null, fn ($w, $d) => $w->whereBetween('release_year', [$d, $d + 9]))
            ->when($f['country'] ?? null, fn ($w, $c) => $w->whereIn('artist_id', Artist::select('id')->where('country', $c)));

        $sort = $f['sort'] ?? 'relevance';
        if ($sort === 'relevance' && $words) {
            $query->orderByRaw('CASE WHEN search_key LIKE ? THEN 0 WHEN search_key LIKE ? THEN 1 ELSE 2 END', ['% '.implode(' ', $words).' %', '% '.implode(' ', $words).'%']);
        }

        return $this->sorted($query, $sort === 'relevance' && ! $words ? 'year_desc' : $sort, 'title', 'release_year');
    }

    private function sorted(Builder $q, string $sort, string $titleCol, string $yearCol): Builder
    {
        return match ($sort) {
            'year_desc' => $q->orderByRaw("$yearCol IS NULL")->orderByDesc($yearCol)->orderBy($titleCol),
            'year_asc' => $q->orderByRaw("$yearCol IS NULL")->orderBy($yearCol)->orderBy($titleCol),
            'plays' => $q->getModel() instanceof Track ? $q->orderByDesc('play_count')->orderBy($titleCol)
                : ($q->getModel() instanceof Artist ? $q->withSum('tracks', 'play_count')->orderByDesc('tracks_sum_play_count')->orderBy($titleCol) : $q->orderBy($titleCol)),
            'relevance' => $q->getModel() instanceof Track ? $q->orderByDesc('play_count')->orderBy($titleCol) : $q->orderBy($titleCol),
            default => $q->orderBy($titleCol),
        };
    }

    /** Quick suggestions while typing: a few artists, songs and albums. */
    public function suggest(string $q): array
    {
        if (mb_strlen(trim($q)) < 2 || ! self::words($q)) {
            return ['artists' => [], 'tracks' => [], 'albums' => []];
        }

        return [
            'artists' => $this->artists($q)->limit(5)->get()->map(fn (Artist $a) => ['name' => $a->name, 'url' => $a->url(), 'meta' => trim(($a->country ? $a->country : '').($a->active_from ? ' · '.$a->active_from : ''), ' ·'), 'image' => $a->image?->url('thumb')])->all(),
            'tracks' => $this->tracks($q)->limit(6)->get()->map(fn (Track $t) => ['name' => $t->title, 'url' => $t->artist?->url(), 'meta' => trim(($t->artist?->name ?? '').(($t->release_year ?? $t->album?->release_year) ? ' · '.($t->release_year ?? $t->album?->release_year) : ''))])->all(),
            'albums' => $this->albums($q)->limit(4)->get()->map(fn (Album $a) => ['name' => $a->title, 'url' => $a->url(), 'meta' => trim(($a->artist?->name ?? '').($a->release_year ? ' · '.$a->release_year : ''))])->all(),
        ];
    }
}
