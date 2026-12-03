<?php

namespace App\Models;

use App\Models\Concerns\Moderatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MusicRequest extends Model
{
    use Moderatable;

    protected $fillable = ['listener_id', 'name', 'city', 'country', 'artist_name', 'track_title', 'track_id', 'dedicated_to', 'message', 'locale', 'status', 'processing_status', 'reply_key', 'match_score', 'public_token', 'is_fulfilled', 'fulfilled_at', 'fulfilled_by', 'is_flagged', 'flag_reason', 'ip_hash', 'user_agent', 'moderated_by', 'moderated_at'];

    public const PROCESSING = [
        'received' => 'Primljeno', 'escalated' => 'Kod moderatora', 'not_found' => 'Nije u biblioteci', 'unavailable' => 'Nije dostupno za emitovanje',
        'duplicate' => 'Već u redu', 'limited' => 'Odbijeno pravilom', 'queued' => 'U redu za emitovanje', 'sent' => 'Poslato u program',
        'confirmed' => 'Potvrđeno u programu', 'played' => 'Emitovano', 'failed' => 'Greška pri slanju', 'rejected' => 'Odbijeno', 'expired' => 'Isteklo',
    ];

    protected $casts = ['match_score' => 'float', 'is_fulfilled' => 'boolean', 'is_flagged' => 'boolean', 'fulfilled_at' => 'datetime', 'moderated_at' => 'datetime'];

    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class);
    }

    public function queueItems(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(RequestQueueItem::class, 'music_request_id');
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

    public function listener(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Listener::class);
    }
}
