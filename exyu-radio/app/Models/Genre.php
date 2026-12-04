<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Genre extends Model
{
    use HasTranslations;

    protected $fillable = ['name', 'slug'];

    protected array $translatable = ['name'];

    public function tracks(): HasMany
    {
        return $this->hasMany(Track::class);
    }
}
