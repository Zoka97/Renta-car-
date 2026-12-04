<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Gallery extends Model
{
    use Auditable, HasTranslations;

    protected $fillable = ['title', 'slug', 'description', 'is_published'];

    protected array $translatable = ['title', 'description'];

    protected $casts = ['is_published' => 'boolean'];

    public function media(): BelongsToMany
    {
        return $this->belongsToMany(Media::class, 'gallery_media')->withPivot(['id', 'sort_order', 'caption'])->orderBy('gallery_media.sort_order');
    }
}
