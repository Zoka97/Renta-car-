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

    protected $fillable = ['artist_id', 'album_id', 'genre_id', 'title', 'slug', 'release_year', 'duration_seconds', 'cover_media_id', 'match_key', 'is_votable', 'broadcast_rights', 'is_requestable', 'rights_expires_at', 'aliases', 'external_id'];

    protected array $auditExclude = ['play_count', 'last_played_at'];

    protected $casts = ['is_votable' => 'boolean', 'is_requestable' => 'boolean', 'last_played_at' => 'datetime', 'rights_expires_at' => 'date'];

    public const RIGHTS = ['cleared' => 'Odobreno za emitovanje', 'restricted' => 'Ograničeno / nije dozvoljeno', 'unknown' => 'Nepoznato (nije provereno)'];

    protected static function booted(): void
    {
        static::saving(function (Track $t) {
            $artist = $t->artist ?? Artist::find($t->artist_id);
            $t->match_key = static::makeMatchKey($artist?->name ?? '', $t->title);
        });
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
