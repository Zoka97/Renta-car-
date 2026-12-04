<?php

namespace App\Models;

use App\Models\Concerns\Moderatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MusicRequest extends Model
{
    use Moderatable {
        moderate as protected moderateStatus;
    }

    /** Result of the last automatic queueing after a manual approval (see queueForBroadcast()). */
    public ?string $queueResult = null;

    /** Messages for the moderator after queueForBroadcast(). */
    public const QUEUE_RESULTS = [
        'queued' => 'Pesma je dodata u red za emitovanje.',
        'duplicate' => 'Ista pesma je već u redu za emitovanje – želja je označena kao „Već u redu“.',
        'already' => 'Želja je već u redu za emitovanje.',
        'no_track' => 'Pesma nije pronađena u muzičkoj arhivi – nije dodata u red. Dodajte je ručno u „Red za emitovanje“ (ID pesme iz arhive + ID želje).',
        'not_broadcastable' => 'Pesma nema odobrena prava za emitovanje ili nije dostupna za želje – nije dodata u red.',
    ];

    protected $fillable = ['listener_id', 'name', 'city', 'country', 'artist_name', 'track_title', 'track_id', 'dedicated_to', 'message', 'locale', 'status', 'processing_status', 'reply_key', 'match_score', 'public_token', 'is_fulfilled', 'fulfilled_at', 'fulfilled_by', 'is_flagged', 'flag_reason', 'ip_hash', 'user_agent', 'moderated_by', 'moderated_at'];

    public const PROCESSING = [
        'received' => 'Primljeno', 'escalated' => 'Kod moderatora', 'not_found' => 'Nije u biblioteci', 'unavailable' => 'Nije dostupno za emitovanje',
        'duplicate' => 'Već u redu', 'limited' => 'Odbijeno pravilom', 'queued' => 'U redu za emitovanje', 'sent' => 'Poslato u program',
        'confirmed' => 'Potvrđeno u programu', 'played' => 'Emitovano', 'failed' => 'Greška pri slanju', 'rejected' => 'Odbijeno', 'expired' => 'Isteklo',
    ];

    /** 2.3.0: the seven statuses shown everywhere (admin and listener), derived from moderation + processing. */
    public const STAGES = [
        'received' => 'Primljen', 'review' => 'Na proveri', 'approved' => 'Odobren', 'rejected' => 'Odbijen',
        'queued' => 'U redu čekanja', 'played' => 'Emitovan', 'error' => 'Greška u obradi',
    ];

    public const STAGE_COLORS = ['received' => 'badge-gray', 'review' => 'badge-orange', 'approved' => 'badge-brown', 'rejected' => 'badge-red', 'queued' => 'badge-blue', 'played' => 'badge-green', 'error' => 'badge-red'];

    private const REJECTED_PROCESSING = ['rejected', 'limited', 'not_found', 'unavailable', 'expired'];

    private const QUEUED_PROCESSING = ['queued', 'sent', 'confirmed', 'duplicate'];

    public function stage(): string
    {
        $p = (string) $this->processing_status;

        return match (true) {
            $p === 'played' || $this->is_fulfilled => 'played',
            $p === 'failed' => 'error',
            $this->status === 'rejected' || in_array($p, self::REJECTED_PROCESSING, true) => 'rejected',
            in_array($p, self::QUEUED_PROCESSING, true) => 'queued',
            $p === 'escalated' || ($this->is_flagged && $this->status === 'pending') => 'review',
            $this->status === 'approved' => 'approved',
            default => 'received',
        };
    }

    public function stageLabel(): string
    {
        return __(self::STAGES[$this->stage()]);
    }

    /** Detail behind the status (e.g. "Nije u biblioteci" behind "Odbijen"). */
    public function stageDetail(): ?string
    {
        // Only when it adds information to the status itself.
        if (in_array($this->processing_status, ['received', 'queued', 'played'], true) || ! isset(self::PROCESSING[$this->processing_status])) {
            return null;
        }

        return __(self::PROCESSING[$this->processing_status]);
    }

    /** Same rules as stage(), as a query (for filters and counts). */
    public function scopeStage($q, string $stage)
    {
        $played = fn ($w) => $w->where('processing_status', 'played')->orWhere('is_fulfilled', true);
        $notPlayed = fn ($w) => $w->where(fn ($x) => $x->whereNull('processing_status')->orWhere('processing_status', '!=', 'played'))->where('is_fulfilled', false);
        $notError = fn ($w) => $w->where(fn ($x) => $x->whereNull('processing_status')->orWhere('processing_status', '!=', 'failed'));
        $rejected = fn ($w) => $w->where('status', 'rejected')->orWhereIn('processing_status', self::REJECTED_PROCESSING);
        $notRejected = fn ($w) => $w->where('status', '!=', 'rejected')->where(fn ($x) => $x->whereNull('processing_status')->orWhereNotIn('processing_status', self::REJECTED_PROCESSING));
        $notQueued = fn ($w) => $w->whereNull('processing_status')->orWhereNotIn('processing_status', self::QUEUED_PROCESSING);
        $review = fn ($w) => $w->where('processing_status', 'escalated')->orWhere(fn ($x) => $x->where('is_flagged', true)->where('status', 'pending'));

        return match ($stage) {
            'played' => $q->where($played),
            'error' => $q->where($notPlayed)->where('processing_status', 'failed'),
            'rejected' => $q->where($notPlayed)->where($notError)->where($rejected),
            'queued' => $q->where($notPlayed)->where($notError)->where($notRejected)->whereIn('processing_status', self::QUEUED_PROCESSING),
            'review' => $q->where($notPlayed)->where($notError)->where($notRejected)->where($notQueued)->where($review),
            'approved' => $q->where($notPlayed)->where($notError)->where($notRejected)->where($notQueued)->whereNot($review)->where('status', 'approved'),
            default => $q->where($notPlayed)->where($notError)->where($notRejected)->where($notQueued)->whereNot($review)->where('status', '!=', 'approved'),
        };
    }

    /**
     * Manual approval (moderation queue, API) also puts the request into the broadcast queue, linked to the
     * listener's request, so its status moves on to "U redu čekanja" and "Emitovan" without the AI moderator.
     * AI decisions and AI overrides handle the queue themselves.
     */
    public function moderate(string $status, ?User $user = null, ?string $note = null, string $action = 'status'): void
    {
        $was = $this->status;
        $this->moderateStatus($status, $user, $note, $action);
        $this->queueResult = null;
        if ($status === 'approved' && $was !== 'approved' && in_array($action, ['status', 'api'], true)) {
            $this->queueResult = $this->queueForBroadcast($user);
        }
    }

    /** @return string one of QUEUE_RESULTS keys */
    public function queueForBroadcast(?User $by = null): string
    {
        if ($this->is_fulfilled || in_array($this->processing_status, ['queued', 'sent', 'confirmed', 'played', 'duplicate'], true) || $this->queueItems()->open()->exists()) {
            return 'already';
        }
        $track = $this->track_id ? Track::find($this->track_id) : null;
        if (! $track && filled($this->track_title)) {
            $track = Track::where('match_key', Track::makeMatchKey((string) $this->artist_name, (string) $this->track_title))->first();
        }
        if (! $track) {
            return 'no_track';
        }
        $this->forceFill(['track_id' => $track->id])->save();
        if (! RequestQueueItem::trackIsBroadcastable($track)) {
            return 'not_broadcastable';
        }
        if (RequestQueueItem::open()->where('track_id', $track->id)->exists()) {
            $this->forceFill(['processing_status' => 'duplicate', 'reply_key' => 'duplicate'])->save();

            return 'duplicate';
        }
        RequestQueueItem::enqueue($track, $this, 0, $by);
        $this->forceFill(['processing_status' => 'queued', 'reply_key' => 'accepted'])->save();

        return 'queued';
    }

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
