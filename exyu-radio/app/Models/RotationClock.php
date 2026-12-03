<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** Hour template ("clock"): ordered category slots repeated until the hour is filled. */
class RotationClock extends Model
{
    use Auditable;

    protected $fillable = ['name', 'slots'];

    protected $casts = ['slots' => 'array'];

    public function categories(): Collection
    {
        $cats = RotationCategory::whereIn('id', (array) $this->slots)->get()->keyBy('id');

        return collect((array) $this->slots)->map(fn ($id) => $cats[$id] ?? null)->filter()->values();
    }
}
