<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PageRevision extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'version', 'is_autosave', 'note', 'data', 'created_at'];

    protected $casts = ['data' => 'array', 'is_autosave' => 'boolean', 'created_at' => 'datetime'];

    public function revisionable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
