<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StreamSetting;
use App\Services\Ai\AiGateway;
use App\Services\Requests\RequestScheduler;
use Illuminate\Support\Facades\DB;

/** Integrations & API: the real state of every external connection (no connection is ever shown as active unless configured). */
class IntegrationController extends Controller
{
    public function index(RequestScheduler $scheduler)
    {
        $s = StreamSetting::current();
        $driver = $scheduler->driver($s);
        $mail = ! in_array(config('mail.default'), ['log', 'array'], true);
        $captcha = setting('security.captcha_provider', 'math');
        $rows = [
            ['Streaming server (Icecast / SHOUTcast / JSON)', ! $s->isConfigured() ? 'off' : ($s->status === 'online' ? 'ok' : ($s->status === 'offline' ? 'error' : 'waiting')),
                $s->isConfigured() ? strtoupper($s->stream_type).' · '.($s->last_checked_at ? 'provereno '.$s->last_checked_at->diffForHumans() : 'još nije provereno').($s->last_error ? ' · '.$s->last_error : '') : 'Stream nije podešen.', 'admin.stream.edit', 'stream.manage'],
            ['Automation softver (push API za trenutnu/sledeću pesmu)', $s->automation_token_hash ? 'ok' : 'off', $s->automation_token_hash ? 'Token je generisan; softver šalje podatke na /api/automation.' : 'Token nije generisan.', 'admin.stream.edit', 'stream.manage'],
            ['Streaming sistem za muzičke želje', $driver->key() === 'none' ? 'off' : (($s->request_driver_status ?? null) === 'connected' ? 'ok' : (($s->request_driver_status ?? null) === 'error' ? 'error' : 'waiting')),
                $driver->label().($s->request_driver_checked_at ? ' · provereno '.$s->request_driver_checked_at->diffForHumans() : '').($s->request_driver_error ? ' · '.$s->request_driver_error : ''), 'admin.stream.edit', 'stream.manage'],
            ['AI (Anthropic Claude)', ! module_enabled('ai') ? 'off' : (app(AiGateway::class)->configured() && setting('ai.enabled', false) ? 'ok' : 'off'),
                ! module_enabled('ai') ? 'Modul AI agenti je isključen.' : (app(AiGateway::class)->configured() ? (setting('ai.enabled', false) ? 'API ključ je podešen (šifrovan).' : 'Ključ podešen, AI globalno isključen.') : 'API ključ nije unet.'), 'admin.ai.index', 'ai.manage'],
            ['Email (SMTP)', $mail ? 'ok' : 'off', $mail ? 'Mailer: '.config('mail.default').' · pošiljalac '.config('mail.from.address') : 'Email nije podešen – obaveštenja idu samo u administraciju.', 'admin.settings.edit', 'settings.manage', ['mail']],
            ['Google Analytics 4', filled(setting('analytics.ga4_id')) ? 'ok' : 'off', filled(setting('analytics.ga4_id')) ? 'Measurement ID: '.setting('analytics.ga4_id').' (učitava se tek uz pristanak na kolačiće)' : 'Nije podešeno – koristi se samo interna statistika.', 'admin.settings.edit', 'settings.manage', ['seo']],
            ['Google Search Console – verifikacija sajta', filled(setting('seo.google_verification')) ? 'ok' : 'off', filled(setting('seo.google_verification')) ? 'Meta tag za verifikaciju je postavljen.' : 'Verifikacioni kod nije unet.', 'admin.settings.edit', 'settings.manage', ['seo']],
            ['Google Search Console – podaci (klikovi, upiti)', 'soon', 'OAuth povezivanje i preuzimanje podataka dolazi sa modulom Advanced SEO (faza 5).', null, null],
            ['CAPTCHA', $captcha === 'math' ? 'ok' : (filled(setting('security.captcha_site_key')) && filled(setting('security.captcha_secret')) ? 'ok' : 'error'), ['math' => 'Ugrađena (bez spoljnog servisa)', 'turnstile' => 'Cloudflare Turnstile', 'hcaptcha' => 'hCaptcha'][$captcha] ?? $captcha, 'admin.settings.edit', 'settings.manage', ['security']],
            ['Backup van hostinga (FTP/SFTP)', setting('backup.offsite_driver', 'none') === 'none' ? 'off' : 'ok', setting('backup.offsite_driver', 'none') === 'none' ? 'Nije podešeno – backup se čuva samo na serveru.' : strtoupper(setting('backup.offsite_driver')).' · '.setting('backup.offsite_host'), 'admin.backups.index', 'backups.manage'],
            ['Google AdSense', filled(setting('ads.adsense_client')) ? 'ok' : 'off', filled(setting('ads.adsense_client')) ? setting('ads.adsense_client') : 'Nije podešeno.', 'admin.settings.edit', 'settings.manage', ['ads']],
            ['Cloudflare (stvarna IP adresa posetioca)', config('exyu.cloudflare.enabled') ? 'ok' : 'off', config('exyu.cloudflare.enabled') ? 'Uključeno (.env EXYU_CLOUDFLARE=true)' : 'Isključeno (.env EXYU_CLOUDFLARE).', null, null],
            ['CDN za statičke fajlove i medije', 'soon', 'Podrška za CDN domen dolazi sa modulom Monitoring i infrastruktura (faza 6).', null, null],
            ['GeoIP (države i gradovi slušalaca)', 'soon', 'Dolazi sa modulom Analitika slušanosti (faza 3).', null, null],
            ['Javni REST API v1 (tokeni)', DB::table('personal_access_tokens')->exists() ? 'ok' : 'off', DB::table('personal_access_tokens')->count().' aktivnih tokena · dokumentacija: docs/API.md', 'admin.api-tokens.index', 'api.tokens'],
        ];

        return view('admin.integrations.index', ['rows' => $rows]);
    }
}
