<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageView extends Model
{
    public $timestamps = false;

    protected $fillable = ['path', 'locale', 'title', 'referrer_host', 'device', 'visitor_hash', 'viewed_on', 'created_at'];

    protected $casts = ['viewed_on' => 'date', 'created_at' => 'datetime'];
}
