<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ModuleEnabled
{
    public function handle(Request $request, Closure $next, string $module)
    {
        abort_unless(module_enabled($module), 404);

        return $next($request);
    }
}
