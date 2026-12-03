<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Playlist extends Model
{
    use Auditable;

    public const TYPES = ['rotation' => 'Rotacija', 'show' => 'Emisija', 'special' => 'Posebna lista', 'generated' => 'Generisana (automation)'];

    protected $fillable = ['name', 'description', 'type', 'is_public', 'is_fallback', 'generated_by', 'starts_at', 'ends_at', 'report'];

    protected $casts = ['is_public' => 'boolean', 'is_fallback' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'report' => 'array'];

    /** Types an editor can pick by hand (generated schedules come from the generator). */
    public static function manualTypes(): array
    {
        return array_diff_key(self::TYPES, ['generated' => true]);
    }

    public function scopeGenerated($q)
    {
        return $q->where('generated_by', 'generator');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PlaylistTrack::class)->orderBy('position');
    }
}
