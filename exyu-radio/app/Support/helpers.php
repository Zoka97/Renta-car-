<?php

use App\Support\Settings;

if (! function_exists('setting')) {
    /** Read a global CMS setting (cached). Translatable settings return the current-locale value. */
    function setting(string $key, mixed $default = null): mixed
    {
        return app(Settings::class)->get($key, $default);
    }
}

if (! function_exists('tsetting')) {
    /** Read a translatable setting for the current locale (with fallback). */
    function tsetting(string $key, mixed $default = null, ?string $locale = null): mixed
    {
        return app(Settings::class)->translated($key, $default, $locale);
    }
}

if (! function_exists('lroute')) {
    /** Localised route URL: lroute('article', ['slug' => 'x'], 'en'). */
    function lroute(string $name, array $params = [], ?string $locale = null, bool $absolute = true): string
    {
        $locale ??= app()->getLocale();
        if (! array_key_exists($locale, config('exyu.locales'))) {
            $locale = config('exyu.default_locale');
        }

        return route($locale.'.'.$name, $params, $absolute);
    }
}

if (! function_exists('seg')) {
    function seg(string $key, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return config("exyu.segments.$locale.$key", $key);
    }
}

if (! function_exists('ip_hash')) {
    /** Privacy-friendly, salted IP hash (raw IPs are not stored for listener interactions). */
    function ip_hash(?string $ip = null, string $scope = ''): string
    {
        $ip ??= request()->ip();

        return hash_hmac('sha256', $scope.'|'.$ip, (string) config('app.key'));
    }
}

if (! function_exists('media_url')) {
    function media_url(?int $id, ?string $variant = null): ?string
    {
        if (! $id) {
            return null;
        }
        $m = \App\Models\Media::find($id);

        return $m?->url($variant && isset($m->variants[$variant]) ? $variant : null);
    }
}

if (! function_exists('locales')) {
    function locales(): array
    {
        return array_keys(config('exyu.locales'));
    }
}

if (! function_exists('module_enabled')) {
    function module_enabled(string $module): bool
    {
        return (bool) setting('modules.'.$module, true);
    }
}

if (! function_exists('brand_asset')) {
    /** URL for a brand asset; CMS-uploaded media overrides the bundled default. */
    function brand_asset(string $settingKey, string $default): string
    {
        $id = setting($settingKey);

        return ($id ? media_url((int) $id) : null) ?? asset($default);
    }
}

if (! function_exists('menu_tree')) {
    /** Active menu items for a location as a nested array (cached, cleared on menu save). */
    function menu_tree(string $location): array
    {
        $locale = app()->getLocale();

        return \Illuminate\Support\Facades\Cache::remember("exyu.menu.$location.$locale", 3600, function () use ($location, $locale) {
            $menu = \App\Models\Menu::where('location', $location)->first();
            if (! $menu) {
                return [];
            }
            $items = $menu->items()->where('is_active', true)->get();
            $build = function ($parentId) use (&$build, $items, $locale) {
                return $items->where('parent_id', $parentId)->sortBy('sort_order')->map(function ($i) use ($build, $locale) {
                    $url = $i->resolveUrl($locale);

                    return ['label' => $i->t('label', $locale), 'url' => $url, 'new_tab' => $i->new_tab, 'icon' => $i->icon,
                        'children' => $build($i->id), 'route' => $i->type === 'route' ? $i->target : null];
                })->filter(fn ($i) => $i['label'] && ($i['url'] || $i['children']))->values()->all();
            };

            return $build(null);
        });
    }
}

if (! function_exists('flush_menu_cache')) {
    function flush_menu_cache(): void
    {
        foreach (\App\Models\Menu::pluck('location') as $loc) {
            foreach (locales() as $l) {
                \Illuminate\Support\Facades\Cache::forget("exyu.menu.$loc.$l");
            }
        }
    }
}
