<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Festival extends Model
{
    use Auditable, HasTranslations;

    protected $fillable = ['name', 'slug', 'city', 'country', 'place_id', 'first_year', 'last_year', 'website', 'logo_media_id', 'description', 'verified_fields', 'researched_at'];

    protected $casts = ['verified_fields' => 'array', 'researched_at' => 'datetime'];

    protected array $translatable = ['description'];

    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class);
    }

    public function logo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'logo_media_id');
    }

    public function editions(): HasMany
    {
        return $this->hasMany(FestivalEdition::class)->orderBy('year');
    }

    public function url(?string $locale = null): string
    {
        return lroute('festival', ['slug' => $this->slug], $locale ?? app()->getLocale());
    }
}
