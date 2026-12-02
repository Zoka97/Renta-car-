<?php

namespace App\Models\Concerns;

use App\Models\SeoMetadata;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasSeo
{
    public function seo(): MorphMany
    {
        return $this->morphMany(SeoMetadata::class, 'seoable');
    }

    public function seoFor(?string $locale = null): ?SeoMetadata
    {
        $locale ??= app()->getLocale();

        return $this->relationLoaded('seo')
            ? $this->seo->firstWhere('locale', $locale)
            : $this->seo()->where('locale', $locale)->first();
    }

    public function saveSeo(array $byLocale): void
    {
        foreach ($byLocale as $locale => $data) {
            if (! array_key_exists($locale, config('exyu.locales'))) {
                continue;
            }
            $data = array_intersect_key($data, array_flip(['title', 'description', 'focus_keyword', 'canonical_url', 'og_title', 'og_description', 'og_image_media_id', 'robots_index', 'robots_follow']));
            $data['robots_index'] = (bool) ($data['robots_index'] ?? true);
            $data['robots_follow'] = (bool) ($data['robots_follow'] ?? true);
            $this->seo()->updateOrCreate(['locale' => $locale], $data);
        }
    }

    public static function bootHasSeo(): void
    {
        static::deleting(function ($model) {
            if (! method_exists($model, 'isForceDeleting') || $model->isForceDeleting()) {
                $model->seo()->delete();
            }
        });
    }
}
