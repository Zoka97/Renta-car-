<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SongOfDay extends Model
{
    use Auditable, HasTranslations;

    protected $table = 'songs_of_day';

    protected $fillable = ['day', 'track_id', 'note', 'is_auto', 'chosen_by'];

    protected array $translatable = ['note'];

    protected $casts = ['day' => 'date', 'is_auto' => 'boolean'];

    /** Stored as a plain date (Y-m-d) so the unique index and lookups match on every database. */
    public function setDayAttribute(mixed $value): void
    {
        $this->attributes['day'] = \Illuminate\Support\Carbon::parse($value)->toDateString();
    }

    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class);
    }

    public function chooser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'chosen_by');
    }

    public static function today(): ?self
    {
        return static::with('track.artist', 'track.album.cover', 'track.cover')->whereDate('day', today())->first();
    }
}
