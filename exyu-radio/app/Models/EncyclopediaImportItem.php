<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One step of the MusicBrainz import queue (2.7.1). */
class EncyclopediaImportItem extends Model
{
    public const TYPES = ['match' => 'Povezivanje postojećeg izvođača', 'search' => 'Pretraga po državi', 'artist' => 'Izvođač', 'albums' => 'Diskografija', 'release_group' => 'Album i pesme'];

    protected $attributes = ['source' => 'musicbrainz', 'status' => 'pending', 'priority' => 50, 'attempts' => 0];

    protected $fillable = ['source', 'type', 'external_id', 'label', 'priority', 'status', 'attempts', 'error', 'result', 'done_at'];

    protected function casts(): array
    {
        return ['result' => 'array', 'done_at' => 'datetime'];
    }
}
