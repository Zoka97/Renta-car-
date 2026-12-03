<?php

namespace App\Models;

use App\Models\Concerns\Moderatable;
use Illuminate\Database\Eloquent\Model;

class ListenerMessage extends Model
{
    use Moderatable;

    public const TYPES = ['greeting' => 'Pozdrav', 'message' => 'Poruka', 'dedication' => 'Posveta'];

    protected $fillable = ['listener_id', 'type', 'name', 'city', 'country', 'dedicated_to', 'message', 'locale', 'status', 'is_flagged', 'flag_reason', 'ip_hash', 'user_agent', 'moderated_by', 'moderated_at', 'published_at'];

    protected $casts = ['is_flagged' => 'boolean', 'moderated_at' => 'datetime', 'published_at' => 'datetime'];

    public function listener(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Listener::class);
    }
}
