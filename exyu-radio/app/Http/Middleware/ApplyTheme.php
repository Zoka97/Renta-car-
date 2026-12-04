<?php

namespace App\Http\Middleware;

use App\Models\Theme;
use App\Services\Themes\ThemeManager;
use App\Support\Installer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Applies the active theme (or an administrator's preview) to public-site requests. */
class ApplyTheme
{
    public function __construct(private ThemeManager $themes) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! Installer::isInstalled() || $request->is('admin', 'admin/*', 'install', 'install/*', 'api/*')) {
            return $next($request);
        }
        // Livewire round-trips from the admin panel must keep the core views.
        if ($request->is('livewire/*', 'livewire-*/*') && str_contains((string) parse_url((string) $request->headers->get('referer'), PHP_URL_PATH), '/admin')) {
            return $next($request);
        }

        try {
            if ($request->user() instanceof \App\Models\User && $request->user()->hasPermission('themes.manage')) {
                $palette = (array) $request->session()->get('theme_palette_preview', []);
                $slug = $palette['slug'] ?? $request->session()->get('theme_preview');
                $preview = $slug ? Theme::where('slug', $slug)->first() : null;
                if ($preview && $preview->filesPresent()) {
                    $values = (array) data_get($preview->presets(), ($palette['preset'] ?? '').'.values', []);
                    $this->themes->setPreview($preview, $values);
                }
            }
            $this->themes->applyViews();
        } catch (\Throwable $e) {
            report($e);
        }

        return $next($request);
    }
}
