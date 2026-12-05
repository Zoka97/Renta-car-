<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class HomeSection extends Model
{
    use Auditable, HasTranslations;

    protected $fillable = ['type', 'title', 'subtitle', 'content', 'settings', 'draft', 'is_active', 'sort_order'];

    protected array $translatable = ['title', 'subtitle', 'content'];

    protected $casts = ['settings' => 'array', 'draft' => 'array', 'is_active' => 'boolean'];

    public function setting(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings, $key, $default);
    }

    /** 2.8.0: when "review first" is on, admin changes are kept as a draft until published. */
    public static function reviewFirst(): bool
    {
        return (bool) setting('homepage.review_first', false);
    }

    /** Save the changes directly, or – with "review first" – into the draft. */
    public function stage(array $attributes): void
    {
        if (self::reviewFirst()) {
            $this->draft = array_merge((array) $this->draft, $attributes);
            $this->save();

            return;
        }
        $this->fill($attributes)->save();
    }

    /** A copy of the section as it will look once its draft is published (not saved). */
    public function withDraft(): static
    {
        $copy = clone $this;
        if ($this->draft) {
            $copy->fill($this->draft);
        }

        return $copy;
    }

    public function publishDraft(): void
    {
        if ($this->draft) {
            $this->fill($this->draft);
            $this->draft = null;
            $this->save();
        }
    }
}
