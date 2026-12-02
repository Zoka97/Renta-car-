<?php

namespace App\Support;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/** Key/value settings stored in `site_settings` (values JSON-encoded), cached as one array. */
class Settings
{
    private ?array $items = null;

    public function all(): array
    {
        if ($this->items !== null) {
            return $this->items;
        }
        try {
            $this->items = Cache::rememberForever('exyu.settings', function () {
                if (! Schema::hasTable('site_settings')) {
                    return [];
                }

                return SiteSetting::query()->pluck('value', 'key')->map(fn ($v) => json_decode((string) $v, true))->all();
            });
        } catch (\Throwable) {
            $this->items = [];
        }

        return $this->items;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return array_key_exists($key, $all) && $all[$key] !== null ? $all[$key] : $default;
    }

    public function translated(string $key, mixed $default = null, ?string $locale = null): mixed
    {
        $value = $this->get($key);
        if (! is_array($value)) {
            return $value ?? $default;
        }
        $locale ??= app()->getLocale();

        return ($value[$locale] ?? null) ?: ($value[config('exyu.default_locale')] ?? null) ?: $default;
    }

    public function set(string $key, mixed $value, string $group = 'general'): void
    {
        SiteSetting::updateOrCreate(['key' => $key], ['value' => json_encode($value, JSON_UNESCAPED_UNICODE), 'group' => $group]);
        $this->flush();
    }

    public function setMany(array $values, string $group = 'general'): void
    {
        foreach ($values as $k => $v) {
            SiteSetting::updateOrCreate(['key' => $k], ['value' => json_encode($v, JSON_UNESCAPED_UNICODE), 'group' => $group]);
        }
        $this->flush();
    }

    public function flush(): void
    {
        $this->items = null;
        Cache::forget('exyu.settings');
    }
}
