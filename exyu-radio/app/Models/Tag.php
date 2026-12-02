<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tag extends Model
{
    use HasTranslations;

    protected $fillable = ['name', 'slug'];

    protected array $translatable = ['name', 'slug'];

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class);
    }

    public function url(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return lroute('tag', ['slug' => $this->t('slug', $locale)], $locale);
    }
}
