<?php

namespace App\Services\Seo;

use App\Models\LinkCheck;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Collects every link from published articles/pages and checks it over HTTP. A link is reported as
 * broken only after two failed checks in a row (temporary outages are not reported). Sites that refuse
 * automated checks (401/403/429) are shown as "unverified", not as broken. Private/reserved network
 * addresses are never requested.
 */
class LinkChecker
{
    public const UA = 'ExYuRadio-LinkChecker/1.0 (+site SEO link check)';

    /** Rebuilds the link list from the current content. Returns [found, new, removed]. */
    public function collect(): array
    {
        $found = [];
        foreach (ContentSource::each() as [$m, $loc]) {
            $type = ContentSource::typeOf($m);
            foreach (ContentSource::links(ContentSource::html($m, $loc)) as $l) {
                $url = $this->normalize($l['href']);
                if (! $url) {
                    continue;
                }
                $h = LinkCheck::hashFor($url);
                $found[$h] ??= ['url' => $url, 'sources' => []];
                $src = ['type' => $type, 'id' => $m->getKey(), 'locale' => $loc, 'title' => Str::limit(ContentSource::title($m, $loc), 120)];
                if (! in_array($src, $found[$h]['sources'], true)) {
                    $found[$h]['sources'][] = $src;
                }
            }
        }
        $existing = LinkCheck::pluck('id', 'url_hash');
        $new = 0;
        foreach ($found as $h => $row) {
            if (isset($existing[$h])) {
                LinkCheck::whereKey($existing[$h])->update(['sources' => json_encode($row['sources'])]);
            } else {
                LinkCheck::create(['url_hash' => $h, 'url' => $row['url'], 'is_internal' => ContentSource::isInternal($row['url']), 'sources' => $row['sources'], 'result' => 'pending']);
                $new++;
            }
        }
        $gone = $existing->keys()->diff(array_keys($found));
        $removed = $gone->isEmpty() ? 0 : LinkCheck::whereIn('url_hash', $gone->all())->delete();

        return [count($found), $new, $removed];
    }

    public function normalize(string $href): ?string
    {
        $href = trim($href);
        if ($href === '' || str_starts_with($href, '#') || preg_match('#^(mailto|tel|javascript|data|sms):#i', $href)) {
            return null;
        }
        if (str_starts_with($href, '//')) {
            $href = 'https:'.$href;
        } elseif (str_starts_with($href, '/')) {
            $href = rtrim((string) config('app.url'), '/').$href;
        }
        if (! preg_match('#^https?://#i', $href)) {
            return null;
        }

        return mb_substr(preg_replace('/#.*$/', '', $href), 0, 2000);
    }

    /** Checks links that are due: new, failed (after 1 h), unverified (after 1 day), working (after 7 days). */
    public function checkDue(int $limit = 100): array
    {
        $due = LinkCheck::where('is_ignored', false)->where(fn ($q) => $q->whereNull('checked_at')
            ->orWhere(fn ($w) => $w->where('result', 'retry')->where('checked_at', '<', now()->subHour()))
            ->orWhere(fn ($w) => $w->whereIn('result', ['broken', 'unverified'])->where('checked_at', '<', now()->subDay()))
            ->orWhere(fn ($w) => $w->where('result', 'ok')->where('checked_at', '<', now()->subDays(7))))
            ->orderByRaw('checked_at IS NOT NULL')->orderBy('checked_at')->limit($limit)->get();
        $stats = ['checked' => 0, 'ok' => 0, 'broken' => 0];
        foreach ($due as $link) {
            $this->check($link);
            $stats['checked']++;
            $stats[$link->result] = ($stats[$link->result] ?? 0) + 1;
        }

        return $stats;
    }

    public function check(LinkCheck $link): LinkCheck
    {
        [$code, $error] = $this->request($link->url);
        $result = match (true) {
            $code !== null && $code >= 200 && $code < 400 => 'ok',
            in_array($code, [401, 403, 429], true) || $error === 'private' => 'unverified',
            default => 'fail',
        };
        if ($result === 'fail') {
            $link->fail_count++;
            $result = $link->fail_count >= 2 ? 'broken' : 'retry';
        } elseif ($result === 'ok') {
            $link->fail_count = 0;
        }
        $link->forceFill(['status_code' => $code, 'result' => $result, 'checked_at' => now(),
            'error' => $error === 'private' ? 'Privatna/lokalna adresa – ne proverava se.' : ($error ? Str::limit($error, 290) : null)])->save();

        return $link;
    }

    /** @return array{0:?int,1:?string} status code (after up to 5 redirects) and error */
    private function request(string $url): array
    {
        for ($hop = 0; $hop < 6; $hop++) {
            if (! $this->publicHost($url)) {
                return [null, 'private'];
            }
            try {
                $res = Http::withHeaders(['User-Agent' => self::UA])->timeout(10)->connectTimeout(6)->withOptions(['allow_redirects' => false])->head($url);
                if (in_array($res->status(), [405, 501, 400], true)) {
                    $res = Http::withHeaders(['User-Agent' => self::UA])->timeout(12)->connectTimeout(6)->withOptions(['allow_redirects' => false, 'stream' => true])->get($url);
                }
            } catch (\Throwable $e) {
                return [null, 'Nema odgovora: '.Str::before($e->getMessage(), ' (see')];
            }
            $code = $res->status();
            if ($code >= 300 && $code < 400 && ($loc = $res->header('Location'))) {
                $url = str_starts_with($loc, 'http') ? $loc : (preg_replace('#^(https?://[^/]+).*$#', '$1', $url).'/'.ltrim($loc, '/'));
                continue;
            }

            return [$code, $code >= 400 ? 'HTTP '.$code : null];
        }

        return [null, 'Previše preusmerenja.'];
    }

    private function publicHost(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (! $host) {
            return false;
        }
        if (ContentSource::isInternal($url)) {
            return true; // our own site (may be on a private address in development)
        }
        $host = trim($host, '[]');
        if (! filter_var($host, FILTER_VALIDATE_IP) && (strcasecmp($host, 'localhost') === 0 || str_ends_with(strtolower($host), '.local'))) {
            return false;
        }
        if (! filter_var($host, FILTER_VALIDATE_IP) && app()->runningUnitTests()) {
            return true; // tests use Http::fake() and must not resolve DNS
        }
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        return (bool) $ips;
    }
}
