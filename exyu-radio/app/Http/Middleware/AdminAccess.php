<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Admin panel guard: active account with a role, completed 2FA challenge, and mandatory 2FA setup. */
class AdminAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->guest(route('admin.login'));
        }
        if (! $user->canAccessAdmin()) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('admin.login')->withErrors(['email' => __('Nalog nema pristup administraciji ili je deaktiviran.')]);
        }
        if ($user->hasTwoFactorEnabled() && ! $request->session()->get('2fa_passed')) {
            return redirect()->route('admin.2fa.challenge');
        }
        if (! $user->hasTwoFactorEnabled() && $user->requiresTwoFactor()
            && ! $request->routeIs('admin.profile*', 'admin.2fa.*', 'admin.logout')) {
            return redirect()->route('admin.profile.2fa')->with('warning', __('Dvofaktorska autentifikacija je obavezna za vašu ulogu. Uključite je da biste nastavili.'));
        }
        app()->setLocale('sr');

        return $next($request);
    }
}
