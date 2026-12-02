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

    protected $fillable = ['artist_id', 'title', 'slug', 'release_year', 'label', 'genre_id', 'cover_media_id', 'description'];

    protected array $translatable = ['description'];

    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class);
    }

    public function genre(): BelongsTo
    {
        return $this->belongsTo(Genre::class);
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
