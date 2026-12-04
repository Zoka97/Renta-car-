<?php

namespace App\Services\Monitoring;

use App\Services\NotificationCenter;
use App\Support\Audit;
use App\Support\Settings;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * CDN for static files (build assets, uploads, images): the administrator enters a CDN ("pull zone") URL whose
 * origin is this site. It is used only after a check proves that the CDN serves exactly our files, and only on
 * the public site (the admin panel always loads locally). If a monitoring check fails, the site falls back to
 * local files automatically and the administrator is notified.
 */
class CdnManager
{
    public const CHECK_FILE = 'uploads/cdn-check.txt';

    public function __construct(private Settings $settings) {}

    public function url(): ?string
    {
        $u = rtrim((string) setting('cdn.url'), '/');

        return $u !== '' ? $u : null;
    }

    public function enabled(): bool
    {
        return (bool) setting('cdn.enabled', false) && $this->url();
    }

    /** CDN is used for this request: enabled and the last check passed. */
    public function active(): bool
    {
        return $this->enabled() && (bool) setting('cdn.healthy', false);
    }

    public function origin(): ?string
    {
        $u = $this->url();

        return $u ? preg_replace('#^(https://[^/]+).*$#', '$1', $u) : null;
    }

    /** @return array{0:bool,1:string} */
    public function verify(?string $url = null): array
    {
        $url = rtrim($url ?? (string) $this->url(), '/');
        if (! preg_match('#^https://[a-z0-9.-]+(:\d+)?(/[\w./-]*)?$#i', $url)) {
            return [false, 'CDN adresa mora biti https://… (bez parametara).'];
        }
        $manifest = public_path('build/manifest.json');
        if (! is_file($manifest)) {
            return [false, 'Lokalni build/manifest.json ne postoji.'];
        }
        $token = Str::random(32);
        file_put_contents(public_path(self::CHECK_FILE), $token);
        try {
            $m = Http::timeout(10)->withHeaders(['Cache-Control' => 'no-cache'])->get($url.'/build/manifest.json');
            if (! $m->ok()) {
                return [false, 'CDN ne vraća build/manifest.json (HTTP '.$m->status().').'];
            }
            if (sha1($m->body()) !== sha1_file($manifest)) {
                return [false, 'CDN vraća zastarelu verziju fajlova (build/manifest.json se razlikuje). Očistite keš na CDN-u (purge) i proverite ponovo.'];
            }
            $entry = collect(json_decode($m->body(), true) ?: [])->first(fn ($e) => str_ends_with($e['file'] ?? '', '.js'));
            if ($entry) {
                $js = Http::timeout(10)->withHeaders(['Origin' => config('app.url')])->get($url.'/build/'.$entry['file']);
                if (! $js->ok()) {
                    return [false, 'CDN ne vraća JavaScript fajl (HTTP '.$js->status().').'];
                }
                if (! $js->header('Access-Control-Allow-Origin')) {
                    return [false, 'CDN ne šalje zaglavlje Access-Control-Allow-Origin za skripte – pregledač bi ih blokirao. Uključite prosleđivanje CORS zaglavlja na CDN-u (sajt ga šalje preko .htaccess).'];
                }
            }
            $c = Http::timeout(10)->get($url.'/'.self::CHECK_FILE.'?t='.$token);
            if (! $c->ok() || trim($c->body()) !== $token) {
                return [false, 'CDN ne vraća sveže fajlove iz uploads/ (proverite da CDN prosleđuje upitni string ili ne kešira ovaj fajl).'];
            }
        } catch (\Throwable $e) {
            return [false, 'CDN nije dostupan: '.Str::before($e->getMessage(), ' (see')];
        }

        return [true, 'CDN vraća iste fajlove kao sajt ('.parse_url($url, PHP_URL_HOST).').'];
    }

    /** @return array{0:bool,1:string} */
    public function enable(string $url): array
    {
        [$ok, $msg] = $this->verify($url);
        if (! $ok) {
            return [false, $msg];
        }
        $this->settings->setMany(['cdn.url' => rtrim($url, '/'), 'cdn.enabled' => true, 'cdn.healthy' => true, 'cdn.last_error' => null, 'cdn.verified_at' => now()->toDateTimeString()], 'cdn');
        Audit::log('cdn_enabled', null, sr_text('CDN uključen: :url', ['url' => $url]));

        return [true, $msg];
    }

    public function disable(): void
    {
        $this->settings->setMany(['cdn.enabled' => false, 'cdn.healthy' => false], 'cdn');
        Audit::log('cdn_disabled', null, sr_text('CDN isključen'));
    }

    /** Called by the monitor: automatic fallback to local files when the CDN check fails. */
    public function afterCheck(array $result): void
    {
        if (! $this->enabled()) {
            return;
        }
        if ($result['status'] === 'ok') {
            if (! setting('cdn.healthy')) {
                $this->settings->setMany(['cdn.healthy' => true, 'cdn.last_error' => null, 'cdn.verified_at' => now()->toDateTimeString()], 'cdn');
            }
        } elseif (setting('cdn.healthy')) {
            $this->settings->setMany(['cdn.healthy' => false, 'cdn.last_error' => $result['message']], 'cdn');
            NotificationCenter::send('monitor_alert', sr_text('CDN ne radi – sajt koristi lokalne fajlove'), $result['message'], route('admin.performance'), 'cdn-fallback', 60);
        }
    }
}
