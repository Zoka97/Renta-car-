<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Listener comment (articles). Moderated: only "approved" comments are public. */
class Comment extends Model
{
    public const STATUSES = ['pending' => 'Na čekanju', 'approved' => 'Odobren', 'rejected' => 'Odbijen'];

    protected $fillable = ['commentable_type', 'commentable_id', 'listener_id', 'parent_id', 'body', 'status', 'is_flagged', 'flag_reason', 'moderated_by', 'moderated_at', 'ip_hash'];

    protected $casts = ['is_flagged' => 'boolean', 'moderated_at' => 'datetime'];

    public function commentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function listener(): BelongsTo
    {
        return $this->belongsTo(Listener::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Comment::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_id');
    }

    public function scopeApproved($q)
    {
        return $q->where('status', 'approved');
    }
}
