<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ThemeEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['theme_slug', 'action', 'from_slug', 'user_id', 'meta'];

    protected $casts = ['meta' => 'array'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
