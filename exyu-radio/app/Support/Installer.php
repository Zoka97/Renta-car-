<?php

namespace App\Support;

class Installer
{
    private static ?bool $installed = null;

    public static function lockFile(): string
    {
        return storage_path('app/installed.json');
    }

    public static function isInstalled(): bool
    {
        if (app()->runningUnitTests()) {
            return static::$installed ?? true;
        }

        return static::$installed ??= file_exists(static::lockFile());
    }

    /** For tests. */
    public static function fake(?bool $installed): void
    {
        static::$installed = $installed;
    }

    public static function markInstalled(array $meta = []): void
    {
        file_put_contents(static::lockFile(), json_encode(array_merge(['installed_at' => date('c'), 'version' => config('exyu.version')], $meta), JSON_PRETTY_PRINT));
        static::$installed = true;
    }
}
