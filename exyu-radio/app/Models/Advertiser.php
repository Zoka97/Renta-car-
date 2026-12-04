<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Advertiser extends Model
{
    use Auditable;

    protected $fillable = ['name', 'company', 'contact_name', 'email', 'phone', 'notes', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function advertisements(): HasMany
    {
        return $this->hasMany(Advertisement::class);
    }
}
