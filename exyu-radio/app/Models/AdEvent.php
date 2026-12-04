<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdEvent extends Model
{
    public $timestamps = false;

    protected $fillable = ['advertisement_id', 'type', 'occurred_on', 'ip_hash', 'page_path', 'created_at'];

    protected $casts = ['occurred_on' => 'date', 'created_at' => 'datetime'];

    public function advertisement(): BelongsTo
    {
        return $this->belongsTo(Advertisement::class);
    }
}
