<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;

class PwaController extends Controller
{
    public function manifest()
    {
        abort_unless(module_enabled('pwa'), 404);
        $locale = config('exyu.default_locale');

        return response()->json([
            'name' => setting('site.name', 'EXYU RADIO'),
            'short_name' => mb_substr((string) setting('site.name', 'EXYU RADIO'), 0, 12),
            'description' => tsetting('seo.default_description', null, $locale),
            'id' => '/',
            'start_url' => '/'.$locale.'/?source=pwa',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => theme()->value('background', '#0F0F10'),
            'theme_color' => theme()->value('background', '#0F0F10'),
            'lang' => $locale,
            'categories' => ['music', 'entertainment'],
            'icons' => [
                ['src' => asset('brand/app-icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => asset('brand/app-icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => asset('brand/app-icon-maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
            'shortcuts' => [
                ['name' => 'Muzičke želje', 'url' => lroute('requests', [], $locale)],
                ['name' => 'Top lista', 'url' => lroute('chart', [], $locale)],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function offline()
    {
        app()->setLocale(config('exyu.default_locale'));

        return response()->view('site.offline');
    }
}
