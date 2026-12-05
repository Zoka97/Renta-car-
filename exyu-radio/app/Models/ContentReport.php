<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** 2.7.7: a listener's report of illegal or rule-breaking content (EU Digital Services Act notice & action). */
class ContentReport extends Model
{
    public const REASONS = [
        'hate' => 'Govor mržnje ili diskriminacija',
        'threat' => 'Pretnja, nasilje ili uznemiravanje',
        'insult' => 'Uvreda ili vulgarnost',
        'personal_data' => 'Tuđi lični podaci',
        'spam' => 'Spam ili reklama',
        'copyright' => 'Kršenje autorskih prava',
        'illegal' => 'Drugi nezakonit sadržaj',
        'other' => 'Drugo',
    ];

    public const STATUSES = ['open' => 'Otvorena', 'removed' => 'Sadržaj uklonjen', 'dismissed' => 'Odbačena'];

    /** Public type → model; only content that is published on the site can be reported. */
    public const TYPES = ['comment' => Comment::class, 'message' => ListenerMessage::class, 'request' => MusicRequest::class];

    protected $fillable = ['reportable_type', 'reportable_id', 'reason', 'details', 'email', 'listener_id', 'ip_hash', 'status', 'resolution', 'handled_by', 'handled_at'];

    protected $casts = ['handled_at' => 'datetime'];

    public function reportable(): MorphTo
    {
        return $this->morphTo();
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function typeLabel(): string
    {
        return match ($this->reportable_type) {
            Comment::class => 'Komentar',
            ListenerMessage::class => 'Poruka slušaoca',
            MusicRequest::class => 'Muzička želja',
            default => 'Sadržaj',
        };
    }

    /** The reported text, for the moderator. */
    public function excerpt(): ?string
    {
        $m = $this->reportable;

        return match (true) {
            $m instanceof Comment => $m->body,
            $m instanceof ListenerMessage => $m->message,
            $m instanceof MusicRequest => trim($m->artist_name.' – '.$m->track_title.($m->message ? "\n".$m->message : '')),
            default => null,
        };
    }

    public function authorName(): ?string
    {
        $m = $this->reportable;

        return $m instanceof Comment ? $m->listener?->name : ($m->name ?? null);
    }
}
