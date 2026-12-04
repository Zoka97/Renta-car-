<?php

namespace App\Support;

use App\Models\SecurityLog;

class SecurityLogger
{
    public static function log(string $event, string $level = 'info', ?int $userId = null, ?string $email = null, array $meta = []): void
    {
        $row = [
            'user_id' => $userId,
            'event' => $event,
            'level' => $level,
            'email' => $email ? mb_substr($email, 0, 191) : null,
            'ip' => request()->ip(),
            'user_agent' => mb_substr((string) request()->userAgent(), 0, 255),
            'meta' => $meta ?: null,
            'created_at' => now(),
        ];
        try {
            SecurityLog::create($row);
        } catch (\Throwable $e) {
            // A security event must not be lost: if the user no longer exists (foreign key), keep the entry without the link.
            if ($userId !== null) {
                try {
                    SecurityLog::create(['user_id' => null, 'meta' => ($meta ?: []) + ['user_id_missing' => $userId]] + $row);

                    return;
                } catch (\Throwable) {
                }
            }
            report($e);
        }
    }
}
