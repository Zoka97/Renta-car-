<?php

namespace App\Http\Middleware;

use App\Services\Licensing\LicenseClient;
use App\Support\Installer;
use Closure;
use Illuminate\Http\Request;

/**
 * Without a valid licence the admin panel is limited to the licence screen, the owner's
 * Licensing Manager setup, profile/2FA, backups (download) and help. The public site and
 * broadcasting keep working.
 */
class RequireLicense
{
    private const ALLOWED = ['admin.license*', 'admin.licensing*', 'admin.logout', 'admin.profile*', 'admin.2fa.*', 'admin.backups.*', 'admin.help'];

    public function handle(Request $request, Closure $next)
    {
        if (Installer::isInstalled() && ! $request->routeIs(...self::ALLOWED) && ! app(LicenseClient::class)->ok()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Licenca nije važeća.'], 402);
            }

            return redirect()->route('admin.license')->with('warning', app(LicenseClient::class)->state()['message']);
        }

        return $next($request);
    }
}
