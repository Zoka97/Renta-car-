<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MonitorCheck;
use App\Services\Monitoring\CdnManager;
use App\Services\Monitoring\Monitor;
use App\Services\Updater;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/** Monitoring (stored checks + history) and Performance (cache/optimisation status, CDN). */
class MonitoringController extends Controller
{
    public function index(Monitor $monitor)
    {
        $latest = $monitor->latest();
        $history = MonitorCheck::where('checked_at', '>=', now()->subDay())->orderBy('id')->get(['check', 'status', 'checked_at'])->groupBy('check');
        $live = $monitor->measure(['cron']); // the cron check is always measured live (stored results need cron itself)

        return view('admin.monitoring.index', [
            'checks' => Monitor::CHECKS, 'latest' => $latest, 'history' => $history, 'live' => $live,
            'lastRun' => MonitorCheck::max('checked_at'),
            'incidents' => MonitorCheck::whereIn('status', ['fail', 'warning'])->where('checked_at', '>=', now()->subDays(7))->latest('id')->limit(30)->get(),
        ]);
    }

    public function run(Monitor $monitor)
    {
        $r = $monitor->run();
        $fail = collect($r)->where('status', 'fail')->count();

        return back()->with($fail ? 'warning' : 'success', $fail ? "Provera završena: problema $fail." : 'Provera završena – nema grešaka.');
    }

    public function performance(CdnManager $cdn)
    {
        $opcache = function_exists('opcache_get_status') ? @opcache_get_status(false) : false;

        return view('admin.monitoring.performance', [
            'cdn' => $cdn,
            'status' => [
                'config' => app()->configurationIsCached(), 'routes' => app()->routesAreCached(), 'events' => app()->eventsAreCached(),
                'views' => count(glob(storage_path('framework/views/*.php')) ?: []),
                'cache' => config('cache.default'), 'session' => config('session.driver'), 'queue' => config('queue.default'),
                'debug' => (bool) config('app.debug'), 'env' => app()->environment(), 'opcache' => is_array($opcache) && ($opcache['opcache_enabled'] ?? false),
                'php' => PHP_VERSION, 'staging' => is_staging(),
            ],
        ]);
    }

    public function optimize()
    {
        $done = [];
        $errors = [];
        $app = app();
        foreach (['config:cache' => 'konfiguracija', 'route:cache' => 'rute', 'view:cache' => 'šabloni', 'event:cache' => 'događaji'] as $cmd => $label) {
            try {
                Artisan::call($cmd);
                $done[] = $label;
            } catch (\Throwable $e) {
                $errors[] = $label.': '.mb_substr($e->getMessage(), 0, 150);
                Artisan::call(str_replace(':cache', ':clear', $cmd));
            } finally {
                // config:cache and route:cache boot a fresh application, which replaces the global container
                // instance; restore this request's instance so the session (flash message) is saved.
                \Illuminate\Container\Container::setInstance($app);
                \Illuminate\Support\Facades\Facade::setFacadeApplication($app);
                \Illuminate\Support\Facades\Facade::clearResolvedInstances();
            }
        }
        Audit::log('system_optimized', null, sr_text('Optimizacija: :done:errors', ['done' => implode(', ', $done), 'errors' => ($errors ? sr_text(' | greške: :errors', ['errors' => implode('; ', $errors)]) : '')]));

        return back()->with($errors ? 'warning' : 'success', 'Keširano: '.implode(', ', $done).'.'.($errors ? ' Nije uspelo: '.implode('; ', $errors) : ''));
    }

    public function clear(Updater $updater)
    {
        $updater->clearCaches();
        Audit::log('system_cache_cleared', null, sr_text('Keš i optimizacija obrisani'));

        return back()->with('success', __('Keš i optimizacija su obrisani (sajt radi i bez njih, samo sporije).'));
    }

    public function saveCdn(Request $request, CdnManager $cdn)
    {
        if ($request->input('action') === 'disable') {
            $cdn->disable();

            return back()->with('success', __('CDN je isključen – sajt koristi lokalne fajlove.'));
        }
        $url = (string) $request->validate(['url' => 'required|url:https|max:200'])['url'];
        [$ok, $msg] = $cdn->enable($url);

        return back()->with($ok ? 'success' : 'error', ($ok ? 'CDN je uključen. ' : 'CDN nije uključen: ').$msg)->withInput();
    }

    public function verifyCdn(CdnManager $cdn)
    {
        [$ok, $msg] = $cdn->verify();
        $cdn->afterCheck(['status' => $ok ? 'ok' : 'fail', 'message' => $msg]);

        return back()->with($ok ? 'success' : 'error', $msg);
    }
}
