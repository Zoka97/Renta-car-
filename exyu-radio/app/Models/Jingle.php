<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

/** Jingle, station ID, sweeper or promo that the generator inserts between songs (as set on the hour clock). */
class Jingle extends Model
{
    use Auditable;

    public const TYPES = ['jingle' => 'Džingl', 'station_id' => 'ID stanice', 'sweeper' => 'Sweeper (prelaz)', 'promo' => 'Promo najava'];

    protected $fillable = ['name', 'type', 'audio_path', 'external_id', 'duration_seconds', 'is_enabled'];

    protected $casts = ['is_enabled' => 'boolean'];

    public function scopeUsable($q, string $type)
    {
        return $q->where('is_enabled', true)->where('type', $type)->where(fn ($w) => $w->whereNotNull('audio_path')->orWhereNotNull('external_id'));
    }
}
