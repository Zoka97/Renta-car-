<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A city/town used by the music map (artists' origin, festival locations, historical events). */
class Place extends Model
{
    use Auditable;

    protected $fillable = ['name', 'country', 'lat', 'lng'];

    protected $casts = ['lat' => 'float', 'lng' => 'float'];

    public function artists(): HasMany
    {
        return $this->hasMany(Artist::class, 'origin_place_id');
    }

    public function festivals(): HasMany
    {
        return $this->hasMany(Festival::class);
    }

    public function hasCoordinates(): bool
    {
        return $this->lat !== null && $this->lng !== null;
    }

    public function label(): string
    {
        return $this->name.($this->country ? ', '.$this->country : '');
    }

    public static function options(): array
    {
        return static::orderBy('name')->get()->mapWithKeys(fn ($p) => [$p->id => $p->label()])->all();
    }
}
