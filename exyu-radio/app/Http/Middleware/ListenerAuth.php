<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Listener area of the public site. "listener" = logged in; "listener:verified" = also confirmed email. Banned accounts are logged out. */
class ListenerAuth
{
    public function handle(Request $request, Closure $next, ?string $mode = null)
    {
        $guard = Auth::guard('listener');
        $l = $guard->user();
        if (! $l) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'login' => lroute('account.login')], 401);
            }

            return redirect()->guest(lroute('account.login'));
        }
        if ($l->is_banned) {
            $guard->logout();
            $request->session()->regenerate();

            return redirect(lroute('account.login'))->with('error', __('Nalog je blokiran.'));
        }
        if ($mode === 'verified' && ! $l->hasVerifiedEmail()) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'error' => __('Prvo potvrdite email adresu.')], 403);
            }

            return redirect(lroute('account'))->with('error', __('Prvo potvrdite email adresu (link je poslat na vaš email).'));
        }

        return $next($request);
    }
}
