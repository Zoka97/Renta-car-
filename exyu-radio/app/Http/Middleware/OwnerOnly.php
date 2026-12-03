<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Owner-only areas (Licensing Manager, ownership). */
class OwnerOnly
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->isOwner(), 403, __('Ovaj deo je dostupan samo vlasniku sistema.'));

        return $next($request);
    }
}
