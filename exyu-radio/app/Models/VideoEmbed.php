<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** 2.7.0 – an official video embed (never a downloaded copy), checked through the provider's oEmbed endpoint. */
class VideoEmbed extends Model
{
    protected $fillable = ['provider', 'video_id', 'url', 'title', 'channel', 'is_official', 'status', 'checked_at', 'artist_id', 'owner_type', 'owner_id'];

    protected $casts = ['is_official' => 'boolean', 'checked_at' => 'datetime'];

    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class);
    }

    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    public function embedUrl(): string
    {
        return $this->provider === 'vimeo' ? 'https://player.vimeo.com/video/'.$this->video_id : 'https://www.youtube-nocookie.com/embed/'.$this->video_id;
    }
}
