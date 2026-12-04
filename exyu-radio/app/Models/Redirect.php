<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Redirect extends Model
{
    use Auditable;

    protected $fillable = ['from_path', 'to_url', 'status_code', 'is_active'];

    protected $casts = ['is_active' => 'boolean', 'last_hit_at' => 'datetime'];

    protected static function booted(): void
    {
        static::saved(fn () => \Illuminate\Support\Facades\Cache::forget('exyu.redirects'));
        static::deleted(fn () => \Illuminate\Support\Facades\Cache::forget('exyu.redirects'));
    }

    public static function normalizePath(string $path): string
    {
        $path = '/'.ltrim(parse_url($path, PHP_URL_PATH) ?? $path, '/');

        return mb_substr(rtrim($path, '/') ?: '/', 0, 191);
    }
}
