<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Artist extends Model
{
    use Auditable, HasSeo, HasTranslations;

    protected $fillable = ['name', 'slug', 'bio', 'country', 'city', 'active_from', 'active_to', 'image_media_id', 'website', 'aliases'];

    protected array $translatable = ['bio'];

    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_media_id');
    }

    public function albums(): HasMany
    {
        return $this->hasMany(Album::class)->orderBy('release_year');
    }

    public function tracks(): HasMany
    {
        return $this->hasMany(Track::class);
    }

    public function url(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return lroute('artist', ['slug' => $this->slug], $locale);
    }
}
