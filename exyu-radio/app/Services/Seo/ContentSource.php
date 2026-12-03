<?php

namespace App\Services\Seo;

use App\Models\Article;
use App\Models\Page;
use Illuminate\Database\Eloquent\Model;

/** Published articles and pages per locale, with their HTML and plain text – the input of every SEO check. */
class ContentSource
{
    public const TYPES = ['article' => Article::class, 'page' => Page::class];

    public static function typeOf(Model $m): string
    {
        return $m instanceof Article ? 'article' : 'page';
    }

    /** Locales in which the item is actually published (default locale always, others only when the translation is published). */
    public static function locales(Model $m): array
    {
        return array_values(array_filter(locales(), fn ($loc) => $loc === config('exyu.default_locale') || ($m->translation_status[$loc] ?? null) === 'published'));
    }

    /** @return iterable<array{0: Model, 1: string}> */
    public static function each(?string $type = null): iterable
    {
        foreach (self::TYPES as $t => $class) {
            if ($type && $type !== $t) {
                continue;
            }
            foreach ($class::query()->where('status', 'published')->with('seo')->lazyById(200) as $m) {
                foreach (self::locales($m) as $loc) {
                    yield [$m, $loc];
                }
            }
        }
    }

    public static function title(Model $m, string $loc): string
    {
        return (string) $m->t('title', $loc);
    }

    public static function html(Model $m, string $loc): string
    {
        if ($m instanceof Article) {
            return (string) $m->t('body', $loc, false);
        }
        $out = [];
        $walk = function ($v, $key = null) use (&$walk, &$out) {
            if (is_array($v)) {
                foreach ($v as $k => $x) {
                    $walk($x, $k);
                }
            } elseif (is_string($v) && ! in_array($key, ['type', 'style', 'align', 'provider', 'layout', 'size', 'variant', 'color'], true) && ! preg_match('/^[a-z_]+$/', $v)) {
                $out[] = in_array($key, ['url', 'href', 'link'], true) ? '<a href="'.e($v).'">'.e($v).'</a>' : $v;
            }
        };
        $walk((array) $m->t('blocks', $loc, false));

        return implode("\n", $out);
    }

    public static function text(string $html): string
    {
        $html = preg_replace('#<(script|style)[^>]*>.*?</\1>#si', ' ', $html);
        $html = preg_replace('#</(p|h[1-6]|li|div|blockquote|br)>#i', "$0\n", $html);

        return trim(preg_replace('/[ \t]+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    public static function words(string $text): array
    {
        return preg_split('/[^\p{L}\p{N}\'’-]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY);
    }

    /** @return array<int,array{href:string,text:string}> */
    public static function links(string $html): array
    {
        preg_match_all('#<a\s[^>]*href\s*=\s*(["\'])(.*?)\1[^>]*>(.*?)</a>#si', $html, $m, PREG_SET_ORDER);

        return array_map(fn ($x) => ['href' => html_entity_decode(trim($x[2]), ENT_QUOTES | ENT_HTML5), 'text' => trim(strip_tags($x[3]))], $m);
    }

    public static function isInternal(string $href): bool
    {
        if (str_starts_with($href, '/') && ! str_starts_with($href, '//')) {
            return true;
        }
        $host = parse_url($href, PHP_URL_HOST);

        return $host && strcasecmp($host, (string) parse_url(config('app.url'), PHP_URL_HOST)) === 0;
    }
}
