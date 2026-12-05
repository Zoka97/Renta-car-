<?php

namespace App\Support;

use App\Services\HtmlSanitizer;

/** Validates and cleans page-builder blocks coming from the admin editor. */
class BlockSanitizer
{
    public static function clean(mixed $byLocale, bool $allowHtml, array $old = []): array
    {
        $byLocale = is_string($byLocale) ? json_decode($byLocale, true) : $byLocale;
        $types = array_keys(config('exyu.page_block_types'));
        $san = app(HtmlSanitizer::class);
        $out = [];
        foreach (locales() as $loc) {
            $list = [];
            foreach (array_slice((array) ($byLocale[$loc] ?? []), 0, 200) as $b) {
                $type = $b['type'] ?? null;
                if (! in_array($type, $types, true)) {
                    continue;
                }
                $d = (array) ($b['data'] ?? []);
                $str = fn ($k, $max = 500) => mb_substr(trim((string) ($d[$k] ?? '')), 0, $max);
                $int = fn ($k, $min, $max, $def) => max($min, min($max, (int) ($d[$k] ?? $def) ?: $def));
                $data = match ($type) {
                    'heading' => ['text' => $str('text'), 'level' => in_array($d['level'] ?? 'h2', ['h2', 'h3', 'h4'], true) ? ($d['level'] ?? 'h2') : 'h2', 'anchor' => exyu_slug($str('anchor', 80))],
                    'text' => ['html' => $san->clean((string) ($d['html'] ?? ''))],
                    'columns' => ['left' => $san->clean((string) ($d['left'] ?? '')), 'right' => $san->clean((string) ($d['right'] ?? ''))],
                    'image' => ['media_id' => (int) ($d['media_id'] ?? 0) ?: null, 'caption' => $str('caption'), 'alt' => $str('alt', 255), 'link' => self::safeUrl($d['link'] ?? '')],
                    'gallery' => ['gallery_id' => (int) ($d['gallery_id'] ?? 0) ?: null],
                    'quote' => ['text' => $str('text', 2000), 'author' => $str('author', 200)],
                    'button' => ['label' => $str('label', 100), 'url' => self::safeUrl($d['url'] ?? ''), 'style' => in_array($d['style'] ?? '', ['accent', 'ghost'], true) ? $d['style'] : 'accent', 'align' => in_array($d['align'] ?? '', ['left', 'center', 'right'], true) ? $d['align'] : 'left'],
                    'embed' => ['url' => \App\Services\Embed::toEmbedUrl($str('url')) ? $str('url') : '', 'title' => $str('title', 200)],
                    'articles' => ['title' => $str('title', 200), 'count' => $int('count', 1, 24, 3), 'category_id' => (int) ($d['category_id'] ?? 0) ?: null],
                    'chart' => ['count' => $int('count', 3, 50, 10)],
                    'legal_document' => ['document' => array_key_exists($d['document'] ?? '', \App\Services\Legal\LegalPages::DOCS) ? $d['document'] : 'privacy'],
                    'ad' => ['placement' => preg_replace('/[^a-z0-9_-]/', '', $str('placement', 40)) ?: 'article'],
                    'html' => $allowHtml ? ['html' => mb_substr((string) ($d['html'] ?? ''), 0, 100000)]
                        : (collect($old[$loc] ?? [])->where('type', 'html')->firstWhere('id', $b['id'] ?? '')['data'] ?? null),
                    default => [],
                };
                if ($data === null) {
                    continue; // html block dropped for users without permission
                }
                $list[] = ['id' => preg_replace('/[^a-z0-9]/i', '', (string) ($b['id'] ?? '')) ?: bin2hex(random_bytes(6)), 'type' => $type, 'data' => $data];
            }
            $out[$loc] = $list;
        }

        return $out;
    }

    public static function safeUrl(?string $url): string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return '';
        }
        if (str_starts_with($url, '/') && ! str_starts_with($url, '//') || str_starts_with($url, '#')) {
            return mb_substr($url, 0, 500);
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https', 'mailto', 'tel'], true) ? mb_substr($url, 0, 500) : '';
    }

    /** Add media previews so the editor can show thumbnails. */
    public static function forEditor(array $byLocale): array
    {
        foreach ($byLocale as $loc => $list) {
            foreach ((array) $list as $i => $b) {
                if (($b['type'] ?? '') === 'image' && ! empty($b['data']['media_id'])) {
                    $byLocale[$loc][$i]['data']['media'] = \App\Models\Media::find($b['data']['media_id'])?->toPickerArray();
                }
            }
        }

        return $byLocale;
    }
}
