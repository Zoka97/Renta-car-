<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use Auditable, HasSeo, HasTranslations;

    protected $fillable = ['parent_id', 'name', 'slug', 'description', 'image_media_id', 'sort_order', 'is_active', 'translation_status'];

    protected array $translatable = ['name', 'slug', 'description'];

    protected $casts = ['is_active' => 'boolean', 'translation_status' => 'array'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('sort_order');
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_media_id');
    }

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class);
    }

    public function url(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return lroute('category', ['slug' => $this->t('slug', $locale)], $locale);
    }

    /** IDs of this category and all descendants. */
    public function descendantIds(): array
    {
        $ids = [$this->id];
        foreach ($this->children as $child) {
            $ids = array_merge($ids, $child->descendantIds());
        }

        return $ids;
    }
}
