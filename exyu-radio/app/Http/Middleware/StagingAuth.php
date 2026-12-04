<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Optional HTTP password for the whole test site (EXYU_STAGING_PASSWORD); user name "staging". */
class StagingAuth
{
    public function handle(Request $request, Closure $next)
    {
        $pass = (string) config('exyu.staging_password');
        if (! is_staging() || $pass === '' || $request->is('up')) {
            return $next($request);
        }
        if ($request->getUser() === 'staging' && hash_equals($pass, (string) $request->getPassword())) {
            return $next($request);
        }

        return response('Testno okruženje – potrebna je lozinka.', 401, ['WWW-Authenticate' => 'Basic realm="EXYU staging", charset="UTF-8"', 'X-Robots-Tag' => 'noindex, nofollow']);
    }
}
