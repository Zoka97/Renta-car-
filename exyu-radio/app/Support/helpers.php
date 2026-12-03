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
        return app(\App\Modules\ModuleRegistry::class)->enabled($module);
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

if (! function_exists('exyu_slug')) {
    /** Serbian-aware slug (đ → dj, č/ć → c, š → s, ž → z; Cyrillic transliterated). */
    function exyu_slug(?string $s, int $max = 180): string
    {
        $s = mb_strtolower((string) $s);
        $s = strtr($s, ['đ' => 'dj', 'ђ' => 'dj', 'љ' => 'lj', 'њ' => 'nj', 'џ' => 'dz', 'ћ' => 'c', 'ч' => 'c', 'ш' => 's', 'ж' => 'z', 'ć' => 'c', 'č' => 'c', 'š' => 's', 'ž' => 'z']);

        return \Illuminate\Support\Str::limit(\Illuminate\Support\Str::slug($s), $max, '');
    }
}

if (! function_exists('unique_slug')) {
    /** Unique slug for a model column; $locale for JSON (translatable) slug columns. */
    function unique_slug(string $modelClass, string $base, ?string $locale = null, ?int $ignoreId = null, string $column = 'slug'): string
    {
        $base = exyu_slug($base) ?: 'stavka';
        $slug = $base;
        $i = 2;
        while ($modelClass::query()
            ->when(in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($modelClass)), fn ($q) => $q->withTrashed())
            ->where($locale ? "$column->$locale" : $column, $slug)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}

if (! function_exists('is_staging')) {
    /** True on a test copy of the site (EXYU_ENVIRONMENT=staging). */
    function is_staging(): bool
    {
        return config('exyu.environment') === 'staging';
    }
}

if (! function_exists('secret_setting')) {
    /** Settings of type "password" are stored encrypted (APP_KEY); returns the plain value or null. */
    function secret_setting(string $key): ?string
    {
        $v = setting($key);
        if (! $v || ! is_string($v)) {
            return null;
        }
        try {
            return \Illuminate\Support\Facades\Crypt::decryptString($v);
        } catch (\Throwable) {
            return null;
        }
    }
}

if (! function_exists('theme')) {
    /** Theme used for the current request (active theme or an admin preview). */
    function theme(): \App\Models\Theme
    {
        return app(\App\Services\Themes\ThemeManager::class)->current();
    }
}

if (! function_exists('theme_setting')) {
    function theme_setting(string $key, mixed $default = null): mixed
    {
        try {
            return app(\App\Services\Themes\ThemeManager::class)->setting($key, $default);
        } catch (\Throwable) {
            return $default;
        }
    }
}

if (! function_exists('content_locale')) {
    /** Language of content (translatable fields): the request locale on the site, the main site language in the admin. */
    function content_locale(): string
    {
        return app()->bound('exyu.content_locale') ? app('exyu.content_locale') : app()->getLocale();
    }
}

if (! function_exists('stored_text')) {
    /** A text saved in the database (in Serbian), shown in the current admin language when a translation exists. */
    function stored_text(?string $text): string
    {
        return \App\Support\StoredText::translate($text);
    }
}

if (! function_exists('in_source_locale')) {
    /** Runs $fn with Serbian (the source language) so texts saved to the database stay translatable on display. */
    function in_source_locale(callable $fn): mixed
    {
        $locale = app()->getLocale();
        $content = app()->bound('exyu.content_locale') ? app('exyu.content_locale') : null;
        app()->setLocale('sr');
        try {
            return $fn();
        } finally {
            app()->setLocale($locale);
            if ($content !== null) {
                app()->instance('exyu.content_locale', $content);
            }
        }
    }
}

if (! function_exists('sr_text')) {
    /** A text that is saved to the database: always in Serbian (the source language), translated on display with stored_text(). */
    function sr_text(string $key, array $replace = []): string
    {
        return __($key, $replace, 'sr');
    }
}
