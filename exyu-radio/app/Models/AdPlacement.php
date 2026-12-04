<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdPlacement extends Model
{
    use Auditable;

    protected $fillable = ['code', 'name', 'description', 'width', 'height', 'is_active', 'adsense_slot'];

    protected $casts = ['is_active' => 'boolean'];

    public function advertisements(): HasMany
    {
        return $this->hasMany(Advertisement::class);
    }
}
