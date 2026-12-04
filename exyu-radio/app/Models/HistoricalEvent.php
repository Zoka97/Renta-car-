<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A dated event in ExYu music history. Date precision: year, month or day. */
class HistoricalEvent extends Model
{
    use Auditable, HasTranslations;

    protected $fillable = ['event_year', 'event_month', 'event_day', 'title', 'body', 'artist_id', 'album_id', 'festival_id', 'place_id', 'media_id', 'source', 'source_url', 'is_published'];

    protected array $translatable = ['title', 'body'];

    protected $casts = ['is_published' => 'boolean'];

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_published', true);
    }

    public function scopeOnDay(Builder $q, int $month, int $day): Builder
    {
        return $q->where('event_month', $month)->where('event_day', $day);
    }

    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class);
    }

    public function album(): BelongsTo
    {
        return $this->belongsTo(Album::class);
    }

    public function festival(): BelongsTo
    {
        return $this->belongsTo(Festival::class);
    }

    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class);
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    /** Human date respecting the stored precision: "1974", "3. 1974.", "12. 3. 1974." */
    public function dateLabel(): string
    {
        if ($this->event_month && $this->event_day) {
            return $this->event_day.'. '.$this->event_month.'. '.$this->event_year.'.';
        }
        if ($this->event_month) {
            return $this->event_month.'. '.$this->event_year.'.';
        }

        return (string) $this->event_year;
    }
}
