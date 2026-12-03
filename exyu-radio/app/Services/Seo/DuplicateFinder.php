<?php

namespace App\Services\Seo;

use App\Models\AiTopic;
use App\Models\Article;
use App\Models\SeoMetadata;
use Illuminate\Support\Collection;

/** Finds articles about the same thing (similar titles or overlapping text) and repeated SEO titles/descriptions. */
class DuplicateFinder
{
    /** @return Collection<int,array{a:Article,b:Article,title:int,text:int}> */
    public function articles(float $textThreshold = 0.4, int $titleThreshold = 85, int $max = 600): Collection
    {
        $loc = config('exyu.default_locale');
        $items = Article::where('status', 'published')->latest('published_at')->limit($max)->get()->map(function (Article $a) use ($loc) {
            $words = ContentSource::words(ContentSource::text((string) $a->t('body', $loc, false)));
            $sh = [];
            for ($i = 0; $i + 3 <= count($words); $i++) {
                $sh[crc32($words[$i].' '.$words[$i + 1].' '.$words[$i + 2])] = true;
            }

            return ['a' => $a, 'key' => AiTopic::keyFor((string) $a->t('title', $loc)), 'sh' => $sh];
        })->values();

        $pairs = collect();
        for ($i = 0; $i < $items->count(); $i++) {
            for ($j = $i + 1; $j < $items->count(); $j++) {
                [$x, $y] = [$items[$i], $items[$j]];
                similar_text($x['key'], $y['key'], $tp);
                $inter = count(array_intersect_key($x['sh'], $y['sh']));
                $union = count($x['sh']) + count($y['sh']) - $inter;
                $jac = $union > 0 ? $inter / $union : 0;
                if (($x['key'] !== '' && $tp >= $titleThreshold) || ($jac >= $textThreshold && $inter >= 10)) {
                    $pairs->push(['a' => $x['a'], 'b' => $y['a'], 'title' => (int) round($tp), 'text' => (int) round($jac * 100)]);
                }
            }
        }

        return $pairs->sortByDesc(fn ($p) => max($p['title'], $p['text']))->values();
    }

    /** Same SEO title or description used by more than one item (per language). */
    public function meta(): array
    {
        $out = [];
        foreach (['title' => 'SEO naslov', 'description' => 'Meta opis'] as $col => $label) {
            $dups = SeoMetadata::whereNotNull($col)->where($col, '!=', '')->select('locale', $col)->groupBy('locale', $col)->havingRaw('COUNT(*) > 1')->get();
            foreach ($dups as $d) {
                $out[] = ['field' => $label, 'locale' => $d->locale, 'value' => $d->$col,
                    'items' => SeoMetadata::with('seoable')->where('locale', $d->locale)->where($col, $d->$col)->get()->pluck('seoable')->filter()->values()];
            }
        }

        return $out;
    }
}
