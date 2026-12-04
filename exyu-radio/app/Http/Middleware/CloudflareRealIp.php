<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;

/** When the site is behind Cloudflare, trust CF-Connecting-IP only if the request really comes from Cloudflare. */
class CloudflareRealIp
{
    public function handle(Request $request, Closure $next)
    {
        if (config('exyu.cloudflare.enabled') && $request->headers->has('CF-Connecting-IP')) {
            $remote = $request->server->get('REMOTE_ADDR');
            $ranges = array_merge(config('exyu.cloudflare.ipv4'), config('exyu.cloudflare.ipv6'));
            if ($remote && IpUtils::checkIp($remote, $ranges)) {
                $real = $request->headers->get('CF-Connecting-IP');
                if (filter_var($real, FILTER_VALIDATE_IP)) {
                    $request->server->set('REMOTE_ADDR', $real);
                    $request->headers->remove('X-Forwarded-For');
                }
                if ($request->headers->get('X-Forwarded-Proto') === 'https' || str_contains((string) $request->headers->get('CF-Visitor'), 'https')) {
                    $request->server->set('HTTPS', 'on');
                }
            }
        }

        return $next($request);
    }
}
