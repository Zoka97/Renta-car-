<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Track extends Model
{
    use Auditable;

    protected $fillable = ['artist_id', 'album_id', 'genre_id', 'title', 'slug', 'release_year', 'duration_seconds', 'cover_media_id', 'match_key', 'is_votable', 'broadcast_rights', 'is_requestable', 'rights_expires_at', 'aliases', 'external_id', 'audio_path', 'composer', 'lyricist', 'arranger', 'verified_fields', 'musicbrainz_id', 'origin', 'work_mbid'];

    protected array $auditExclude = ['play_count', 'last_played_at', 'sync_status', 'synced_at', 'sync_error'];

    protected $casts = ['is_votable' => 'boolean', 'is_requestable' => 'boolean', 'last_played_at' => 'datetime', 'rights_expires_at' => 'date', 'synced_at' => 'datetime', 'verified_fields' => 'array'];

    public const RIGHTS = ['cleared' => 'Odobreno za emitovanje', 'restricted' => 'Ograničeno / nije dozvoljeno', 'unknown' => 'Nepoznato (nije provereno)'];

    /** Audio file status: only "available" is confirmed by the streaming server (provider sync). */
    public const AUDIO = ['none' => 'Nema audio fajla', 'linked' => 'Povezan (nije provereno)', 'available' => 'Dostupan na serveru', 'missing' => 'Nedostaje na serveru'];

    public const SYNC = ['not_synced' => 'Nije sinhronizovano', 'synced' => 'Sinhronizovano', 'changed' => 'Izmenjeno posle sinhronizacije', 'error' => 'Greška u sinhronizaciji'];

    /** Fields that, when edited after a sync, make the track differ from the streaming system. */
    public const SYNCED_FIELDS = ['title', 'artist_id', 'album_id', 'genre_id', 'release_year', 'duration_seconds', 'external_id', 'audio_path'];

    protected static function booted(): void
    {
        static::saving(function (Track $t) {
            $artist = $t->artist ?? Artist::find($t->artist_id);
            $t->match_key = static::makeMatchKey($artist?->name ?? '', $t->title);
            $t->search_credits = \App\Services\ArchiveSearch::credits($t->composer, $t->lyricist, $t->arranger, $t->aliases);
            if ($t->isDirty(['audio_path', 'external_id']) && ! $t->isDirty('audio_status')) {
                $t->audio_status = filled($t->audio_path) || filled($t->external_id) ? 'linked' : 'none';
            }
            if ($t->exists && $t->sync_status === 'synced' && ! $t->isDirty('sync_status') && $t->isDirty(self::SYNCED_FIELDS)) {
                $t->sync_status = 'changed';
            }
        });
        // Internal catalogue ID, stable for the life of the track: EXYU-TRACK-000001.
        static::created(function (Track $t) {
            if (! $t->code) {
                $t->forceFill(['code' => static::codeFor($t->id)])->saveQuietly();
            }
        });
    }

    public static function codeFor(int $id): string
    {
        return sprintf('EXYU-TRACK-%06d', $id);
    }

    /** Songs of the radio library (not catalogue entries imported for the encyclopedia, 2.7.1). */
    public function scopeLibrary($q)
    {
        return $q->whereNull('origin');
    }

    /** Decade filter, e.g. 1980 → 1980–1989. */
    public function scopeDecade($q, int $decade)
    {
        return $q->whereBetween('release_year', [$decade, $decade + 9]);
    }

    /** Normalised "artist - title" key used to match stream metadata to archive tracks. */
    public static function makeMatchKey(string $artist, string $title): string
    {
        $norm = fn ($s) => trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii(str_replace(['đ', 'Đ'], ['dj', 'Dj'], $s)))));

        return mb_substr($norm($artist).'|'.$norm(preg_replace('/\s*[\(\[].*?[\)\]]\s*/', ' ', $title)), 0, 191);
    }

    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class);
    }

    public function album(): BelongsTo
    {
        return $this->belongsTo(Album::class);
    }

    public function genre(): BelongsTo
    {
        return $this->belongsTo(Genre::class);
    }

    /** 2.7.5: every release the song is on (its own album and compilations, festival records, reissues). */
    public function releases(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Album::class, 'album_track')->withPivot(['position', 'disc'])->withTimestamps()
            ->orderByRaw('albums.release_year IS NULL')->orderBy('albums.release_year')->orderBy('albums.title');
    }

    public function facts(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(EncyclopediaFact::class, 'subject')->orderBy('sort_order')->orderBy('id');
    }

    public function articles(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'article_entities', 'entity_id', 'article_id')->wherePivot('entity_type', 'track');
    }

    public function performances(): HasMany
    {
        return $this->hasMany(FestivalPerformance::class);
    }

    /** Public page of the song (2.7.5). */
    public function url(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return lroute('song', ['slug' => $this->slug], $locale);
    }

    public function panelUrl(?string $locale = null): string
    {
        return lroute('song.panel', ['track' => $this->id], $locale ?? app()->getLocale());
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    public function history(): HasMany
    {
        return $this->hasMany(TrackHistory::class);
    }

    /**
     * Data that is deleted together with the track (foreign keys with ON DELETE CASCADE). Label => count, only non-zero.
     * Broadcast history, requests, festival performances and chart snapshots are kept (the link is cleared).
     */
    public function deletionImpact(): array
    {
        $counts = [
            'glasova slušalaca' => \DB::table('votes')->where('track_id', $this->id)->count(),
            'stavki u plejlistama' => \DB::table('playlist_tracks')->where('track_id', $this->id)->count(),
            'omiljenih kod slušalaca' => \DB::table('listener_favorites')->where('track_id', $this->id)->count(),
            'stavki u redu za emitovanje' => \DB::table('request_queue')->where('track_id', $this->id)->count(),
            'izbora za pesmu dana' => \DB::table('songs_of_day')->where('track_id', $this->id)->count(),
        ];

        return array_filter($counts);
    }

    public function coverUrl(): ?string
    {
        $media = $this->cover ?? $this->album?->cover;

        return $media?->url(isset($media->variants['medium']) ? 'medium' : null);
    }

    public function label(): string
    {
        return ($this->artist?->name ? $this->artist->name.' – ' : '').$this->title;
    }

    public function durationLabel(): ?string
    {
        return $this->duration_seconds ? sprintf('%d:%02d', intdiv($this->duration_seconds, 60), $this->duration_seconds % 60) : null;
    }

    public function favoritedBy(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Listener::class, 'listener_favorites');
    }
}
