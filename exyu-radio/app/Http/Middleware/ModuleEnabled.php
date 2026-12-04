<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Route guard for modules: public routes of a disabled module answer 404, admin routes explain why. */
class ModuleEnabled
{
    public function handle(Request $request, Closure $next, string $module)
    {
        if (module_enabled($module)) {
            return $next($request);
        }
        if ($request->routeIs('admin.*') && $request->user()) {
            $m = app(\App\Modules\ModuleRegistry::class)->get($module);

            return response()->view('admin.module-disabled', ['module' => $m, 'key' => $module], 403);
        }
        abort(404);
    }
}
