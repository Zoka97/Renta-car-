<?php

use App\Http\Middleware\AdminAccess;
use App\Http\Middleware\ApplyTheme;
use App\Http\Middleware\BlockIps;
use App\Http\Middleware\CloudflareRealIp;
use App\Http\Middleware\EnsureInstalled;
use App\Http\Middleware\ModuleEnabled;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\TrackPageView;
use App\Support\NotFoundHandler;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

// First run on a fresh host: create .env from the example and generate an APP_KEY
// so the web installer can start (sessions/CSRF need a key).
(function () {
    $base = dirname(__DIR__);
    if (! file_exists($base.'/.env') && file_exists($base.'/.env.example') && is_writable($base)) {
        $env = file_get_contents($base.'/.env.example');
        $env = preg_replace('/^APP_KEY=.*$/m', 'APP_KEY=base64:'.base64_encode(random_bytes(32)), $env);
        file_put_contents($base.'/.env', $env);
        @chmod($base.'/.env', 0640);
    }
})();

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(CloudflareRealIp::class);
        $middleware->append(SecurityHeaders::class);
        $middleware->web(prepend: [\App\Http\Middleware\StagingAuth::class, EnsureInstalled::class], append: [BlockIps::class, ApplyTheme::class, \App\Http\Middleware\UseCdn::class]);
        $middleware->api(prepend: [BlockIps::class]);
        // Trusted proxies come from config('app.trusted_proxies'), applied in AppServiceProvider::boot()
        // (.env is not loaded yet at this point, and env() is unavailable once the config is cached).
        $middleware->alias([
            'admin' => AdminAccess::class,
            'admin.locale' => \App\Http\Middleware\AdminLocale::class,
            'license' => \App\Http\Middleware\RequireLicense::class,
            'owner' => \App\Http\Middleware\OwnerOnly::class,
            'locale' => SetLocale::class,
            'module' => ModuleEnabled::class,
            'perm' => \App\Http\Middleware\AnyPermission::class,
            'admin.visit' => \App\Http\Middleware\RecordAdminVisit::class,
            'track' => TrackPageView::class,
            'listener' => \App\Http\Middleware\ListenerAuth::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('admin.login'));
        // Already signed in and opening /admin/login → Control Center, not the public site (audit 2.5.0, BUG-20).
        $middleware->redirectUsersTo(fn ($request) => $request->is('admin', 'admin/*') ? route('admin.dashboard') : url('/'));
        $middleware->validateCsrfTokens(except: ['api/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // API always answers in JSON (401/403/404/422/429…), also for clients that do not send "Accept: application/json".
        $exceptions->shouldRenderJsonWhen(fn ($request) => $request->is('api/*') || $request->expectsJson());
        // Notification Center: unexpected server errors (same error at most once per hour).
        $exceptions->report(function (\Throwable $e) {
            static $busy = false;
            if ($busy || ! \App\Support\Installer::isInstalled()) {
                return;
            }
            $busy = true;
            try {
                \App\Services\NotificationCenter::send('system_error', 'Greška sistema', class_basename($e).': '.mb_substr($e->getMessage(), 0, 250), route('admin.logs'), $e::class.$e->getMessage(), 60);
            } finally {
                $busy = false;
            }
        });
        $exceptions->render(function (NotFoundHttpException $e, $request) {
            return NotFoundHandler::handle($request);
        });
    })->create();
