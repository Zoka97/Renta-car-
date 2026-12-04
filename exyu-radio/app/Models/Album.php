<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Album extends Model
{
    use Auditable, HasTranslations;

    protected $fillable = ['musicbrainz_id', 'artist_id', 'title', 'slug', 'release_year', 'label', 'label_id', 'catalog_no', 'format', 'genre_id', 'cover_media_id', 'description', 'verified_fields', 'completeness', 'researched_at'];

    protected array $translatable = ['description'];

    protected $casts = ['verified_fields' => 'array', 'researched_at' => 'datetime'];

    protected static function booted(): void
    {
        // 2.7.2: normalised key for the public archive search (diacritics, đ → dj, aliases).
        static::saving(function (Album $m) {
            $m->search_key = \App\Services\ArchiveSearch::key((string) $m->title);
        });
    }

    public function sources(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(EncyclopediaSource::class, 'subject')->orderByDesc('reliability');
    }

    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class);
    }

    public function genre(): BelongsTo
    {
        return $this->belongsTo(Genre::class);
    }

    public function recordLabel(): BelongsTo
    {
        return $this->belongsTo(Label::class, 'label_id');
    }

    /** Label name: linked label first, then the free-text label. */
    public function labelName(): ?string
    {
        return $this->recordLabel?->name ?? $this->label;
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    public function tracks(): HasMany
    {
        return $this->hasMany(Track::class)->orderBy('title');
    }

    public function url(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return lroute('album', ['slug' => $this->slug], $locale);
    }
}
