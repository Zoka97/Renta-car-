<?php

namespace App\Services\Seo;

use App\Models\Article;
use App\Models\LinkCheck;
use App\Models\SeoAudit;
use App\Models\SeoMetadata;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Rule-based SEO audit of one article/page in one language. No AI, no guessing: every issue is a
 * measurable check (lengths, keyword placement, words, headings, ALT, links, duplicates, broken links).
 */
class SeoAnalyzer
{
    private const PENALTY = ['error' => 15, 'warning' => 7, 'info' => 2];

    public static function fold(string $s): string
    {
        return trim(preg_replace('/\s+/', ' ', Str::lower(Str::ascii(str_replace(['đ', 'Đ'], 'dj', $s)))));
    }

    /** @return array{score:int, issues:array, word_count:int, internal_links:int} */
    public function analyze(Model $m, string $loc): array
    {
        return in_source_locale(fn () => $this->analyzeInSourceLocale($m, $loc));
    }

    private function analyzeInSourceLocale(Model $m, string $loc): array
    {
        $issues = [];
        $add = function (string $code, string $level, string $message) use (&$issues) {
            $issues[] = ['code' => $code, 'level' => $level, 'message' => $message];
        };
        $isArticle = $m instanceof Article;
        $seo = $m->relationLoaded('seo') ? $m->seo->firstWhere('locale', $loc) : $m->seo()->where('locale', $loc)->first();
        $html = ContentSource::html($m, $loc);
        $text = ContentSource::text(($isArticle ? (string) $m->t('excerpt', $loc, false)."\n" : '').$html);
        $words = ContentSource::words($text);
        $wc = count($words);

        // Title
        $title = trim((string) ($seo?->title ?: ContentSource::title($m, $loc)));
        if (! $seo?->title) {
            $add('seo_title_missing', 'warning', __('Nema posebnog SEO naslova – u pretrazi se koristi naslov sadržaja.'));
        }
        $tl = mb_strlen($title);
        if ($tl < 30) {
            $add('title_short', 'warning', __('SEO naslov je kratak (:tl znakova; preporuka 30–65).', ['tl' => $tl]));
        } elseif ($tl > 65) {
            $add('title_long', 'warning', __('SEO naslov je dugačak (:tl znakova) – pretraživač će ga skratiti.', ['tl' => $tl]));
        }

        // Description
        $desc = trim((string) $seo?->description);
        $dl = mb_strlen($desc);
        if ($dl === 0) {
            $add('description_missing', 'error', __('Nema meta opisa.'));
        } elseif ($dl < 70) {
            $add('description_short', 'warning', __('Meta opis je kratak (:dl znakova; preporuka 70–160).', ['dl' => $dl]));
        } elseif ($dl > 160) {
            $add('description_long', 'warning', __('Meta opis je dugačak (:dl znakova) – biće skraćen.', ['dl' => $dl]));
        }

        // Focus keyword
        $kw = self::fold((string) $seo?->focus_keyword);
        if ($kw === '') {
            $add('keyword_missing', 'warning', __('Nije zadata ključna reč (focus keyword).'));
        } else {
            $ftext = ' '.implode(' ', array_map([self::class, 'fold'], $words)).' ';
            $hits = substr_count($ftext, ' '.$kw.' ');
            if (! str_contains(self::fold($title), $kw)) {
                $add('keyword_title', 'warning', __('Ključna reč nije u SEO naslovu.'));
            }
            if ($desc !== '' && ! str_contains(self::fold($desc), $kw)) {
                $add('keyword_description', 'info', __('Ključna reč nije u meta opisu.'));
            }
            if ($hits === 0) {
                $add('keyword_absent', 'error', __('Ključna reč se ne pojavljuje u tekstu.'));
            } else {
                $first = ' '.implode(' ', array_map([self::class, 'fold'], array_slice($words, 0, 100))).' ';
                if (! str_contains($first, ' '.$kw.' ')) {
                    $add('keyword_intro', 'warning', __('Ključna reč nije u uvodu (prvih 100 reči).'));
                }
                $density = $wc ? $hits * max(1, count(explode(' ', $kw))) / $wc * 100 : 0;
                if ($density > 3) {
                    $add('keyword_stuffing', 'warning', __('Ključna reč se ponavlja previše (:pct% teksta).', ['pct' => number_format($density, 1, ',', '')]));
                }
            }
            if (! str_contains(str_replace('-', ' ', self::fold((string) $m->t('slug', $loc))), $kw)) {
                $add('keyword_slug', 'info', __('Ključna reč nije u adresi (slug).'));
            }
        }

        // Length and structure
        if ($isArticle && $wc < 100) {
            $add('thin_content', 'error', __('Veoma kratak tekst (:wc reči).', ['wc' => $wc]));
        } elseif ($isArticle && $wc < 300) {
            $add('short_content', 'warning', __('Kratak tekst (:wc reči; preporuka najmanje 300).', ['wc' => $wc]));
        } elseif (! $isArticle && $wc < 80) {
            $add('short_page', 'info', __('Malo teksta na stranici (:wc reči).', ['wc' => $wc]));
        }
        if ($wc > 600 && ! preg_match('#<h[2-4][\s>]#i', $html)) {
            $add('no_headings', 'warning', __('Dugačak tekst bez podnaslova (H2/H3).'));
        }
        $sentences = preg_split('/[.!?]+\s/u', $text, -1, PREG_SPLIT_NO_EMPTY);
        if ($wc > 150 && count($sentences) && $wc / count($sentences) > 25) {
            $add('long_sentences', 'info', __('Rečenice su u proseku duge (:n reči) – tekst je teži za čitanje.', ['n' => round($wc / count($sentences))]));
        }

        // Images and links
        preg_match_all('#<img\b[^>]*>#i', $html, $imgs);
        $noAlt = count(array_filter($imgs[0], fn ($t) => ! preg_match('#\balt\s*=\s*(["\'])\s*\S#i', $t)));
        if ($noAlt) {
            $add('img_alt', 'warning', __('Slike u tekstu bez ALT opisa: :n.', ['n' => $noAlt]));
        }
        $links = ContentSource::links($html);
        $internal = count(array_filter($links, fn ($l) => ContentSource::isInternal($l['href'])));
        if ($isArticle && $internal === 0) {
            $add('no_internal_links', 'warning', __('Nema internih linkova ka drugim stranama sajta.'));
        }
        if ($isArticle && ! $m->cover_media_id && ! $seo?->og_image_media_id) {
            $add('no_image', 'warning', __('Nema naslovne slike (prikaz na društvenim mrežama i u pretrazi).'));
        }
        if ($seo && ! $seo->robots_index) {
            $add('noindex', 'warning', __('Isključeno iz pretrage (noindex) – proverite da li je namerno.'));
        }

        // Duplicates
        $others = fn (string $col, string $val) => $val !== '' && SeoMetadata::where('locale', $loc)->where($col, $val)
            ->where(fn ($q) => $q->where('seoable_type', '!=', $m->getMorphClass())->orWhere('seoable_id', '!=', $m->getKey()))->exists();
        if ($seo?->title && $others('title', $seo->title)) {
            $add('duplicate_title', 'error', __('Isti SEO naslov ima i drugi sadržaj.'));
        }
        if ($others('description', $desc)) {
            $add('duplicate_description', 'warning', __('Isti meta opis ima i drugi sadržaj.'));
        }

        // Broken links found by the link checker
        $type = ContentSource::typeOf($m);
        $broken = LinkCheck::where('result', 'broken')->where('is_ignored', false)->get(['sources'])
            ->filter(fn ($l) => collect($l->sources)->contains(fn ($s) => $s['type'] === $type && (int) $s['id'] === (int) $m->getKey() && $s['locale'] === $loc))->count();
        if ($broken) {
            $add('broken_links', 'error', __('Neispravni linkovi u tekstu: :broken.', ['broken' => $broken]));
        }

        $score = max(0, 100 - array_sum(array_map(fn ($i) => self::PENALTY[$i['level']], $issues)));

        return ['score' => $score, 'issues' => $issues, 'word_count' => $wc, 'internal_links' => $internal];
    }

    public function audit(Model $m, string $loc): SeoAudit
    {
        $r = $this->analyze($m, $loc);

        return SeoAudit::updateOrCreate(
            ['auditable_type' => $m->getMorphClass(), 'auditable_id' => $m->getKey(), 'locale' => $loc],
            $r + ['checked_at' => now()],
        );
    }

    /** Audits all published content and removes audits of content that is no longer published. */
    public function auditAll(): int
    {
        $before = SeoAudit::pluck('id')->all();
        $seen = [];
        foreach (ContentSource::each() as [$m, $loc]) {
            $seen[] = $this->audit($m, $loc)->id;
        }
        foreach (array_chunk(array_diff($before, $seen), 500) as $gone) {
            SeoAudit::whereIn('id', $gone)->delete();
        }

        return count($seen);
    }
}
