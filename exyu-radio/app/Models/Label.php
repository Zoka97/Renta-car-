<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Record label (izdavačka kuća). */
class Label extends Model
{
    use Auditable, HasTranslations;

    protected $fillable = ['musicbrainz_id', 'name', 'slug', 'city', 'country', 'founded_year', 'defunct_year', 'website', 'logo_media_id', 'description', 'verified_fields', 'researched_at'];

    protected $casts = ['verified_fields' => 'array', 'researched_at' => 'datetime'];

    protected array $translatable = ['description'];

    public function logo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'logo_media_id');
    }

    public function albums(): HasMany
    {
        return $this->hasMany(Album::class)->orderBy('release_year');
    }

    public function url(?string $locale = null): string
    {
        return lroute('label', ['slug' => $this->slug], $locale ?? app()->getLocale());
    }
}
