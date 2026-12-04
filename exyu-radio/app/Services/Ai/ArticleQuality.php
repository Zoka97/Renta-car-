<?php

namespace App\Services\Ai;

use App\Models\AiAgent;
use App\Models\AiDraft;
use App\Models\AiTopic;
use App\Models\Article;
use Illuminate\Support\Str;

/**
 * Quality control for AI journalist articles (2.4.1). Runs on the CURRENT article in the CMS, so an
 * editor's changes are checked too. Every check is pass / warn / fail; nothing here calls the AI –
 * the AI fact and language check is stored on the draft by the journalist and only evaluated here.
 *
 * Checks: duplicates and similarity, copying from sources, source reliability, facts, language,
 * SEO fields and photo usage rights.
 */
class ArticleQuality
{
    public const CHECKS = [
        'duplicates' => 'Duplikati i sličnost',
        'originality' => 'Originalnost (bez kopiranja izvora)',
        'sources' => 'Pouzdanost izvora',
        'facts' => 'Tačnost osnovnih činjenica',
        'language' => 'Jezik i pravopis',
        'seo' => 'SEO polja',
        'photo' => 'Fotografija i prava korišćenja',
    ];

    /** Message stored for display: Serbian template + parameters, translated with __() on display. */
    private static function m(string $template, array $params = []): array
    {
        return ['t' => $template, 'p' => $params];
    }

    public function run(AiDraft $draft, AiAgent $agent): array
    {
        $article = $draft->article();
        $checks = [];
        $add = function (string $key, string $state, array ...$details) use (&$checks) {
            $checks[] = ['key' => $key, 'state' => $state, 'details' => $details];
        };

        if (! $article) {
            $add('duplicates', 'fail', self::m(__('Članak u CMS-u ne postoji (obrisan je).', [], 'sr')));

            return ['checks' => $checks, 'at' => now()->toIso8601String()];
        }

        // 1. Duplicates and similarity with existing articles (title key + 5-word shingles of the Serbian text).
        $limit = max(5, min(95, (int) $agent->cfg('similarity_limit', 35)));
        $body = $this->plain((string) $article->t('body', 'sr'));
        $mine = $this->shingles($body, 5);
        $titleKey = AiTopic::keyFor((string) $article->t('title', 'sr'));
        $best = ['pct' => 0, 'title' => null];
        $sameTitle = null;
        Article::whereKeyNot($article->id)->latest('id')->limit(400)->get(['id', 'title', 'body'])->each(function ($o) use ($mine, $titleKey, &$best, &$sameTitle) {
            similar_text(AiTopic::keyFor((string) $o->t('title', 'sr')), $titleKey, $tp);
            if ($tp >= 90 && $titleKey !== '') {
                $sameTitle = (string) $o->t('title', 'sr');
            }
            $pct = $this->overlap($mine, $this->shingles($this->plain((string) $o->t('body', 'sr')), 5));
            if ($pct > $best['pct']) {
                $best = ['pct' => $pct, 'title' => (string) $o->t('title', 'sr')];
            }
        });
        $state = $sameTitle || $best['pct'] > $limit ? 'fail' : ($best['pct'] > $limit * 0.6 ? 'warn' : 'pass');
        $d = [self::m(__('Najveća sličnost teksta: :pct% (granica :limit%).', [], 'sr'), ['pct' => $best['pct'], 'limit' => $limit])];
        if ($best['title'] && $best['pct'] > 0) {
            $d[] = self::m(__('Najsličniji članak: „:title“.', [], 'sr'), ['title' => Str::limit($best['title'], 90)]);
        }
        if ($sameTitle) {
            $d[] = self::m(__('Postoji članak sa istim ili gotovo istim naslovom: „:title“.', [], 'sr'), ['title' => Str::limit($sameTitle, 90)]);
        }
        $add('duplicates', $state, ...$d);

        // 2. Originality: no long passages taken from the source excerpts the web search returned.
        $copied = [];
        foreach ((array) $draft->sources as $s) {
            $snip = $this->shingles($this->plain((string) ($s['cited'] ?? '')), 8);
            if (count($snip) >= 3) {
                $bodyEn = $this->shingles($this->plain((string) $article->t('body', 'en')), 8);
                $hit = max($this->overlapOf($snip, $mine8 ??= $this->shingles($body, 8)), $this->overlapOf($snip, $bodyEn));
                if ($hit >= 30) {
                    $copied[] = parse_url((string) $s['url'], PHP_URL_HOST);
                }
            }
        }
        $add('originality', $copied ? 'fail' : 'pass', $copied
            ? self::m(__('Delovi teksta se poklapaju sa izvorom: :hosts. Preformulišite ih.', [], 'sr'), ['hosts' => implode(', ', array_unique($copied))])
            : self::m(__('Nema dužih poklapanja sa izvodima iz izvora koje je vratila pretraga.', [], 'sr')));

        // 3. Source reliability: distinct used domains, trusted and blocked lists.
        $trusted = $this->lines((string) $agent->cfg('trusted_domains', ''));
        $blocked = $this->lines((string) $agent->cfg('blocked_domains', ''));
        $used = collect((array) $draft->sources)->where('used', true)->map(fn ($s) => preg_replace('#^www\.#', '', (string) parse_url((string) $s['url'], PHP_URL_HOST)))->filter()->unique()->values();
        $isIn = fn (string $host, array $list) => collect($list)->contains(fn ($d) => $host === $d || str_ends_with($host, '.'.$d) || (! str_contains($d, '.') && str_contains($host, $d)));
        $bad = $used->filter(fn ($h) => $isIn($h, $blocked))->values();
        $good = $used->filter(fn ($h) => $isIn($h, $trusted))->values();
        $min = (int) $agent->cfg('min_sources', 3);
        $state = $bad->isNotEmpty() ? 'fail' : ($used->count() < $min ? 'fail' : ($good->isEmpty() ? 'warn' : 'pass'));
        $d = [self::m(__('Korišćeno izvora (različitih domena): :n, potrebno najmanje :min. Sa liste pouzdanih: :good.', [], 'sr'), ['n' => $used->count(), 'min' => $min, 'good' => $good->count()])];
        if ($bad->isNotEmpty()) {
            $d[] = self::m(__('Izvori sa liste nepouzdanih: :hosts.', [], 'sr'), ['hosts' => $bad->implode(', ')]);
        }
        $add('sources', $state, ...$d);

        // 4. Facts: every claim tied to a real source, plus the AI second-pass check (with web search).
        $claims = collect((array) $draft->claims);
        $unverified = $claims->where('verified', false)->count();
        $fc = (array) data_get($draft->quality, 'fact_check', []);
        $contradicted = collect((array) ($fc['claims'] ?? []))->where('status', 'contradicted');
        $unclear = collect((array) ($fc['claims'] ?? []))->where('status', 'unclear')->count();
        $state = $contradicted->isNotEmpty() || ! $claims->count() ? 'fail' : ($unverified || $unclear || empty($fc['done']) ? 'warn' : 'pass');
        $d = [self::m(__('Tvrdnji: :n, sa potvrđenim izvorom: :ok.', [], 'sr'), ['n' => $claims->count(), 'ok' => $claims->count() - $unverified])];
        if (empty($fc['done'])) {
            $d[] = self::m(__('Druga provera činjenica nije urađena (isključena ili nije uspela).', [], 'sr'));
        } else {
            $d[] = self::m(__('Druga provera: osporeno :c, nejasno :u.', [], 'sr'), ['c' => $contradicted->count(), 'u' => $unclear]);
        }
        foreach ($contradicted->take(5) as $c) {
            $d[] = self::m(__('Osporeno: :text', [], 'sr'), ['text' => Str::limit((string) ($c['text'] ?? '').' – '.(string) ($c['note'] ?? ''), 220)]);
        }
        if (str_contains((string) $draft->uncertain, 'navodnicima')) {
            $d[] = self::m(__('Tekst ima deo pod navodnicima – proverite da nije izmišljen citat.', [], 'sr'));
            $state = $state === 'pass' ? 'warn' : $state;
        }
        $add('facts', $state, ...$d);

        // 5. Language: both versions present and long enough, Serbian in Latin script, AI language review.
        $d = [];
        $state = 'pass';
        foreach (['sr', 'en'] as $loc) {
            $words = str_word_count(Str::ascii($this->plain((string) $article->t('body', $loc))));
            if ($words < 150) {
                $state = 'fail';
                $d[] = self::m(__(':loc verzija je prazna ili prekratka (:n reči).', [], 'sr'), ['loc' => strtoupper($loc), 'n' => $words]);
            } elseif ($words < 400) {
                $state = $state === 'fail' ? 'fail' : 'warn';
                $d[] = self::m(__(':loc verzija ima samo :n reči.', [], 'sr'), ['loc' => strtoupper($loc), 'n' => $words]);
            }
        }
        if (preg_match('/\p{Cyrillic}/u', (string) $article->t('title', 'sr').' '.$this->plain((string) $article->t('body', 'sr')))) {
            $state = $state === 'fail' ? 'fail' : 'warn';
            $d[] = self::m(__('Srpska verzija sadrži ćirilicu – sajt koristi latinicu.', [], 'sr'));
        }
        foreach (['sr', 'en'] as $loc) {
            $issues = array_slice((array) data_get($fc, "language.$loc", []), 0, 6);
            if ($issues) {
                $state = $state === 'fail' ? 'fail' : 'warn';
                foreach ($issues as $i) {
                    $d[] = self::m(__(':loc: :issue', [], 'sr'), ['loc' => strtoupper($loc), 'issue' => Str::limit((string) $i, 200)]);
                }
            }
        }
        $add('language', $state, ...($d ?: [self::m(__('Nema uočenih jezičkih problema.', [], 'sr'))]));

        // 6. SEO fields.
        $d = [];
        $state = 'pass';
        $article->load('seo', 'categories');
        foreach (['sr', 'en'] as $loc) {
            $seo = $article->seo->firstWhere('locale', $loc);
            $t = mb_strlen((string) ($seo?->title ?: ''));
            $ds = mb_strlen((string) ($seo?->description ?: ''));
            $slug = (string) $article->t('slug', $loc);
            if (! $t || ! $ds || ! $slug) {
                $state = 'fail';
                $d[] = self::m(__(':loc: nedostaje SEO naslov, meta opis ili URL slug.', [], 'sr'), ['loc' => strtoupper($loc)]);

                continue;
            }
            if ($t > 65 || $t < 20 || $ds > 165 || $ds < 70) {
                $state = $state === 'fail' ? 'fail' : 'warn';
                $d[] = self::m(__(':loc: SEO naslov :t znakova (preporuka 20–65), meta opis :d znakova (preporuka 70–165).', [], 'sr'), ['loc' => strtoupper($loc), 't' => $t, 'd' => $ds]);
            }
            if (! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
                $state = 'fail';
                $d[] = self::m(__(':loc: URL slug nije ispravan.', [], 'sr'), ['loc' => strtoupper($loc)]);
            }
            if (! $seo?->focus_keyword) {
                $state = $state === 'fail' ? 'fail' : 'warn';
                $d[] = self::m(__(':loc: nema ključne reči.', [], 'sr'), ['loc' => strtoupper($loc)]);
            }
        }
        if ($article->categories->isEmpty()) {
            $state = $state === 'fail' ? 'fail' : 'warn';
            $d[] = self::m(__('Članak nema kategoriju.', [], 'sr'));
        }
        $add('seo', $state, ...($d ?: [self::m(__('SEO naslov, meta opis, slug, ključna reč i kategorija su popunjeni.', [], 'sr'))]));

        // 7. Photo and usage rights – the AI never downloads photos, it only suggests what to look for.
        $cover = $article->cover;
        if (! $cover) {
            $add('photo', 'warn', self::m(__('Nema naslovne fotografije. Dodajte fotografiju iz Media Library sa potvrđenim pravima korišćenja.', [], 'sr')));
        } elseif (! $cover->hasUsageRights()) {
            $add('photo', 'fail', self::m(__('Prava korišćenja naslovne fotografije nisu potvrđena (Media Library › Prava korišćenja).', [], 'sr')));
        } else {
            $alt = (array) $cover->alt;
            $add('photo', empty($alt['sr']) ? 'warn' : 'pass', self::m(__('Fotografija: :license:credit.', [], 'sr'), ['license' => \App\Models\Media::LICENSES[$cover->license] ?? $cover->license, 'credit' => $cover->credit ? ' – '.$cover->credit : '']),
                ...(empty($alt['sr']) ? [self::m(__('Fotografija nema alt tekst.', [], 'sr'))] : []));
        }

        return ['checks' => $checks, 'fact_check' => $fc, 'at' => now()->toIso8601String()];
    }

    /** True when every check passes; a missing photo is tolerated only if the rules allow it. */
    public static function readyForAutoPublish(array $quality, bool $allowNoPhoto): bool
    {
        foreach ((array) ($quality['checks'] ?? []) as $c) {
            if ($c['state'] === 'pass') {
                continue;
            }
            if ($c['key'] === 'photo' && $c['state'] === 'warn' && $allowNoPhoto) {
                continue;
            }

            return false;
        }

        return ! empty($quality['checks']);
    }

    private function plain(string $html): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES)));
    }

    private function lines(string $text): array
    {
        return array_values(array_filter(array_map(fn ($l) => Str::lower(trim(preg_replace('#^https?://(www\.)?#', '', trim($l)), '/ ')), preg_split('/[\r\n,]+/', $text))));
    }

    /** @return array<string,true> */
    private function shingles(string $text, int $n): array
    {
        $w = preg_split('/\s+/u', trim(preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', mb_strtolower($text))), -1, PREG_SPLIT_NO_EMPTY);
        $out = [];
        for ($i = 0; $i + $n <= count($w); $i++) {
            $out[implode(' ', array_slice($w, $i, $n))] = true;
        }

        return $out;
    }

    /** Jaccard-style overlap in % relative to the smaller text. */
    private function overlap(array $a, array $b): int
    {
        if (! $a || ! $b) {
            return 0;
        }

        return (int) round(count(array_intersect_key($a, $b)) / min(count($a), count($b)) * 100);
    }

    /** % of $part's shingles found in $whole. */
    private function overlapOf(array $part, array $whole): int
    {
        return $part && $whole ? (int) round(count(array_intersect_key($part, $whole)) / count($part) * 100) : 0;
    }
}
