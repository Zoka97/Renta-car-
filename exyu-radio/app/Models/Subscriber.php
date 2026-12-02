<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subscriber extends Model
{
    protected $fillable = ['email', 'name', 'locale', 'status', 'token', 'confirmed_at', 'unsubscribed_at', 'ip_hash'];

    protected $casts = ['confirmed_at' => 'datetime', 'unsubscribed_at' => 'datetime'];
}
