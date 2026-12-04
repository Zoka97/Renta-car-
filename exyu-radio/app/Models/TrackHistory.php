<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrackHistory extends Model
{
    protected $table = 'track_history';

    protected $fillable = ['track_id', 'raw_title', 'artist_name', 'track_title', 'source', 'listeners', 'played_at'];

    protected $casts = ['played_at' => 'datetime'];

    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class);
    }
}
