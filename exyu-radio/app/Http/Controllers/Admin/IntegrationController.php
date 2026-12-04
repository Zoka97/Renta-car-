<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StreamSetting;
use App\Services\Ai\AiGateway;
use App\Services\ListenerAnalytics\ListenerSampler;
use App\Services\Monitoring\CdnManager;
use App\Services\Requests\RequestScheduler;
use App\Services\Seo\SearchConsole;
use Illuminate\Support\Facades\DB;

/**
 * Integrations & API: the real state of every external connection, with the unified statuses
 * Aktivan / Nije povezan / Isključen / Greška. Nothing is shown as active unless it is configured and checked.
 */
class IntegrationController extends Controller
{
    public function index(RequestScheduler $scheduler, SearchConsole $gsc, CdnManager $cdn)
    {
        return view('admin.integrations.index', ['rows' => self::rows($scheduler, $gsc, $cdn)]);
    }

    /** @return list<array{0:string,1:string,2:string,3:?string,4:?string,5?:array}> name, state, info, route, permission, route params */
    public static function rows(RequestScheduler $scheduler, SearchConsole $gsc, CdnManager $cdn): array
    {
        $s = StreamSetting::current();
        $driver = $scheduler->driver($s);
        $mail = ! in_array(config('mail.default'), ['log', 'array'], true);
        $captcha = setting('security.captcha_provider', 'math');
        $checked = fn ($at) => $at ? __('provereno :ago', ['ago' => $at->diffForHumans()]) : __('još nije provereno');
        $join = fn (...$parts) => implode(' · ', array_filter($parts, 'filled'));
        $ai = app(AiGateway::class);
        $offsite = setting('backup.offsite_driver', 'none');
        $gscState = $gsc->status();
        $tokens = DB::table('personal_access_tokens')->count();

        return [
            [__('Streaming server (Icecast / SHOUTcast / JSON)'),
                ! $s->isConfigured() ? 'not_connected' : ($s->status === 'online' ? 'active' : ($s->status === 'offline' ? 'error' : 'not_connected')),
                $s->isConfigured() ? $join(strtoupper($s->stream_type), $checked($s->last_checked_at), stored_text($s->last_error)) : __('Stream nije podešen.'),
                'admin.stream.edit', 'stream.manage'],
            [__('Automation softver (push API za trenutnu/sledeću pesmu)'), $s->automation_token_hash ? 'active' : 'not_connected',
                $s->automation_token_hash ? __('Token je generisan; softver šalje podatke na /api/automation.') : __('Token nije generisan.'), 'admin.stream.edit', 'stream.manage'],
            [__('Streaming sistem za muzičke želje'),
                $driver->key() === 'none' ? 'not_connected' : (($s->request_driver_status ?? null) === 'connected' ? 'active' : (($s->request_driver_status ?? null) === 'error' ? 'error' : 'not_connected')),
                $join(__($driver->label()), $s->request_driver_checked_at ? $checked($s->request_driver_checked_at) : null, stored_text($s->request_driver_error)), 'admin.stream.edit', 'stream.manage'],
            [__('AI (Anthropic Claude)'),
                ! module_enabled('ai') ? 'disabled' : (! $ai->configured() ? 'not_connected' : (setting('ai.enabled', false) ? 'active' : 'disabled')),
                ! module_enabled('ai') ? __('Modul AI agenti je isključen.') : ($ai->configured() ? (setting('ai.enabled', false) ? __('API ključ je podešen (šifrovan).') : __('Ključ podešen, AI globalno isključen.')) : __('API ključ nije unet.')),
                'admin.ai.index', 'ai.manage'],
            [__('Email (SMTP)'), $mail ? 'active' : 'not_connected',
                $mail ? __('Mailer: :m · pošiljalac :from', ['m' => config('mail.default'), 'from' => config('mail.from.address')]) : __('Email nije podešen – obaveštenja idu samo u administraciju.'),
                'admin.settings.edit', 'settings.manage', ['mail']],
            [__('Google Analytics 4'), filled(setting('analytics.ga4_id')) ? 'active' : 'not_connected',
                filled(setting('analytics.ga4_id')) ? __('Measurement ID: :id (učitava se tek uz pristanak na kolačiće)', ['id' => setting('analytics.ga4_id')]) : __('Nije podešeno – koristi se samo interna statistika.'),
                'admin.settings.edit', 'settings.manage', ['seo']],
            [__('Google Analytics 4 – izveštaji u adminu'), ['connected' => 'active', 'error' => 'error'][$ga4 = app(\App\Services\Analytics\Ga4Reports::class)->status()] ?? 'not_connected',
                $ga4 === 'connected' ? __('Svojstvo: :p', ['p' => setting('analytics.ga4_property')]) : ($ga4 === 'error' ? stored_text((string) setting('analytics.ga4_error')) : ($ga4 === 'no_scope' ? __('Google nalog treba ponovo povezati (dozvola za Analytics).') : ($ga4 === 'no_property' ? __('GA4 svojstvo nije izabrano.') : __('Google nalog nije povezan.')))),
                'admin.analytics.ga4', 'analytics.listeners'],
            [__('Google Search Console – verifikacija sajta'), filled(setting('seo.google_verification')) ? 'active' : 'not_connected',
                filled(setting('seo.google_verification')) ? __('Meta tag za verifikaciju je postavljen.') : __('Verifikacioni kod nije unet.'), 'admin.settings.edit', 'settings.manage', ['seo']],
            [__('Google Search Console – podaci (klikovi, upiti)'),
                ! module_enabled('seo_advanced') ? 'disabled' : ['connected' => 'active', 'error' => 'error'][$gscState] ?? 'not_connected',
                match ($gscState) {
                    'not_configured' => __('OAuth klijent nije unet.'),
                    'not_connected' => __('OAuth klijent je unet, Google nalog nije povezan.'),
                    'no_property' => __('Google nalog je povezan, svojstvo nije izabrano.'),
                    'error' => __('Greška pri uvozu: :e', ['e' => (string) setting('seo.gsc_error')]),
                    default => __('Svojstvo: :p', ['p' => $gsc->property()]),
                }, 'admin.seo.gsc', 'seo.manage'],
            [__('CAPTCHA'), $captcha === 'math' || (filled(setting('security.captcha_site_key')) && filled(secret_setting('security.captcha_secret'))) ? 'active' : 'error',
                __(['math' => 'Ugrađena (bez spoljnog servisa)', 'turnstile' => 'Cloudflare Turnstile', 'hcaptcha' => 'hCaptcha'][$captcha] ?? $captcha), 'admin.settings.edit', 'settings.manage', ['security']],
            [__('Backup van hostinga (FTP/SFTP)'), $offsite === 'none' ? 'not_connected' : (\App\Models\Backup::whereNotNull('offsite_status')->latest('id')->value('offsite_status') === 'failed' ? 'error' : 'active'),
                $offsite === 'none' ? __('Nije podešeno – backup se čuva samo na serveru.') : $join(strtoupper($offsite), setting('backup.offsite_host')), 'admin.backups.index', 'backups.manage'],
            [__('Google AdSense'), filled(setting('ads.adsense_client')) ? 'active' : 'not_connected',
                filled(setting('ads.adsense_client')) ? setting('ads.adsense_client') : __('Nije podešeno.'), 'admin.settings.edit', 'settings.manage', ['ads']],
            [__('Cloudflare (stvarna IP adresa posetioca)'), config('exyu.cloudflare.enabled') ? 'active' : 'disabled',
                config('exyu.cloudflare.enabled') ? __('Uključeno (.env EXYU_CLOUDFLARE=true)') : __('Isključeno (.env EXYU_CLOUDFLARE).'), null, null],
            [__('CDN za statičke fajlove i medije'), ! $cdn->enabled() ? ($cdn->url() ? 'disabled' : 'not_connected') : ($cdn->active() ? 'active' : 'error'),
                $cdn->url() ? $join($cdn->url(), $cdn->enabled() && ! $cdn->active() ? __('poslednja provera nije prošla – koriste se lokalni fajlovi') : null) : __('CDN nije podešen.'),
                'admin.performance', 'monitoring.view'],
            [__('GeoIP (države i gradovi slušalaca)'),
                ! module_enabled('listener_analytics') ? 'disabled' : (ListenerSampler::geoDbAvailable() && $s->hasIcecastAdmin() ? 'active' : 'not_connected'),
                ListenerSampler::geoDbAvailable() ? ($s->hasIcecastAdmin() ? __('GeoLite2 baza je pronađena.') : __('GeoLite2 baza je pronađena, ali nije unet Icecast admin pristup.')) : __('GeoLite2 baza nije pronađena (:path).', ['path' => ListenerSampler::geoDbPath()]),
                'admin.analytics.listeners', 'analytics.listeners'],
            [__('Javni REST API v1 (tokeni)'), $tokens ? 'active' : 'not_connected',
                __(':n aktivnih tokena · dokumentacija: docs/API.md', ['n' => $tokens]), 'admin.api-tokens.index', 'api.tokens'],
        ];
    }
}
