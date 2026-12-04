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

    protected $fillable = ['musicbrainz_id', 'name', 'slug', 'kind', 'bio', 'country', 'city', 'origin_place_id', 'active_from', 'active_to', 'image_media_id', 'website', 'aliases',
        'roles', 'birth_year', 'birth_date', 'birth_place', 'death_year', 'death_date', 'awards', 'trivia', 'top_songs', 'verified_fields', 'completeness', 'researched_at'];

    protected array $translatable = ['bio', 'awards', 'trivia'];

    protected $casts = ['birth_date' => 'date', 'death_date' => 'date', 'top_songs' => 'array', 'verified_fields' => 'array', 'researched_at' => 'datetime'];

    /** 2.7.0: roles of people in the encyclopedia (categories of the completeness report). */
    public const ROLES = [
        'singer' => 'Pevač', 'female_singer' => 'Pevačica', 'composer' => 'Kompozitor', 'lyricist' => 'Tekstopisac', 'arranger' => 'Aranžer',
        'producer' => 'Producent', 'guitarist' => 'Gitarista', 'bassist' => 'Basista', 'drummer' => 'Bubnjar', 'keyboardist' => 'Klavijaturista',
        'personality' => 'Istorijska ličnost (urednik, organizator, novinar…)',
    ];

    /** @return string[] role keys */
    protected static function booted(): void
    {
        // 2.7.2: normalised key for the public archive search (diacritics, đ → dj, aliases).
        static::saving(function (Artist $m) {
            $m->search_key = \App\Services\ArchiveSearch::key((string) $m->name, $m->aliases);
        });
    }

    public function roleList(): array
    {
        return array_values(array_intersect(array_map('trim', explode(',', (string) $this->roles)), array_keys(self::ROLES)));
    }

    public function sources(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(EncyclopediaSource::class, 'subject')->orderByDesc('reliability');
    }

    public function videos(): HasMany
    {
        return $this->hasMany(VideoEmbed::class)->where('status', 'verified')->latest('id');
    }

    /** Published articles about this artist (2.7.0, linked by the AI agents or editors). */
    public function articles(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'article_entities', 'entity_id', 'article_id')->wherePivot('entity_type', 'artist')
            ->where('articles.status', 'published')->orderByDesc('articles.published_at');
    }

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
