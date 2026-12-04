<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RotationSchedule extends Model
{
    public $timestamps = false;

    protected $table = 'rotation_schedule';

    protected $fillable = ['weekday', 'hour', 'rotation_clock_id'];

    public function clock(): BelongsTo
    {
        return $this->belongsTo(RotationClock::class, 'rotation_clock_id');
    }
}
