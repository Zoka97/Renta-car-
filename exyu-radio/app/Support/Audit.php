<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class Audit
{
    public static bool $enabled = true;

    public static function model(string $event, Model $model, array $old, array $new): void
    {
        if (! static::$enabled || $model instanceof AuditLog) {
            return;
        }
        static::log($event, $model, null, $old, $new);
    }

    public static function log(string $event, ?Model $model = null, ?string $description = null, array $old = [], array $new = []): void
    {
        if (! static::$enabled) {
            return;
        }
        try {
            $req = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();
            AuditLog::create([
                'user_id' => auth()->id(),
                'event' => $event,
                'auditable_type' => $model?->getMorphClass(),
                'auditable_id' => $model?->getKey(),
                'description' => $description ?? ($model ? class_basename($model).' #'.$model->getKey() : null),
                'old_values' => $old ?: null,
                'new_values' => $new ?: null,
                'ip' => $req?->ip(),
                'user_agent' => $req ? mb_substr((string) $req->userAgent(), 0, 255) : 'console',
                'url' => $req ? mb_substr($req->fullUrl(), 0, 500) : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Run a callback without writing audit entries (installer, seeding, restore). */
    public static function withoutAudit(callable $cb): mixed
    {
        $prev = static::$enabled;
        static::$enabled = false;
        try {
            return $cb();
        } finally {
            static::$enabled = $prev;
        }
    }
}
