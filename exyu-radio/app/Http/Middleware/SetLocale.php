<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class SetLocale
{
    public function handle(Request $request, Closure $next, ?string $locale = null)
    {
        $locale ??= $request->segment(1);
        if (! array_key_exists($locale, config('exyu.locales'))) {
            $locale = config('exyu.default_locale');
        }
        app()->setLocale($locale);
        \Carbon\Carbon::setLocale($locale);
        URL::defaults(['locale' => $locale]);

        return $next($request);
    }
}
