<?php

namespace App\Models;

use App\Models\Concerns\Moderatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MusicRequest extends Model
{
    use Moderatable;

    protected $fillable = ['name', 'city', 'country', 'artist_name', 'track_title', 'track_id', 'dedicated_to', 'message', 'locale', 'status', 'is_fulfilled', 'fulfilled_at', 'fulfilled_by', 'is_flagged', 'flag_reason', 'ip_hash', 'user_agent', 'moderated_by', 'moderated_at'];

    protected $casts = ['is_fulfilled' => 'boolean', 'is_flagged' => 'boolean', 'fulfilled_at' => 'datetime', 'moderated_at' => 'datetime'];

    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class);
    }

    public function fulfiller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fulfilled_by');
    }

    public function markFulfilled(?User $user, bool $value = true): void
    {
        $this->forceFill([
            'is_fulfilled' => $value,
            'fulfilled_at' => $value ? now() : null,
            'fulfilled_by' => $value ? $user?->id : null,
        ])->save();

        ModerationLog::create([
            'moderatable_type' => $this->getMorphClass(), 'moderatable_id' => $this->id, 'user_id' => $user?->id,
            'action' => $value ? 'fulfilled' : 'unfulfilled', 'from_status' => $this->status, 'to_status' => $this->status,
            'ip' => request()?->ip(), 'created_at' => now(),
        ]);
    }
}
