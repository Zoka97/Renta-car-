<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

class RequestQueueItem extends Model
{
    public const STATUSES = [
        'queued' => 'U redu (čeka raspoređivač)', 'ready' => 'Spremno za automation softver', 'sent' => 'Poslato streaming sistemu',
        'confirmed' => 'Potvrđeno ubacivanje', 'played' => 'Emitovano', 'failed' => 'Greška', 'cancelled' => 'Otkazano', 'expired' => 'Isteklo',
    ];

    public const OPEN = ['queued', 'ready', 'sent', 'confirmed'];

    protected $table = 'request_queue';

    protected $fillable = ['music_request_id', 'track_id', 'priority', 'status', 'driver', 'attempts', 'external_id', 'last_error', 'not_before', 'sent_at', 'confirmed_at', 'played_at', 'created_by'];

    protected $casts = ['not_before' => 'datetime', 'sent_at' => 'datetime', 'confirmed_at' => 'datetime', 'played_at' => 'datetime'];

    /**
     * The only way an item enters the queue. Hard rule enforced in code (not by the AI):
     * the track must exist in the archive, be requestable and have cleared broadcast rights.
     */
    public static function enqueue(Track $track, ?MusicRequest $request = null, int $priority = 0, ?User $by = null): self
    {
        if (! static::trackIsBroadcastable($track)) {
            throw new RuntimeException('Pesma nema odobrena prava za emitovanje ili nije dostupna za želje.');
        }

        return static::create(['music_request_id' => $request?->id, 'track_id' => $track->id, 'priority' => $priority, 'status' => 'queued', 'created_by' => $by?->id]);
    }

    public static function trackIsBroadcastable(Track $track): bool
    {
        return $track->exists && $track->broadcast_rights === 'cleared' && $track->is_requestable
            && (! $track->rights_expires_at || $track->rights_expires_at->endOfDay()->isFuture());
    }

    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class);
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(MusicRequest::class, 'music_request_id');
    }

    public function scopeOpen($q)
    {
        return $q->whereIn('status', self::OPEN);
    }
}
