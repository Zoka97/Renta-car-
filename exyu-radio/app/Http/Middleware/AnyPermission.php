<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** perm:a|b|c – allows the request when the user has at least one of the permissions. */
class AnyPermission
{
    public function handle(Request $request, Closure $next, string $permissions)
    {
        $user = $request->user();
        abort_unless($user && collect(explode('|', $permissions))->contains(fn ($p) => $user->hasPermission($p)), 403);

        return $next($request);
    }
}
