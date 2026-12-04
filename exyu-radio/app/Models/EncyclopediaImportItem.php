<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One step of the MusicBrainz import queue (2.7.1). */
class EncyclopediaImportItem extends Model
{
    public const TYPES = ['match' => 'Povezivanje postojećeg izvođača', 'search' => 'Pretraga po državi', 'artist' => 'Izvođač', 'albums' => 'Diskografija', 'release_group' => 'Album i pesme', 'cover' => 'Omot albuma', 'artist_image' => 'Fotografija izvođača', 'appearances' => 'Kompilacije i druga izdanja', 'song_facts' => 'Zanimljivosti o pesmi', 'album_facts' => 'Zanimljivosti o albumu'];

    /** Image steps whose result waits for the editor (review mode, 2.7.4). */
    public function scopeImagesForReview($q)
    {
        return $q->whereIn('type', ['cover', 'artist_image'])->where('status', 'done')->where('result', 'like', '%"state":"review"%');
    }

    protected $attributes = ['source' => 'musicbrainz', 'status' => 'pending', 'priority' => 50, 'attempts' => 0];

    protected $fillable = ['source', 'type', 'external_id', 'label', 'priority', 'status', 'attempts', 'error', 'result', 'done_at'];

    protected function casts(): array
    {
        return ['result' => 'array', 'done_at' => 'datetime'];
    }
}
