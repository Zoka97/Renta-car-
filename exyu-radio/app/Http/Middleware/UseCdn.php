<?php

namespace App\Http\Middleware;

use App\Services\Monitoring\CdnManager;
use Closure;
use Illuminate\Http\Request;

/** Serves static files from the verified CDN on the public site. The admin panel and installer always load locally. */
class UseCdn
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->is('admin', 'admin/*', 'install', 'install/*') && rescue(fn () => app(CdnManager::class)->active(), false, false)) {
            app('url')->useAssetOrigin(app(CdnManager::class)->url());
        }

        return $next($request);
    }
}
