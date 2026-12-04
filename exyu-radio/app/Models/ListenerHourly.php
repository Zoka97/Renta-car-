<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ListenerHourly extends Model
{
    public $timestamps = false;

    protected $table = 'listener_hourly';

    protected $fillable = ['hour', 'samples', 'avg_listeners', 'peak_listeners', 'listener_minutes'];

    protected $casts = ['hour' => 'datetime', 'avg_listeners' => 'float', 'listener_minutes' => 'float'];
}
