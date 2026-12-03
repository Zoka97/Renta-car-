<?php

namespace App\Support;

/**
 * Texts saved in the database (notifications, monitoring results, licence events…) are written in the
 * source language (Serbian). When the admin is shown in another language they are translated on display:
 * an exact match in the translation files, or a match against a translated template with :placeholders
 * (e.g. "Grešaka u poslednja 24 h: 117." ← "Grešaka u poslednja 24 h: :n."). Unknown texts stay as saved.
 */
class StoredText
{
    /** @var array<string, array<int, array{0:string,1:string}>> */
    private static array $patterns = [];

    public static function translate(?string $text): string
    {
        $text = (string) $text;
        $locale = app()->getLocale();
        if ($text === '' || $locale === 'sr') {
            return $text;
        }
        $direct = __($text);
        if ($direct !== $text) {
            return $direct;
        }
        foreach (self::patterns($locale) as [$regex, $key]) {
            if (preg_match($regex, $text, $m)) {
                $params = array_map(fn ($v) => __($v), array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY));

                return __($key, $params);
            }
        }

        return $text;
    }

    private static function patterns(string $locale): array
    {
        if (isset(self::$patterns[$locale])) {
            return self::$patterns[$locale];
        }
        $file = lang_path("admin/$locale.json");
        $keys = is_file($file) ? array_keys(json_decode((string) file_get_contents($file), true) ?: []) : [];
        $out = [];
        foreach ($keys as $key) {
            if (! preg_match('/:[a-z_][a-z0-9_]*/', $key) || mb_strlen(preg_replace('/:[a-z_][a-z0-9_]*/', '', $key)) < 4) {
                continue;
            }
            $parts = preg_split('/(:[a-z_][a-z0-9_]*)/', $key, -1, PREG_SPLIT_DELIM_CAPTURE);
            $re = '';
            $seen = [];
            foreach ($parts as $p) {
                if (preg_match('/^:([a-z_][a-z0-9_]*)$/', $p, $mm)) {
                    $re .= isset($seen[$mm[1]]) ? '.+?' : '(?<'.$mm[1].'>.+?)';
                    $seen[$mm[1]] = true;
                } else {
                    $re .= preg_quote($p, '/');
                }
            }
            $out[] = ['/^'.$re.'$/su', $key];
        }
        // Longer (more specific) templates first.
        usort($out, fn ($a, $b) => strlen($b[1]) <=> strlen($a[1]));

        return self::$patterns[$locale] = $out;
    }
}
