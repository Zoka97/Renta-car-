<?php

namespace App\Services\Ai;

use App\Models\AiAgent;
use App\Models\Article;
use App\Models\Media;
use App\Services\MediaService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Real photos for AI articles (2.6.0) – ONLY from sources that grant the right to use them:
 *  - the site's own Media Library (files whose usage rights the owner confirmed),
 *  - Wikimedia Commons (free licenses only),
 *  - Openverse (Creative Commons search, including Flickr CC photos; commercial use + modification allowed).
 * Licenses that forbid commercial use (NC) or changes (ND) are never used.
 *
 * Every candidate is looked at by the AI (vision) before it is used: a photo is accepted only when the
 * model can see that it really shows the subject. When nothing fits, no photo is used – never a wrong one.
 * Imported photos are stored like uploads (re-encoded with GD, WebP variants) with the license,
 * the author credit and the source page.
 */
class PhotoFinder
{
    public const SOURCES = ['library' => 'Media Library (vaše fotografije sa potvrđenim pravima)', 'commons' => 'Wikimedia Commons', 'openverse' => 'Openverse (Creative Commons, uključujući Flickr)'];

    public const FOLDER = 'ai-foto';

    public function __construct(private MediaService $media) {}

    public static function enabledSources(): array
    {
        $s = setting('ai.photo_sources');
        $s = is_array($s) ? $s : (is_string($s) && $s !== '' ? (json_decode($s, true) ?: explode(',', $s)) : array_keys(self::SOURCES));

        return array_values(array_intersect(array_keys(self::SOURCES), $s));
    }

    // ------------------------------------------------------------------ licenses

    /** Normalised license or null when the license does not allow use on a commercial site with changes (resizing). */
    public static function license(string $name, ?string $version = null): ?array
    {
        $n = Str::lower(trim(str_replace(['_', '–'], ['-', '-'], $name)));
        if ($n === '' || preg_match('/(^|[\s-])(nc|nd)([\s-]|$)|non-?commercial|no-?deriv|fair use|all rights reserved|copyright/', $n)) {
            return null;
        }
        if (preg_match('/^(cc0|cc-zero|pdm|public domain|pd\b|pd-|no restrictions|cc pdm)/', $n)) {
            return ['key' => 'public_domain', 'label' => str_starts_with($n, 'cc0') ? 'CC0' : 'Public domain'];
        }
        if (preg_match('/^(cc[\s-])?by(-sa)?([\s-]?[0-9.]+)?$/', $n, $m) || preg_match('/^cc[\s-]by(-sa)?[\s-]?[0-9.]*/', $n, $m)) {
            $sa = str_contains($n, 'sa');
            $ver = $version ?: (preg_match('/([0-9]\.[0-9])/', $n, $v) ? $v[1] : '');

            return ['key' => 'cc', 'label' => trim('CC BY'.($sa ? '-SA' : '').' '.$ver)];
        }

        return null;
    }

    // ------------------------------------------------------------------ search

    /**
     * Candidates for one search query, in order of preference (library first).
     *
     * @return array<int, array{source:string,title:string,thumb:string,full:string,page:string,license:string,license_key:string,author:string,width:int,height:int,media_id:?int}>
     */
    public function search(string $query, int $limit = 6, array $exclude = []): array
    {
        $query = trim(Str::limit(strip_tags($query), 120, ''));
        if ($query === '') {
            return [];
        }
        $out = [];
        foreach (self::enabledSources() as $src) {
            try {
                $found = match ($src) {
                    'library' => $this->library($query),
                    'commons' => $this->commons($query),
                    'openverse' => $this->openverse($query),
                };
            } catch (\Throwable $e) {
                Log::info('PhotoFinder '.$src.': '.Str::limit($e->getMessage(), 200));
                $found = [];
            }
            foreach ($found as $c) {
                $key = $c['media_id'] ? 'm'.$c['media_id'] : $c['page'];
                if (! in_array($key, $exclude, true) && ! isset($out[$key])) {
                    $out[$key] = $c;
                }
            }
            if (count($out) >= $limit) {
                break;
            }
        }

        return array_slice(array_values($out), 0, $limit);
    }

    private function library(string $query): array
    {
        $words = array_values(array_filter(preg_split('/\s+/u', Str::lower(Str::ascii($query))), fn ($w) => mb_strlen($w) >= 3 && ! ctype_digit($w)));
        if (! $words) {
            return [];
        }

        return Media::where('mime_type', 'like', 'image/%')->where('rights_confirmed', true)->whereIn('license', ['own', 'licensed', 'press', 'cc', 'public_domain'])
            ->latest('id')->limit(500)->get()
            ->filter(function (Media $m) use ($words) {
                $hay = Str::lower(Str::ascii(implode(' ', array_merge((array) $m->alt, (array) $m->title, (array) $m->caption, [$m->original_name]))));
                foreach ($words as $w) {
                    if (! str_contains($hay, $w)) {
                        return false;
                    }
                }

                return true;
            })
            ->take(3)
            ->map(fn (Media $m) => ['source' => 'library', 'title' => (string) ($m->t('title', 'sr') ?: $m->original_name), 'thumb' => '', 'full' => '', 'page' => (string) $m->source_url,
                'license' => Media::LICENSES[$m->license] ?? $m->license, 'license_key' => $m->license, 'author' => (string) $m->credit, 'width' => (int) $m->width, 'height' => (int) $m->height, 'media_id' => $m->id])
            ->values()->all();
    }

    /**
     * 2.7.0 – photos we may NOT copy (license forbids commercial use or changes, or no license is stated):
     * only the page link, author and license are returned, so they can be stored as a reference (MediaReference).
     * Sources: Wikimedia Commons (restricted licenses) and the Internet Archive (images). Nothing is downloaded.
     */
    public function references(string $query, int $limit = 3): array
    {
        $query = trim(Str::limit(strip_tags($query), 120, ''));
        if ($query === '') {
            return [];
        }
        $out = [];
        try {
            $out = array_merge($out, $this->commons($query, true));
        } catch (\Throwable $e) {
            Log::info('PhotoFinder references commons: '.Str::limit($e->getMessage(), 200));
        }
        try {
            $res = $this->http()->get('https://archive.org/advancedsearch.php', [
                'q' => $query.' AND mediatype:(image)', 'fl' => ['identifier', 'title', 'creator', 'licenseurl', 'date'], 'rows' => 5, 'output' => 'json',
            ]);
            foreach ((array) $res->json('response.docs', []) as $d) {
                if (empty($d['identifier'])) {
                    continue;
                }
                $lic = (string) ($d['licenseurl'] ?? '');
                $out[] = ['source' => 'archive', 'title' => Str::limit($this->plain(is_array($d['title'] ?? null) ? implode(' ', $d['title']) : (string) ($d['title'] ?? '')), 250, ''),
                    'page' => 'https://archive.org/details/'.rawurlencode((string) $d['identifier']), 'author' => Str::limit($this->plain(is_array($d['creator'] ?? null) ? implode(', ', $d['creator']) : (string) ($d['creator'] ?? '')), 250, ''),
                    'license' => $lic !== '' ? Str::limit($lic, 120, '') : null, 'rights' => $lic !== '' && self::license(preg_replace('~^https?://creativecommons\.org/(licenses|publicdomain)/~', '', $lic)) ? 'clear' : ($lic !== '' ? 'restricted' : 'unclear'),
                    'description' => Str::limit((string) ($d['date'] ?? ''), 60, '')];
            }
        } catch (\Throwable $e) {
            Log::info('PhotoFinder references archive: '.Str::limit($e->getMessage(), 200));
        }

        return array_slice($out, 0, $limit);
    }

    private function commons(string $query, bool $restricted = false): array
    {
        $res = $this->http()->get('https://commons.wikimedia.org/w/api.php', [
            'action' => 'query', 'format' => 'json', 'formatversion' => 2, 'generator' => 'search', 'gsrsearch' => $query.' filetype:bitmap',
            'gsrnamespace' => 6, 'gsrlimit' => 10, 'prop' => 'imageinfo', 'iiprop' => 'url|size|mime|extmetadata', 'iiurlwidth' => 1600,
            'iiextmetadatafilter' => 'LicenseShortName|Artist|ObjectName|ImageDescription',
        ]);
        $out = [];
        foreach ((array) $res->json('query.pages', []) as $p) {
            $ii = $p['imageinfo'][0] ?? null;
            if (! $ii || ! in_array($ii['mime'] ?? '', ['image/jpeg', 'image/png', 'image/webp'], true) || (int) ($ii['width'] ?? 0) < 500) {
                continue;
            }
            $meta = (array) ($ii['extmetadata'] ?? []);
            $lic = self::license((string) data_get($meta, 'LicenseShortName.value', ''));
            if ($restricted) {
                if (! $lic) { // only the files we may NOT use – as a link, never a copy
                    $out[] = ['source' => 'commons', 'title' => preg_replace('/^File:|\.\w+$/', '', (string) ($p['title'] ?? '')), 'page' => (string) ($ii['descriptionurl'] ?? ''),
                        'author' => Str::limit($this->plain((string) data_get($meta, 'Artist.value', '')), 250, ''), 'license' => Str::limit((string) data_get($meta, 'LicenseShortName.value', ''), 120, '') ?: null,
                        'rights' => data_get($meta, 'LicenseShortName.value') ? 'restricted' : 'unclear', 'description' => Str::limit($this->plain((string) data_get($meta, 'ImageDescription.value', '')), 300, '')];
                }

                continue;
            }
            if (! $lic) {
                continue;
            }
            $author = $this->plain((string) data_get($meta, 'Artist.value', '')) ?: 'Wikimedia Commons';
            $out[] = ['source' => 'commons', 'title' => $this->plain((string) data_get($meta, 'ObjectName.value', '')) ?: preg_replace('/^File:|\.\w+$/', '', (string) ($p['title'] ?? '')),
                'description' => Str::limit($this->plain((string) data_get($meta, 'ImageDescription.value', '')), 300, ''),
                'thumb' => (string) ($ii['thumburl'] ?? $ii['url']), 'full' => (string) ($ii['thumburl'] ?? $ii['url']), 'page' => (string) ($ii['descriptionurl'] ?? ''),
                'license' => $lic['label'], 'license_key' => $lic['key'], 'author' => Str::limit($author, 120, ''),
                'width' => (int) ($ii['thumbwidth'] ?? $ii['width']), 'height' => (int) ($ii['thumbheight'] ?? $ii['height']), 'media_id' => null];
        }

        return $out;
    }

    private function openverse(string $query): array
    {
        $res = $this->http()->get('https://api.openverse.org/v1/images/', [
            'q' => $query, 'license_type' => 'commercial,modification', 'page_size' => 10, 'mature' => 'false',
        ]);
        $out = [];
        foreach ((array) $res->json('results', []) as $r) {
            $lic = self::license((string) ($r['license'] ?? ''), (string) ($r['license_version'] ?? ''));
            if (! $lic || empty($r['url']) || empty($r['foreign_landing_url']) || ((int) ($r['width'] ?? 0) && (int) $r['width'] < 500)) {
                continue;
            }
            $provider = (string) ($r['source'] ?? $r['provider'] ?? 'Openverse');
            $out[] = ['source' => 'openverse', 'title' => Str::limit((string) ($r['title'] ?? ''), 200, ''), 'description' => '',
                'thumb' => (string) ($r['thumbnail'] ?? $r['url']), 'full' => (string) $r['url'], 'page' => (string) $r['foreign_landing_url'],
                'license' => $lic['label'], 'license_key' => $lic['key'], 'author' => Str::limit(trim((string) ($r['creator'] ?? '')) ?: ucfirst($provider), 120, ''),
                'provider' => $provider, 'width' => (int) ($r['width'] ?? 0), 'height' => (int) ($r['height'] ?? 0), 'media_id' => null];
        }

        return $out;
    }

    // ------------------------------------------------------------------ AI check + import

    /**
     * Finds photos for a plan written by the AI: [{subject, queries[], caption_sr, caption_en, role}].
     * Returns the chosen photos: [{media_id, role, caption_sr, caption_en}]. Never throws for missing photos;
     * only a "blocked" AI error (budget, kill switch) is passed on.
     */
    public function illustrate(array $plan, AiAgent $agent, callable $call, int $max = 4): array
    {
        $chosen = [];
        $used = [];
        $max = max(0, min(6, $max));
        $plan = collect($plan)->sortBy(fn ($p) => ($p['role'] ?? '') === 'cover' ? 0 : 1)->values()->all();
        foreach (array_slice($plan, 0, 6) as $p) {
            if (count($chosen) >= $max) {
                break;
            }
            $subject = Str::limit(strip_tags((string) ($p['subject'] ?? '')), 300, '');
            $queries = array_slice(array_filter(array_map(fn ($q) => trim(strip_tags((string) $q)), (array) ($p['queries'] ?? []))), 0, 3);
            if ($subject === '' || ! $queries) {
                continue;
            }
            $cands = [];
            foreach ($queries as $q) {
                $cands = array_merge($cands, $this->search($q, 6, array_merge($used, array_map(fn ($c) => $c['media_id'] ? 'm'.$c['media_id'] : $c['page'], $cands))));
                if (count($cands) >= 4) {
                    break;
                }
            }
            if (! $cands) {
                continue;
            }
            try {
                $pick = $this->verify(array_slice($cands, 0, 4), $subject, $agent, $call);
            } catch (AiException $e) {
                if ($e->kind === 'blocked') {
                    throw $e;
                }
                continue;
            }
            if (! $pick) {
                continue;
            }
            try {
                $media = $this->import($pick['candidate'], $pick['alt_sr'], $pick['alt_en']);
            } catch (\Throwable $e) {
                Log::info('PhotoFinder import: '.Str::limit($e->getMessage(), 200));
                continue;
            }
            $used[] = $pick['candidate']['media_id'] ? 'm'.$pick['candidate']['media_id'] : $pick['candidate']['page'];
            $role = $chosen ? 'inline' : 'cover'; // the plan lists the cover photo first
            $chosen[] = ['media_id' => $media->id, 'role' => $role, 'subject' => $subject,
                'caption_sr' => Str::limit(strip_tags((string) ($p['caption_sr'] ?? '')), 250, ''), 'caption_en' => Str::limit(strip_tags((string) ($p['caption_en'] ?? '')), 250, ''),
                'source' => $pick['candidate']['source'], 'confidence' => $pick['confidence']];
        }

        return $chosen;
    }

    /** The AI looks at the candidates and says which one (if any) really shows the subject. */
    public function verify(array $cands, string $subject, AiAgent $agent, callable $call): ?array
    {
        $images = [];
        $list = [];
        foreach ($cands as $c) {
            $data = $this->preview($c);
            if ($data === null) {
                continue;
            }
            $images[] = ['media_type' => 'image/jpeg', 'data' => base64_encode($data)];
            $list[] = $c;
        }
        if (! $images) {
            return null;
        }
        $titles = collect($list)->values()->map(fn ($c, $i) => ($i + 1).'. "'.$c['title'].'"'.(! empty($c['description']) ? ' – '.$c['description'] : '').' ('.$c['source'].')')->implode("\n");
        $schema = ['type' => 'object', 'additionalProperties' => false, 'required' => ['photos'], 'properties' => ['photos' => ['type' => 'array', 'items' => [
            'type' => 'object', 'additionalProperties' => false, 'required' => ['index', 'fits', 'confidence', 'alt_sr', 'alt_en'],
            'properties' => ['index' => ['type' => 'integer'], 'fits' => ['type' => 'boolean'], 'confidence' => ['type' => 'integer'], 'alt_sr' => ['type' => 'string'], 'alt_en' => ['type' => 'string']],
        ]]]];
        $res = $call(new AiRequest($agent->modelId(),
            'You are a careful photo editor of a music magazine. You accept a photo only when it really shows the requested subject. File titles and descriptions can be wrong or misleading: judge the image itself together with the title, and when you are not sure, the photo does not fit. Never accept a photo of a different person, band, place or event.',
            "Subject needed for the article: $subject\n\nThe ".count($images)." attached photos are numbered in order. Their titles/descriptions from the archive:\n$titles\n\n"
            .'For every photo: fits (true only if it clearly shows the subject or something directly part of it, e.g. the band on stage, the artist, the venue, the record), '
            .'confidence 0–100, and a short factual alt text in Serbian Latin script (alt_sr) and English (alt_en) describing what is visible. Do not name a person in the alt text unless the title confirms who it is.',
            1500, null, $schema, 'low', $images));
        $best = null;
        foreach ((array) ($res->json['photos'] ?? []) as $r) {
            $i = (int) ($r['index'] ?? 0) - 1;
            if (! isset($list[$i]) || empty($r['fits']) || (int) ($r['confidence'] ?? 0) < 70) {
                continue;
            }
            if (! $best || (int) $r['confidence'] > $best['confidence']) {
                $best = ['candidate' => $list[$i], 'confidence' => (int) $r['confidence'],
                    'alt_sr' => Str::limit(strip_tags((string) ($r['alt_sr'] ?? '')), 200, ''), 'alt_en' => Str::limit(strip_tags((string) ($r['alt_en'] ?? '')), 200, '')];
            }
        }

        return $best;
    }

    /** Small JPEG (max 768 px) for the AI to look at. */
    private function preview(array $c): ?string
    {
        if ($c['media_id']) {
            $m = Media::find($c['media_id']);
            $path = $m ? ($m->variants['medium'] ?? $m->variants['small'] ?? $m->path) : null;
            $bytes = $path && Storage::disk($m->disk)->exists($path) ? Storage::disk($m->disk)->get($path) : null;
        } else {
            $bytes = $this->download($c['thumb'], 8 * 1024 * 1024);
        }
        if (! $bytes || ! function_exists('imagecreatefromstring')) {
            return null;
        }
        $img = @imagecreatefromstring($bytes);
        if (! $img) {
            return null;
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $r = min(1, 768 / max($w, $h));
        $dst = imagecreatetruecolor(max(1, (int) ($w * $r)), max(1, (int) ($h * $r)));
        imagecopyresampled($dst, $img, 0, 0, 0, 0, imagesx($dst), imagesy($dst), $w, $h);
        ob_start();
        imagejpeg($dst, null, 80);

        return (string) ob_get_clean();
    }

    /** Library photos are used as they are; downloaded photos become Media records with license, credit and source page. */
    public function import(array $c, string $altSr = '', string $altEn = ''): Media
    {
        if ($c['media_id']) {
            return Media::findOrFail($c['media_id']);
        }
        if ($existing = Media::where('source_url', $c['page'])->where('rights_confirmed', true)->first()) {
            return $existing;
        }
        $bytes = $this->download($c['full'], (int) config('exyu.upload.max_kb', 8192) * 1024);
        if (! $bytes) {
            throw new \RuntimeException('Preuzimanje fotografije nije uspelo.');
        }
        $media = $this->media->storeFromString($bytes, Str::slug(Str::limit($c['title'] ?: 'foto', 50, '')) ?: 'foto', self::FOLDER);
        $site = $c['source'] === 'commons' ? 'Wikimedia Commons' : (($c['provider'] ?? '') && ($c['provider'] ?? '') !== 'openverse' ? ucfirst((string) $c['provider']).' / Openverse' : 'Openverse');
        $media->forceFill([
            'license' => $c['license_key'], 'rights_confirmed' => true, 'source_url' => Str::limit($c['page'], 500, ''),
            'credit' => Str::limit($c['author'].', '.$c['license'].' ('.$site.')', 255, ''),
            'title' => ['sr' => Str::limit($c['title'], 200, ''), 'en' => Str::limit($c['title'], 200, '')],
            'alt' => array_filter(['sr' => $altSr, 'en' => $altEn]) ?: null,
        ])->save();

        return $media;
    }

    // ------------------------------------------------------------------ articles

    /** Sets the cover and inserts the inline photos (figure + caption + credit) into every language version. */
    public function applyToArticle(Article $article, array $chosen): void
    {
        $cover = collect($chosen)->firstWhere('role', 'cover');
        $inline = collect($chosen)->where('role', 'inline')->values();
        $media = Media::whereIn('id', collect($chosen)->pluck('media_id'))->get()->keyBy('id');
        $body = (array) $article->body;
        foreach ($body as $loc => $html) {
            $figures = $inline->map(fn ($p) => isset($media[$p['media_id']]) ? self::figureHtml($media[$p['media_id']], (string) ($p['caption_'.$loc] ?? $p['caption_sr'] ?? ''), $loc) : null)->filter()->values()->all();
            $body[$loc] = self::insertFigures((string) $html, $figures);
        }
        $article->forceFill(['body' => $body, 'cover_media_id' => $cover && isset($media[$cover['media_id']]) ? $cover['media_id'] : $article->cover_media_id])->save();
    }

    public static function figureHtml(Media $m, string $caption, string $loc): string
    {
        $alt = e($m->altText($loc));
        $src = e($m->url(isset($m->variants['large']) ? 'large' : (isset($m->variants['medium']) ? 'medium' : null)));
        $credit = $m->credit ? ($loc === 'en' ? 'Photo: ' : 'Foto: ').e($m->credit) : '';
        $link = $m->source_url ? ' <a href="'.e($m->source_url).'" rel="noopener" target="_blank">'.($loc === 'en' ? 'source' : 'izvor').'</a>' : '';
        $cap = trim(e($caption).($credit ? ' <span class="exyu-credit">'.$credit.$link.'</span>' : ''));

        return '<figure class="exyu-figure"><img src="'.$src.'" alt="'.$alt.'" width="'.(int) $m->width.'" height="'.(int) $m->height.'" loading="lazy" class="exyu-figure-img">'
            .($cap !== '' ? '<figcaption>'.$cap.'</figcaption>' : '').'</figure>';
    }

    /** Spreads the figures through the text: before the 2nd, 3rd … h2 – or, without headings, after every few paragraphs. */
    public static function insertFigures(string $html, array $figures): string
    {
        if (! $figures) {
            return $html;
        }
        // Never inside the "Sources" / "Read also" tail.
        $tailAt = preg_match('~<h3>(Izvori|Sources|Pročitajte i|Read also)</h3>~u', $html, $m, PREG_OFFSET_CAPTURE) ? $m[0][1] : strlen($html);
        $main = substr($html, 0, $tailAt);
        $tail = substr($html, $tailAt);
        preg_match_all('~<h2[\s>]~', $main, $h, PREG_OFFSET_CAPTURE);
        $points = array_slice(array_column($h[0], 1), 1);
        if (count($points) < count($figures)) {
            preg_match_all('~</p>~', $main, $p, PREG_OFFSET_CAPTURE);
            $ends = array_map(fn ($x) => $x[1] + 4, $p[0]);
            $step = max(2, (int) floor(count($ends) / (count($figures) + 1)));
            for ($i = $step - 1; $i < count($ends) - 1 && count($points) < count($figures); $i += $step) {
                $points[] = $ends[$i];
            }
            sort($points);
        }
        $points = array_slice(array_values(array_unique($points)), 0, count($figures));
        foreach (array_reverse($points, true) as $i => $pos) {
            $main = substr($main, 0, $pos).$figures[$i].substr($main, $pos);
        }
        // Figures that found no place go to the end of the text.
        $main .= implode('', array_slice($figures, count($points)));

        return $main.$tail;
    }

    /** Media used by an article: cover + images in the text + gallery items. */
    public static function articleMediaIds(Article $article): array
    {
        $ids = array_filter([$article->cover_media_id]);
        $paths = [];
        foreach ((array) $article->body as $html) {
            if (preg_match_all('~/uploads/(media/[^"\'\s?]+)~', (string) $html, $m)) {
                $paths = array_merge($paths, $m[1]);
            }
        }
        if ($paths) {
            // ".../abc-name-medium.webp" and ".../abc-name.jpg" both belong to the file ".../abc-name.*"
            $base = array_unique(array_map(fn ($p) => preg_replace('~\.(jpe?g|png|webp|gif)$~i', '', preg_replace('~-(thumb|small|medium|large)\.(webp|jpe?g)$~i', '', $p)), $paths));
            foreach ($base as $b) {
                $ids = array_merge($ids, Media::where('path', 'like', $b.'.%')->pluck('id')->all());
            }
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    // ------------------------------------------------------------------ http

    private function http()
    {
        return Http::withHeaders(['User-Agent' => 'EXYU-RADIO-CMS/'.config('exyu.version').' (+'.rtrim((string) config('app.url'), '/').')'])
            ->timeout(15)->connectTimeout(6)->acceptJson();
    }

    /** HTTPS download with a size limit; private and local addresses are refused (SSRF). */
    private function download(string $url, int $maxBytes): ?string
    {
        $host = (string) parse_url($url, PHP_URL_HOST);
        if (! str_starts_with($url, 'https://') || $host === '' || ! self::publicHost($host)) {
            return null;
        }
        $res = Http::withHeaders(['User-Agent' => 'EXYU-RADIO-CMS/'.config('exyu.version').' (+'.rtrim((string) config('app.url'), '/').')'])
            ->timeout(25)->connectTimeout(6)->withOptions(['allow_redirects' => ['max' => 3, 'protocols' => ['https']]])->get($url);
        $body = $res->successful() ? $res->body() : '';

        return $body !== '' && strlen($body) <= $maxBytes ? $body : null;
    }

    public static function publicHost(string $host): bool
    {
        if (app()->runningUnitTests()) {
            return true;
        }
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        return (bool) $ips;
    }

    private function plain(string $html): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5)));
    }
}
