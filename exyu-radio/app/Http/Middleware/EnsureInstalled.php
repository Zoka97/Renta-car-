<?php

namespace App\Http\Middleware;

use App\Support\Installer;
use App\Support\SecurityLogger;
use Closure;
use Illuminate\Http\Request;

class EnsureInstalled
{
    public function handle(Request $request, Closure $next)
    {
        $isInstallRoute = $request->is('install') || $request->is('install/*');
        if (! Installer::isInstalled()) {
            return $isInstallRoute || $request->is('up') ? $next($request) : redirect('/install');
        }
        if ($isInstallRoute) {
            // Installer is permanently disabled after installation.
            SecurityLogger::log('installer_blocked', 'warning');
            abort(404);
        }

        return $next($request);
    }
}
