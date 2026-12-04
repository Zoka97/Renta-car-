<?php

namespace App\Providers;

use App\Models\User;
use App\Services\SeoManager;
use App\Support\DatabaseTranslationLoader;
use App\Support\Installer;
use App\Support\SecurityLogger;
use App\Support\Settings;
use Illuminate\Auth\Events\Failed;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Settings::class);
        $this->app->singleton(\App\Services\Licensing\Issuer::class);
        $this->app->scoped(\App\Services\Licensing\LicenseClient::class);
        $this->app->singleton(\App\Services\Themes\ThemeManager::class);
        $this->app->singleton(\App\Modules\ModuleRegistry::class);
        $this->app->bind(\App\Services\Ai\AiGateway::class, \App\Services\Ai\AnthropicGateway::class);
        $this->app->scoped(SeoManager::class);

        $this->app->extend('translation.loader', fn ($loader, $app) => new DatabaseTranslationLoader($app['files'], [$app->langPath(), base_path('vendor/laravel/framework/src/Illuminate/Translation/lang')]));
    }

    public function boot(): void
    {
        \Illuminate\Http\Middleware\TrustProxies::at(trim((string) config('app.trusted_proxies')) ?: '127.0.0.1'); // "*" or a comma-separated list
        // Control Center texts (source language: Serbian) – lang/admin/<locale>.json
        $this->app['translator']->addJsonPath(lang_path('admin'));
        \Livewire\Livewire::addPersistentMiddleware([\App\Http\Middleware\AdminLocale::class]);
        // Content language follows every locale change; the admin then pins it to the main site language (AdminLocale).
        Event::listen(\Illuminate\Foundation\Events\LocaleUpdated::class, fn ($e) => app()->instance('exyu.content_locale', $e->locale));
        if (config('exyu.i18n_log_missing')) {
            // Development aid: collects texts without a translation (EXYU_I18N_LOG_MISSING=true).
            \Illuminate\Support\Facades\Lang::handleMissingKeysUsing(function ($key, $replace, $locale) {
                if ($locale !== 'sr' && is_string($key) && $key !== '') {
                    @file_put_contents(storage_path("logs/i18n-missing-$locale.log"), str_replace("\n", '\\n', $key)."\n", FILE_APPEND);
                }

                return $key;
            });
        }

        Paginator::defaultView('vendor.pagination.exyu');
        Paginator::defaultSimpleView('vendor.pagination.exyu');

        if (Installer::isInstalled() && str_starts_with((string) config('app.url'), 'https://') && $this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Gate::before(function (User $user, string $ability) {
            if (! $user->is_active) {
                return false;
            }

            return $user->hasPermission($ability) ? true : null;
        });

        RateLimiter::for('forms', fn (Request $r) => [
            Limit::perMinute((int) setting('security.form_rate_per_minute', 3))->by('forms|'.$r->ip()),
            Limit::perHour((int) setting('security.form_rate_per_hour', 20))->by('formsh|'.$r->ip()),
        ]);
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(120)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('license', fn (Request $r) => [Limit::perMinute(20)->by('lic|'.$r->ip()), Limit::perHour(200)->by('lich|'.$r->ip())]);
        // The player polls every stream.poll_seconds (15 s); many listeners can share one IP (mobile CGNAT, offices),
        // and the response itself is served from a short server cache, so the limit only stops abuse.
        RateLimiter::for('nowplaying', fn (Request $r) => Limit::perMinute(max(60, (int) setting('security.nowplaying_rate_per_minute', 300)))->by('np|'.$r->ip()));
        RateLimiter::for('login', fn (Request $r) => [
            Limit::perMinute(5)->by(mb_strtolower((string) $r->input('email')).'|'.$r->ip()),
            Limit::perHour(30)->by('loginh|'.$r->ip()),
        ]);

        \Illuminate\Auth\Notifications\ResetPassword::createUrlUsing(fn ($user, string $token) => route('admin.password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()]));

        Event::listen(Failed::class, function (Failed $e) {
            SecurityLogger::log('login_failed', 'warning', $e->user?->id, $e->credentials['email'] ?? null);
        });

        if (Installer::isInstalled()) {
            $this->applyRuntimeSettings();
        }
    }

    /** Settings managed in the CMS that override .env defaults (mail, timezone, GA…). */
    private function applyRuntimeSettings(): void
    {
        try {
            $tz = setting('site.timezone');
            if ($tz && in_array($tz, timezone_identifiers_list(), true)) {
                config(['app.timezone' => $tz]);
                date_default_timezone_set($tz);
            }
            if (setting('mail.enabled')) {
                $password = secret_setting('mail.password');
                config([
                    'mail.default' => 'smtp',
                    'mail.mailers.smtp.host' => setting('mail.host'),
                    'mail.mailers.smtp.port' => (int) setting('mail.port', 587),
                    'mail.mailers.smtp.username' => setting('mail.username'),
                    'mail.mailers.smtp.password' => $password,
                    'mail.mailers.smtp.scheme' => setting('mail.encryption') === 'ssl' ? 'smtps' : null,
                    'mail.from.address' => setting('mail.from_address', config('mail.from.address')),
                    'mail.from.name' => setting('mail.from_name', setting('site.name', 'EXYU RADIO')),
                ]);
            }
            if (is_staging() && ! config('exyu.staging_mail')) {
                config(['mail.default' => 'log']); // test copy never emails real listeners or subscribers
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
