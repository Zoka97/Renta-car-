<?php

namespace App\Services;

use Illuminate\Support\Str;

/** Profanity and spam heuristics for listener-submitted content. */
class ContentFilter
{
    public function words(): array
    {
        $list = setting('moderation.bad_words', '');
        $words = is_array($list) ? $list : preg_split('/[\r\n,]+/', (string) $list);

        return array_values(array_filter(array_map(fn ($w) => trim(Str::lower($w)), $words)));
    }

    private function normalize(string $text): string
    {
        $t = Str::lower(Str::ascii(str_replace(['đ', 'Đ'], 'dj', $text)));
        // basic leetspeak folding
        $t = strtr($t, ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't', '@' => 'a', '$' => 's']);

        return $t;
    }

    /** Returns the first matched bad word or null. */
    public function findProfanity(string ...$texts): ?string
    {
        $words = $this->words();
        if (! $words) {
            return null;
        }
        $hay = $this->normalize(implode(' ', $texts));
        foreach ($words as $w) {
            $nw = $this->normalize($w);
            if ($nw !== '' && preg_match('/(^|[^a-z0-9])'.preg_quote($nw, '/').'([^a-z0-9]|$)/u', $hay)) {
                return $w;
            }
        }

        return null;
    }

    /** Masks bad words with asterisks (used when the "mask" policy is active). */
    public function mask(string $text): string
    {
        foreach ($this->words() as $w) {
            $text = preg_replace('/\b'.preg_quote($w, '/').'\b/iu', str_repeat('*', mb_strlen($w)), $text);
        }

        return $text;
    }

    /** Returns a spam reason or null. */
    public function spamReason(string ...$texts): ?string
    {
        $text = implode(' ', $texts);
        $links = preg_match_all('~(https?://|www\.)~i', $text);
        if ($links > (int) setting('moderation.max_links', 1)) {
            return 'Previše linkova';
        }
        if (preg_match('/(.)\1{9,}/u', $text)) {
            return 'Ponavljanje karaktera';
        }
        $letters = preg_replace('/[^\p{L}]/u', '', $text);
        if (mb_strlen($letters) > 20 && mb_strtoupper($letters) === $letters) {
            return 'Ceo tekst velikim slovima';
        }
        foreach (['viagra', 'casino', 'crypto', 'bitcoin', 'loan', 'porn', 'xxx', 'seo service'] as $kw) {
            if (str_contains(Str::lower($text), $kw)) {
                return 'Spam ključna reč';
            }
        }

        return null;
    }
}
