<?php

namespace App\Support;

use App\Models\SecurityLog;

class SecurityLogger
{
    public static function log(string $event, string $level = 'info', ?int $userId = null, ?string $email = null, array $meta = []): void
    {
        try {
            SecurityLog::create([
                'user_id' => $userId,
                'event' => $event,
                'level' => $level,
                'email' => $email ? mb_substr($email, 0, 191) : null,
                'ip' => request()->ip(),
                'user_agent' => mb_substr((string) request()->userAgent(), 0, 255),
                'meta' => $meta ?: null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
