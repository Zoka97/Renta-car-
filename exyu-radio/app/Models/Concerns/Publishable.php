<?php

namespace App\Models\Concerns;

trait Publishable
{
    /** Published and visible now (scheduled items become visible automatically once their time comes). */
    public function scopePublished($query)
    {
        return $query->whereIn($this->getTable().'.status', ['published', 'scheduled'])
            ->whereNotNull($this->getTable().'.published_at')
            ->where($this->getTable().'.published_at', '<=', now());
    }

    /** Published + translation published for the locale (default locale is always shown). */
    public function scopeVisibleIn($query, ?string $locale = null)
    {
        $locale ??= app()->getLocale();
        $query->published();
        if ($locale !== config('exyu.default_locale')) {
            $query->where($this->getTable().'.translation_status->'.$locale, 'published');
        }

        return $query;
    }

    public function isLive(): bool
    {
        return in_array($this->status, ['published', 'scheduled'], true)
            && $this->published_at !== null && $this->published_at->lte(now());
    }

    public function effectiveStatus(): string
    {
        if ($this->status === 'scheduled' && $this->published_at?->lte(now())) {
            return 'published';
        }

        return $this->status;
    }

    /** Visible in a given locale = live + translation published (or default locale). */
    public function isVisibleIn(string $locale): bool
    {
        if (! $this->isLive()) {
            return false;
        }
        if ($locale === config('exyu.default_locale')) {
            return true;
        }

        return ($this->translation_status[$locale] ?? null) === 'published';
    }
}
