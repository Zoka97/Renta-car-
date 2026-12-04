<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class SeoMetadata extends Model
{
    protected $table = 'seo_metadata';

    protected $fillable = ['locale', 'title', 'description', 'focus_keyword', 'canonical_url', 'og_title', 'og_description', 'og_image_media_id', 'robots_index', 'robots_follow'];

    protected $casts = ['robots_index' => 'boolean', 'robots_follow' => 'boolean'];

    public function seoable(): MorphTo
    {
        return $this->morphTo();
    }

    public function ogImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'og_image_media_id');
    }
}
