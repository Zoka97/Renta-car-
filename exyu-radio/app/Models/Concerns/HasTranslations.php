<?php

namespace App\Models\Concerns;

/**
 * Stores translatable attributes as JSON objects keyed by locale, e.g. {"sr": "...", "en": "..."}.
 * Declare `protected array $translatable = ['title', ...]` on the model.
 */
trait HasTranslations
{
    public function initializeHasTranslations(): void
    {
        foreach ($this->getTranslatableAttributes() as $attr) {
            if (! isset($this->casts[$attr])) {
                $this->casts[$attr] = 'array';
            }
        }
    }

    public function getTranslatableAttributes(): array
    {
        return property_exists($this, 'translatable') ? $this->translatable : [];
    }

    /** Translated value for the given (or current) locale, with fallback to the default locale. */
    public function t(string $attr, ?string $locale = null, bool $fallback = true): mixed
    {
        $locale ??= app()->getLocale();
        $values = $this->getAttribute($attr);
        if (! is_array($values)) {
            return $values;
        }
        $value = $values[$locale] ?? null;
        if (($value === null || $value === '' || $value === []) && $fallback) {
            $default = config('exyu.default_locale', 'sr');
            $value = $values[$default] ?? null;
            if ($value === null || $value === '') {
                foreach ($values as $v) {
                    if ($v !== null && $v !== '') {
                        return $v;
                    }
                }
            }
        }

        return $value;
    }

    public function hasTranslation(string $attr, string $locale): bool
    {
        $values = $this->getAttribute($attr);

        return is_array($values) && isset($values[$locale]) && $values[$locale] !== '' && $values[$locale] !== [];
    }

    public function setTranslation(string $attr, string $locale, mixed $value): static
    {
        $values = $this->getAttribute($attr);
        $values = is_array($values) ? $values : [];
        $values[$locale] = $value;
        $this->setAttribute($attr, $values);

        return $this;
    }

    public function translationStatus(string $locale): string
    {
        $status = $this->translation_status[$locale] ?? null;
        if ($status) {
            return $status;
        }
        $first = $this->getTranslatableAttributes()[0] ?? null;

        return $first && $this->hasTranslation($first, $locale) ? 'translated' : 'missing';
    }

    /** Query helper: where JSON attribute for a locale equals a value. */
    public function scopeWhereTranslation($query, string $attr, string $value, ?string $locale = null)
    {
        $locale ??= app()->getLocale();

        return $query->where("{$attr}->{$locale}", $value);
    }

    public function scopeWhereTranslationLike($query, string $attr, string $term)
    {
        return $query->where(function ($q) use ($attr, $term) {
            foreach (array_keys(config('exyu.locales')) as $loc) {
                $q->orWhere("{$attr}->{$loc}", 'like', '%'.$term.'%');
            }
        });
    }
}
