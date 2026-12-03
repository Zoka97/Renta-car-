<?php

namespace App\Http\Middleware;

use App\Models\BlockedIp;
use App\Support\Installer;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\IpUtils;

class BlockIps
{
    public function handle(Request $request, Closure $next)
    {
        if (Installer::isInstalled()) {
            $ip = $request->ip();
            try {
                $list = BlockedIp::activeList();
            } catch (\Throwable) {
                $list = [];
            }
            if (($list && IpUtils::checkIp($ip, $list)) || Cache::has('exyu.autoblock.'.$ip)) {
                if (! Cache::add('exyu.blocklog.'.$ip, 1, 600)) {
                    abort(403, __('Pristup je privremeno blokiran.'));
                }
                \App\Support\SecurityLogger::log('blocked_request', 'warning', meta: ['path' => $request->path()]);
                abort(403, __('Pristup je privremeno blokiran.'));
            }
        }

        return $next($request);
    }
}
