<?php

namespace App\Services\Requests;

use App\Models\Track;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Finds the song a listener asked for in the internal archive, tolerant to typos, missing
 * diacritics, Cyrillic script, swapped fields and alternative names (aliases on artists/tracks).
 * It only ever returns tracks that exist in the database.
 */
class TrackMatcher
{
    private const CYR = ['А' => 'A', 'Б' => 'B', 'В' => 'V', 'Г' => 'G', 'Д' => 'D', 'Ђ' => 'Dj', 'Е' => 'E', 'Ж' => 'Z', 'З' => 'Z', 'И' => 'I', 'Ј' => 'J', 'К' => 'K', 'Л' => 'L', 'Љ' => 'Lj', 'М' => 'M', 'Н' => 'N', 'Њ' => 'Nj', 'О' => 'O', 'П' => 'P', 'Р' => 'R', 'С' => 'S', 'Т' => 'T', 'Ћ' => 'C', 'У' => 'U', 'Ф' => 'F', 'Х' => 'H', 'Ц' => 'C', 'Ч' => 'C', 'Џ' => 'Dz', 'Ш' => 'S',
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'ђ' => 'dj', 'е' => 'e', 'ж' => 'z', 'з' => 'z', 'и' => 'i', 'ј' => 'j', 'к' => 'k', 'л' => 'l', 'љ' => 'lj', 'м' => 'm', 'н' => 'n', 'њ' => 'nj', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'ћ' => 'c', 'у' => 'u', 'ф' => 'f', 'х' => 'h', 'ц' => 'c', 'ч' => 'c', 'џ' => 'dz', 'ш' => 's'];

    public static function normalize(?string $s): string
    {
        $s = strtr((string) $s, self::CYR);
        $s = str_replace(['đ', 'Đ'], ['dj', 'Dj'], $s);
        $s = Str::lower(Str::ascii($s));
        $s = preg_replace('/\s*[\(\[].*?[\)\]]\s*/', ' ', $s); // (live), [remaster] ...
        $s = preg_replace('/[^a-z0-9]+/', ' ', $s);
        $s = preg_replace('/^(the|grupa|bend|band) /', '', trim($s));

        return trim(preg_replace('/\s+/', ' ', $s));
    }

    /** 0..1 similarity, robust to typos and word order. */
    public static function similarity(string $a, string $b): float
    {
        if ($a === '' || $b === '') {
            return 0.0;
        }
        if ($a === $b) {
            return 1.0;
        }
        $lev = fn ($x, $y) => 1 - levenshtein(mb_substr($x, 0, 255), mb_substr($y, 0, 255)) / max(strlen($x), strlen($y));
        $sortWords = function ($x) {
            $w = explode(' ', $x);
            sort($w);

            return implode(' ', $w);
        };
        $score = max($lev($a, $b), $lev($sortWords($a), $sortWords($b)));
        // a query fully contained in the name ("ekv" vs "ekatarina velika") counts only when long enough
        if (strlen($a) >= 5 && strlen($b) >= 5 && (str_contains($a, $b) || str_contains($b, $a))) {
            $score = max($score, 0.88);
        }

        return round($score, 3);
    }

    private static function names(string $primary, ?string $aliases): array
    {
        $out = [self::normalize($primary)];
        foreach (preg_split('/[\r\n;|]+/', (string) $aliases) as $a) {
            if (trim($a) !== '') {
                $out[] = self::normalize($a);
            }
        }

        return array_values(array_unique(array_filter($out)));
    }

    private static function best(string $q, array $names): float
    {
        return $names ? max(array_map(fn ($n) => self::similarity($q, $n), $names)) : 0.0;
    }

    /**
     * @return Collection<int, array{track: Track, score: float}> sorted by score desc
     */
    public function candidates(string $artist, string $title, int $limit = 5): Collection
    {
        $na = self::normalize($artist);
        $nt = self::normalize($title);
        if ($nt === '' && $na === '') {
            return collect();
        }

        // Narrow the search with cheap LIKE filters on significant words; fall back to a bounded scan.
        $words = collect(explode(' ', trim($na.' '.$nt)))->filter(fn ($w) => strlen($w) >= 3)->unique()->take(6);
        $query = Track::query()->with('artist');
        $pool = $words->isEmpty() ? collect() : (clone $query)->where(function ($q) use ($words) {
            foreach ($words as $w) {
                $q->orWhere('match_key', 'like', "%$w%")->orWhere('aliases', 'like', "%$w%")
                    ->orWhereHas('artist', fn ($a) => $a->where('aliases', 'like', "%$w%"));
            }
        })->limit(400)->get();
        if ($pool->count() < 20) {
            $pool = $pool->merge((clone $query)->limit(3000)->get())->unique('id');
        }

        return $pool->map(function (Track $t) use ($na, $nt) {
            $artistNames = self::names((string) $t->artist?->name, $t->artist?->aliases);
            $titleNames = self::names($t->title, $t->aliases);
            $direct = 0.4 * self::best($na, $artistNames) + 0.6 * self::best($nt, $titleNames);
            $swapped = 0.4 * self::best($nt, $artistNames) + 0.6 * self::best($na, $titleNames);
            $titleOnly = $na === '' ? self::best($nt, $titleNames) * 0.85 : 0;

            return ['track' => $t, 'score' => round(max($direct, $swapped * 0.97, $titleOnly), 3)];
        })->sortByDesc('score')->take($limit)->values();
    }
}
