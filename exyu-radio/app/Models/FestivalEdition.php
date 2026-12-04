<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FestivalEdition extends Model
{
    use Auditable, HasTranslations;

    protected $fillable = ['festival_id', 'year', 'starts_on', 'venue', 'poster_media_id', 'notes'];

    protected array $translatable = ['notes'];

    protected $casts = ['starts_on' => 'date'];

    public function festival(): BelongsTo
    {
        return $this->belongsTo(Festival::class);
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'poster_media_id');
    }

    public function performances(): HasMany
    {
        return $this->hasMany(FestivalPerformance::class)->orderByRaw('placement is null')->orderBy('placement')->orderBy('id');
    }

    public function label(): string
    {
        return ($this->festival?->name ?? '?').' '.$this->year;
    }

    public static function options(): array
    {
        return static::with('festival')->get()->sortBy(fn ($e) => $e->festival?->name.$e->year)->mapWithKeys(fn ($e) => [$e->id => $e->label()])->all();
    }
}
