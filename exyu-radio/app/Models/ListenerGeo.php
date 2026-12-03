<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Daily per-country/city aggregate (no IP addresses are stored). */
class ListenerGeo extends Model
{
    public $timestamps = false;

    protected $table = 'listener_geo';

    protected $fillable = ['day', 'country_code', 'city', 'samples', 'listener_samples', 'connected_seconds', 'sessions'];

    protected $casts = ['day' => 'date'];
}
