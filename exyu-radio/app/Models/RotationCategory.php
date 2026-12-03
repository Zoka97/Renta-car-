<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Rotation category: a filter over the music library (years/decade, genre, playlist). Only tracks with cleared broadcast rights qualify. */
class RotationCategory extends Model
{
    use Auditable;

    protected $fillable = ['name', 'color', 'share_percent', 'year_from', 'year_to', 'genre_id', 'playlist_id', 'only_votable', 'is_enabled'];

    protected $casts = ['only_votable' => 'boolean', 'is_enabled' => 'boolean'];

    /** Sum of the shares of active categories (should be 100 for percent clocks). */
    public static function shareTotal(): int
    {
        return (int) static::where('is_enabled', true)->sum('share_percent');
    }

    public function genre(): BelongsTo
    {
        return $this->belongsTo(Genre::class);
    }

    public function playlist(): BelongsTo
    {
        return $this->belongsTo(Playlist::class);
    }

    /** Eligible tracks for this category. */
    public function tracks(): Builder
    {
        return Track::query()
            ->where('broadcast_rights', 'cleared')
            ->where(fn ($q) => $q->whereNull('rights_expires_at')->orWhere('rights_expires_at', '>', now()))
            ->when($this->year_from, fn ($q) => $q->where('release_year', '>=', $this->year_from))
            ->when($this->year_to, fn ($q) => $q->where('release_year', '<=', $this->year_to))
            ->when($this->genre_id, fn ($q) => $q->where('genre_id', $this->genre_id))
            ->when($this->only_votable, fn ($q) => $q->where('is_votable', true))
            ->when($this->playlist_id, fn ($q) => $q->whereIn('id', PlaylistTrack::where('playlist_id', $this->playlist_id)->select('track_id')));
    }

    public function describe(): string
    {
        $parts = [];
        if ($this->year_from || $this->year_to) {
            $parts[] = ($this->year_from ?: '…').'–'.($this->year_to ?: '…');
        }
        if ($this->genre) {
            $parts[] = $this->genre->t('name');
        }
        if ($this->playlist) {
            $parts[] = 'plejlista „'.$this->playlist->name.'“';
        }
        if ($this->only_votable) {
            $parts[] = 'samo pesme za glasanje';
        }

        return $parts ? implode(' · ', $parts) : 'cela biblioteka';
    }
}
