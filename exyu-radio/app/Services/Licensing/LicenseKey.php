<?php

namespace App\Services\Licensing;

/**
 * Licence keys: EXYU-<year>-XXXX-XXXX-XXXX.
 * 11 random characters from a 32-character alphabet without ambiguous letters (0/O, 1/I/L)
 * and a 12th check character, so a mistyped key is rejected before any lookup.
 */
class LicenseKey
{
    private const CHARS = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public static function generate(?int $year = null): string
    {
        $body = '';
        for ($i = 0; $i < 11; $i++) {
            $body .= self::CHARS[random_int(0, strlen(self::CHARS) - 1)];
        }
        $year ??= (int) date('Y');
        $body .= self::check($year.$body);

        return 'EXYU-'.$year.'-'.implode('-', str_split($body, 4));
    }

    public static function normalize(string $key): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', trim($key)));
    }

    public static function isValid(string $key): bool
    {
        $key = self::normalize($key);
        if (! preg_match('/^EXYU-(\d{4})-([A-Z2-9]{4})-([A-Z2-9]{4})-([A-Z2-9]{4})$/', $key, $m)) {
            return false;
        }
        $body = $m[2].$m[3].$m[4];
        foreach (str_split($body) as $c) {
            if (! str_contains(self::CHARS, $c)) {
                return false;
            }
        }

        return self::check($m[1].substr($body, 0, 11)) === $body[11];
    }

    public static function hash(string $key): string
    {
        return hash_hmac('sha256', self::normalize($key), 'exyu-license');
    }

    public static function hint(string $key): string
    {
        return substr(self::normalize($key), -4);
    }

    private static function check(string $s): string
    {
        $sum = 0;
        foreach (str_split($s) as $i => $c) {
            $sum += ($i + 1) * ord($c);
        }

        return self::CHARS[$sum % strlen(self::CHARS)];
    }
}
