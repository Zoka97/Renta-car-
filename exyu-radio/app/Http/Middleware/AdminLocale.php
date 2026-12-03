<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Language of the Control Center – independent of the public site language.
 * Order: the admin's own choice → the choice made on the login screen (session) → default from settings (sr).
 */
class AdminLocale
{
    public static function resolve(Request $request): string
    {
        $available = array_keys(config('exyu.admin_locales'));
        foreach ([$request->user()?->admin_locale, $request->hasSession() ? $request->session()->get('admin_locale') : null, setting('admin.default_locale', 'sr')] as $l) {
            if ($l && in_array($l, $available, true)) {
                return $l;
            }
        }

        return 'sr';
    }

    public function handle(Request $request, Closure $next)
    {
        $locale = self::resolve($request);
        app()->setLocale($locale);
        \Carbon\Carbon::setLocale($locale);
        // Content (articles, artists, menus…) is shown in the site's main language, whatever the admin language is.
        app()->instance('exyu.content_locale', config('exyu.default_locale'));

        return $next($request);
    }
}
