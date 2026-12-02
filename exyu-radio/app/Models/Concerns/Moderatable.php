<?php

namespace App\Models\Concerns;

use App\Models\ModerationLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait Moderatable
{
    public const STATUSES = ['pending' => 'Na čekanju', 'approved' => 'Odobreno', 'rejected' => 'Odbijeno', 'archived' => 'Arhivirano'];

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    public function moderationLogs(): MorphMany
    {
        return $this->morphMany(ModerationLog::class, 'moderatable')->latest('id');
    }

    public function scopeApproved($q)
    {
        return $q->where('status', 'approved');
    }

    public function scopePending($q)
    {
        return $q->where('status', 'pending');
    }

    public function moderate(string $status, ?User $user = null, ?string $note = null, string $action = 'status'): void
    {
        $from = $this->status;
        $this->status = $status;
        $this->moderated_by = $user?->id;
        $this->moderated_at = now();
        if ($status === 'approved' && $this->isFillable('published_at') && ! $this->published_at) {
            $this->published_at = now();
        }
        $this->save();

        ModerationLog::create([
            'moderatable_type' => $this->getMorphClass(),
            'moderatable_id' => $this->id,
            'user_id' => $user?->id,
            'action' => $action,
            'from_status' => $from,
            'to_status' => $status,
            'note' => $note,
            'ip' => request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
