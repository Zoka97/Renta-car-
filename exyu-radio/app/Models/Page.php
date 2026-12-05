<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasRevisions;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Page extends Model
{
    use Auditable, HasRevisions, HasSeo, HasTranslations, Publishable, SoftDeletes;

    protected $fillable = ['parent_id', 'title', 'slug', 'blocks', 'template', 'status', 'published_at', 'show_in_sitemap', 'is_system', 'system_key', 'custom_fields', 'translation_status', 'author_id', 'version'];

    protected array $translatable = ['title', 'slug', 'blocks'];

    protected array $revisionable = ['parent_id', 'title', 'slug', 'blocks', 'template', 'status', 'published_at', 'show_in_sitemap', 'custom_fields', 'translation_status'];

    protected array $auditExclude = ['blocks'];

    protected $casts = ['published_at' => 'datetime', 'show_in_sitemap' => 'boolean', 'is_system' => 'boolean', 'custom_fields' => 'array', 'translation_status' => 'array'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Page::class, 'parent_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** Full slug path including parents, e.g. "o-nama/tim". */
    public function path(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $parts = [$this->t('slug', $locale)];
        $p = $this->parent;
        $guard = 0;
        while ($p && $guard++ < 10) {
            array_unshift($parts, $p->t('slug', $locale));
            $p = $p->parent;
        }

        return implode('/', $parts);
    }

    public function url(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return lroute('page', ['path' => $this->path($locale)], $locale);
    }
}
