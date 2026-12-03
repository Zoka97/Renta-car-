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

    protected $fillable = ['name', 'slug', 'kind', 'bio', 'country', 'city', 'origin_place_id', 'active_from', 'active_to', 'image_media_id', 'website', 'aliases'];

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

    public function originPlace(): BelongsTo
    {
        return $this->belongsTo(Place::class, 'origin_place_id');
    }

    /** Members of this band (artist_members.band_id = this). */
    public function members(): HasMany
    {
        return $this->hasMany(ArtistMember::class, 'band_id')->orderBy('sort_order')->orderBy('from_year');
    }

    /** Bands this artist played in. */
    public function memberships(): HasMany
    {
        return $this->hasMany(ArtistMember::class, 'member_id')->orderBy('from_year');
    }

    public function performances(): HasMany
    {
        return $this->hasMany(FestivalPerformance::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(HistoricalEvent::class)->where('is_published', true)->orderBy('event_year')->orderBy('event_month')->orderBy('event_day');
    }

    public function archiveItems(): HasMany
    {
        return $this->hasMany(ArchiveItem::class)->where('is_published', true)->orderBy('year');
    }

    public static function options(?string $kind = null): array
    {
        return static::when($kind, fn ($q) => $q->where('kind', $kind))->orderBy('name')->pluck('name', 'id')->all();
    }

    public function url(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return lroute('artist', ['slug' => $this->slug], $locale);
    }
}
