<?php

namespace App\Services;

use App\Models\StreamSetting;
use App\Services\Ai\AiGateway;
use App\Services\Ai\AiRequest;
use App\Services\Analytics\Ga4Reports;
use App\Services\Providers\ProviderManager;
use App\Services\Seo\SearchConsole;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Transport\Smtp\SmtpTransport;

/**
 * Live connection checks for external integrations (stream, AzuraCast, AI, SMTP, captcha, GA4, Search Console).
 * Results never contain keys, passwords or tokens – only a status and a short message.
 * Status: ok | warning | fail | not_configured.
 */
class IntegrationCheck
{
    public const CHECKS = ['stream', 'azuracast', 'ai', 'smtp', 'captcha', 'ga4', 'gsc'];

    /** @return array<string, array{status: string, message: string}> */
    public function run(array $only = [], bool $withAi = false, ?string $mailTo = null): array
    {
        $out = [];
        foreach (self::CHECKS as $key) {
            if ($only && ! in_array($key, $only, true)) {
                continue;
            }
            try {
                $out[$key] = match ($key) {
                    'stream' => $this->stream(),
                    'azuracast' => $this->azuracast(),
                    'ai' => $this->ai($withAi),
                    'smtp' => $this->smtp($mailTo),
                    'captcha' => $this->captcha(),
                    'ga4' => $this->ga4(),
                    'gsc' => $this->gsc(),
                };
            } catch (\Throwable $e) {
                $out[$key] = $this->r('fail', $this->clean($e->getMessage()));
            }
        }

        return $out;
    }

    private function stream(): array
    {
        $s = StreamSetting::current();
        if (! $s->isConfigured()) {
            return $this->r('not_configured', __('Stream nije podešen (Streaming → Podešavanja).'));
        }
        $m = app(StreamService::class)->fetchMetadata($s);
        $online = (bool) ($m['online'] ?? false);
        $title = trim((string) ($m['raw'] ?? ''));

        return $online
            ? $this->r('ok', __('Stream je aktivan:title, slušalaca: :n.', ['title' => $title !== '' ? ' „'.$title.'“' : '', 'n' => $m['listeners'] ?? '?']))
            : $this->r('fail', __('Streaming server je dostupan, ali stream nije aktivan.'));
    }

    private function azuracast(): array
    {
        $pm = app(ProviderManager::class);
        $h = $pm->azuracast()->health();

        return match ($h['state'] ?? 'error') {
            'connected' => $this->r('ok', (string) $h['message']),
            'not_connected' => $this->r($pm->current() === 'azuracast' ? 'fail' : 'not_configured', (string) $h['message']),
            default => $this->r('fail', $this->clean((string) ($h['message'] ?? ''))),
        };
    }

    private function ai(bool $live): array
    {
        $gw = app(AiGateway::class);
        if (! $gw->configured()) {
            return $this->r('not_configured', __('AI ključ nije unet (AI → Podešavanja).'));
        }
        if (! $live) {
            return $this->r('warning', __('Ključ je unet; za proveru uživo pokrenite sa --with-ai (troši nekoliko tokena).'));
        }
        $model = (string) setting('ai.default_model', config('exyu_ai.default_model'));
        $res = $gw->send(new AiRequest($model, 'Reply with the single word OK.', 'Ping', 50, null, null, 'low'));

        return $this->r('ok', __('AI servis odgovara (model: :m).', ['m' => $res->model]));
    }

    private function smtp(?string $to): array
    {
        $mailer = (string) config('mail.default');
        if (in_array($mailer, ['log', 'array'], true)) {
            return $this->r('not_configured', __('SMTP nije uključen (mailer: :m) – Globalna podešavanja → Email.', ['m' => $mailer]));
        }
        $transport = Mail::mailer()->getSymfonyTransport();
        if ($transport instanceof SmtpTransport) {
            $transport->start(); // connects, TLS and authentication – without sending
            $transport->stop();
        }
        if ($to) {
            Mail::raw(__('Probna poruka (exyu:integrations). Ako ste je primili, slanje emaila radi.'), fn ($m) => $m->to($to)->subject(__('Probna poruka – :site', ['site' => setting('site.name', 'EXYU RADIO')])));

            return $this->r('ok', __('SMTP prijava uspela; probna poruka poslata na :to.', ['to' => $to]));
        }

        return $this->r('ok', __('SMTP prijava uspela (:host).', ['host' => config('mail.mailers.smtp.host')]));
    }

    private function captcha(): array
    {
        $configured = (string) setting('security.captcha_provider', 'math');
        $provider = app(Captcha::class)->provider();
        if (! in_array($provider, ['turnstile', 'hcaptcha'], true)) {
            return in_array($configured, ['turnstile', 'hcaptcha'], true)
                ? $this->r('fail', __('Izabran je :p, ali nedostaje ključ sajta ili tajni ključ – koristi se ugrađena matematička provera.', ['p' => $configured]))
                : $this->r('not_configured', __('Koristi se ugrađena matematička provera (nema spoljnog servisa).'));
        }
        $url = $provider === 'turnstile' ? 'https://challenges.cloudflare.com/turnstile/v0/siteverify' : 'https://api.hcaptcha.com/siteverify';
        // A deliberately invalid token: a valid secret yields "invalid-input-response", a wrong one "invalid-input-secret".
        $codes = (array) Http::asForm()->timeout(8)->post($url, ['secret' => secret_setting('security.captcha_secret'), 'response' => 'exyu-integration-check'])->json('error-codes');

        return in_array('invalid-input-secret', $codes, true)
            ? $this->r('fail', __(':p odbija tajni ključ.', ['p' => $provider]))
            : $this->r('ok', __(':p prihvata tajni ključ.', ['p' => $provider]));
    }

    private function ga4(): array
    {
        $ga = app(Ga4Reports::class);
        $status = $ga->status();
        if ($status === 'not_configured' || $status === 'not_connected') {
            return $this->r('not_configured', __('Google nalog nije povezan (SEO → Search Console / GA4).'));
        }
        if ($status === 'no_scope') {
            return $this->r('warning', __('Google nalog je povezan bez dozvole za Analytics – ponovo povežite nalog.'));
        }
        $props = $ga->properties();
        if ($status === 'no_property') {
            return $this->r('warning', __('Povezano; dostupnih GA4 svojstava: :n, ali nijedno nije izabrano.', ['n' => count($props)]));
        }

        return $this->r($status === 'error' ? 'warning' : 'ok', __('Povezano sa GA4 svojstvom :p (dostupnih: :n).', ['p' => $ga->property(), 'n' => count($props)]));
    }

    private function gsc(): array
    {
        $g = app(SearchConsole::class);
        $status = $g->status();
        if ($status === 'not_configured' || $status === 'not_connected') {
            return $this->r('not_configured', __('Search Console nije povezan (SEO → Search Console).'));
        }
        $sites = $g->sites();
        if ($status === 'no_property') {
            return $this->r('warning', __('Povezano; dostupnih sajtova: :n, ali nijedan nije izabran.', ['n' => count($sites)]));
        }

        return $this->r($status === 'error' ? 'warning' : 'ok', __('Povezano sa :p (dostupnih sajtova: :n).', ['p' => $g->property(), 'n' => count($sites)]));
    }

    private function r(string $status, string $message): array
    {
        return ['status' => $status, 'message' => $message];
    }

    /** Error messages from HTTP clients can echo URLs with query keys – strip anything that looks like a credential. */
    private function clean(string $msg): string
    {
        $msg = preg_replace('/([?&](key|api_key|apikey|token|secret|password|access_token)=)[^&\s]+/i', '$1***', $msg);
        $msg = preg_replace('/(Bearer\s+)[A-Za-z0-9._\-]+/i', '$1***', (string) $msg);

        return mb_substr((string) $msg, 0, 300);
    }
}
