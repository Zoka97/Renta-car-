<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $h = $response->headers;
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('X-Frame-Options', 'SAMEORIGIN');
        if (is_staging()) {
            $h->set('X-Robots-Tag', 'noindex, nofollow');
        }
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), autoplay=(self)');
        $h->set('Cross-Origin-Opener-Policy', 'same-origin');
        if ($request->isSecure() && setting('security.hsts', true)) {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        if (setting('security.csp', true) && ! $h->has('Content-Security-Policy')) {
            $cdn = rescue(fn () => app(\App\Services\Monitoring\CdnManager::class)->active() ? ' '.app(\App\Services\Monitoring\CdnManager::class)->origin() : '', '', false);
            $h->set('Content-Security-Policy', implode('; ', [
                "default-src 'self'",
                // Alpine/Livewire need 'unsafe-eval'; inline JSON-LD + GA bootstrap need 'unsafe-inline'.
                "script-src 'self'$cdn 'unsafe-inline' 'unsafe-eval' https://www.googletagmanager.com https://www.google-analytics.com https://pagead2.googlesyndication.com https://*.googlesyndication.com https://*.adtrafficquality.google https://challenges.cloudflare.com https://js.hcaptcha.com https://*.hcaptcha.com",
                "style-src 'self'$cdn 'unsafe-inline' https://*.hcaptcha.com",
                "img-src 'self' data: blob: https:",
                "font-src 'self'$cdn data:",
                "media-src 'self' blob: https: http:",
                "connect-src 'self' https: http:",
                "frame-src 'self' https://www.youtube-nocookie.com https://www.youtube.com https://player.vimeo.com https://open.spotify.com https://w.soundcloud.com https://player.mixcloud.com https://www.mixcloud.com https://challenges.cloudflare.com https://*.hcaptcha.com https://googleads.g.doubleclick.net https://*.googlesyndication.com https://www.google.com",
                "frame-ancestors 'self'",
                "base-uri 'self'",
                "form-action 'self'",
                "object-src 'none'",
            ]));
        }

        return $response;
    }
}
