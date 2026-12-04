<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FestivalPerformance extends Model
{
    use Auditable;

    protected $fillable = ['festival_edition_id', 'artist_id', 'track_id', 'song_title', 'placement', 'award'];

    public function edition(): BelongsTo
    {
        return $this->belongsTo(FestivalEdition::class, 'festival_edition_id');
    }

    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class);
    }

    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class);
    }

    public function songTitle(): ?string
    {
        return $this->track?->title ?? $this->song_title;
    }
}
