<?php

namespace App\Http\Middleware;

use App\Services\Analytics;
use Closure;
use Illuminate\Http\Request;

class TrackPageView
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        if ($request->isMethod('GET') && $response->getStatusCode() === 200 && ! $request->header('X-Livewire')
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            try {
                app(Analytics::class)->record($request, app(\App\Services\SeoManager::class)->title);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $response;
    }
}
