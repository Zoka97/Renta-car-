<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vote extends Model
{
    public $timestamps = false;

    protected $fillable = ['track_id', 'listener_id', 'voter_hash', 'ip_hash', 'period_week', 'period_month', 'created_at'];

    protected $casts = ['created_at' => 'datetime'];

    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class);
    }
}
