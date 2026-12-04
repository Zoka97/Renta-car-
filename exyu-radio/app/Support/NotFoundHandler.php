<?php

namespace App\Support;

use App\Models\NotFoundLog;
use App\Models\Redirect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** Redirect Manager + 404 monitoring. */
class NotFoundHandler
{
    public static function handle(Request $request)
    {
        if (! Installer::isInstalled() || $request->is('admin/*', 'api/*', 'livewire/*', 'livewire-*/*', 'install/*')) {
            return null;
        }
        try {
            $path = Redirect::normalizePath($request->getPathInfo());
            $map = Cache::rememberForever('exyu.redirects', fn () => Redirect::where('is_active', true)->get(['id', 'from_path', 'to_url', 'status_code'])->keyBy('from_path')->all());
            if (isset($map[$path])) {
                $r = $map[$path];
                Redirect::whereKey($r->id)->update(['hits' => \DB::raw('hits + 1'), 'last_hit_at' => now()]);
                if ((int) $r->status_code === 410) {
                    // 2.6.0: "permanently removed" – search engines drop the URL faster than with a 404.
                    $seg = $request->segment(1);
                    if (array_key_exists((string) $seg, config('exyu.locales'))) {
                        app()->setLocale($seg);
                    }
                    try {
                        app(\App\Services\Themes\ThemeManager::class)->applyViews();
                    } catch (\Throwable) {
                    }

                    return response()->view('errors.410', [], 410);
                }
                $to = str_starts_with($r->to_url, '/') ? url($r->to_url) : $r->to_url;

                return redirect()->away($to, in_array((int) $r->status_code, [301, 302, 307, 308], true) ? (int) $r->status_code : 301);
            }

            if ($request->isMethod('GET') && ! preg_match('~\.(php|env|git|sql|bak|ini|log|asp|aspx|jsp|cgi)$~i', $path)) {
                $log = NotFoundLog::firstOrNew(['path' => $path]);
                $log->hits = $log->exists ? $log->hits + 1 : 1;
                $log->referrer = mb_substr((string) $request->headers->get('referer'), 0, 500) ?: $log->referrer;
                $log->last_seen_at = now();
                $log->save();
            }
        } catch (\Throwable $e) {
            report($e);
        }

        try {
            app(\App\Services\Themes\ThemeManager::class)->applyViews();
        } catch (\Throwable) {
        }

        // Render localized 404 page.
        $seg = $request->segment(1);
        if (array_key_exists((string) $seg, config('exyu.locales'))) {
            app()->setLocale($seg);
        }
        try {
            return response()->view('errors.404', [], 404);
        } catch (\Throwable) {
            return null;
        }
    }
}
