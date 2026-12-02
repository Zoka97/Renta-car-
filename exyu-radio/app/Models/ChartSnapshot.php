<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChartSnapshot extends Model
{
    protected $fillable = ['period_type', 'period_key', 'total_votes'];

    public function entries(): HasMany
    {
        return $this->hasMany(ChartSnapshotEntry::class)->orderBy('position');
    }
}
