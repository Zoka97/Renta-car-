<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotFoundLog extends Model
{
    protected $fillable = ['path', 'referrer', 'hits', 'is_ignored', 'last_seen_at'];

    protected $casts = ['is_ignored' => 'boolean', 'last_seen_at' => 'datetime'];
}
