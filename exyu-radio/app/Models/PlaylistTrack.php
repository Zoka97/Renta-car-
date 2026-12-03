<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlaylistTrack extends Model
{
    protected $fillable = ['playlist_id', 'track_id', 'jingle_id', 'position', 'scheduled_at', 'rotation_category_id', 'duration_estimated'];

    protected $casts = ['scheduled_at' => 'datetime', 'duration_estimated' => 'boolean'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(RotationCategory::class, 'rotation_category_id');
    }

    public function playlist(): BelongsTo
    {
        return $this->belongsTo(Playlist::class);
    }

    public function jingle(): BelongsTo
    {
        return $this->belongsTo(Jingle::class);
    }

    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class);
    }
}
