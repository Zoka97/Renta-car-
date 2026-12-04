<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One real listener count read from the streaming server. No row is written when the server could not be read. */
class ListenerSnapshot extends Model
{
    public $timestamps = false;

    protected $fillable = ['sampled_at', 'listeners', 'source'];

    protected $casts = ['sampled_at' => 'datetime'];
}
