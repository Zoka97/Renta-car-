<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class BlockedIp extends Model
{
    protected $fillable = ['ip', 'reason', 'expires_at', 'created_by'];

    protected $casts = ['expires_at' => 'datetime'];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('exyu.blocked_ips'));
        static::deleted(fn () => Cache::forget('exyu.blocked_ips'));
    }

    public static function activeList(): array
    {
        return Cache::remember('exyu.blocked_ips', 300, fn () => static::query()
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->pluck('ip')->all());
    }
}
