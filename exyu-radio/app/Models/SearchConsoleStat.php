<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SearchConsoleStat extends Model
{
    public $timestamps = false;

    protected $fillable = ['date', 'row_hash', 'page', 'query', 'clicks', 'impressions', 'ctr', 'position'];

    protected $casts = ['date' => 'date', 'ctr' => 'float', 'position' => 'float'];
}
