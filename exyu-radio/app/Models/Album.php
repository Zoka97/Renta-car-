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

    protected $fillable = ['musicbrainz_id', 'artist_id', 'title', 'slug', 'release_year', 'label', 'label_id', 'catalog_no', 'format', 'genre_id', 'cover_media_id', 'description', 'verified_fields', 'completeness', 'researched_at', 'type'];

    /** 2.7.5: kind of release (MusicBrainz release-group type). */
    public const TYPES = ['album' => 'Studijski album', 'ep' => 'EP', 'single' => 'Singl', 'compilation' => 'Kompilacija', 'live' => 'Album uživo', 'soundtrack' => 'Filmska muzika'];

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

    /** 2.7.5: full tracklist in release order (album_track), including songs whose original album is another one (compilations). */
    public function tracklist(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Track::class, 'album_track')->withPivot(['position', 'disc'])->withTimestamps()
            ->orderByRaw('album_track.disc IS NULL')->orderBy('album_track.disc')->orderByRaw('album_track.position IS NULL')->orderBy('album_track.position')->orderBy('tracks.title');
    }

    /** Songs of the album for display: the release order when known, otherwise the songs whose original album this is. */
    public function songs(): \Illuminate\Support\Collection
    {
        $list = $this->tracklist;

        return $list->isNotEmpty() ? $list->merge($this->tracks->diff($list)) : $this->tracks;
    }

    public function facts(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(EncyclopediaFact::class, 'subject')->orderBy('sort_order')->orderBy('id');
    }

    public function articles(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'article_entities', 'entity_id', 'article_id')->wherePivot('entity_type', 'album');
    }

    public function typeLabel(): ?string
    {
        return $this->type && isset(self::TYPES[$this->type]) ? __(self::TYPES[$this->type]) : null;
    }

    public function totalSeconds(): int
    {
        return (int) $this->songs()->sum('duration_seconds');
    }

    public function url(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return lroute('album', ['slug' => $this->slug], $locale);
    }
}
