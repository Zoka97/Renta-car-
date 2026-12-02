<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Playlist extends Model
{
    use Auditable;

    public const TYPES = ['rotation' => 'Rotacija', 'show' => 'Emisija', 'special' => 'Posebna lista'];

    protected $fillable = ['name', 'description', 'type', 'is_public'];

    protected $casts = ['is_public' => 'boolean'];

    public function items(): HasMany
    {
        return $this->hasMany(PlaylistTrack::class)->orderBy('position');
    }
}
