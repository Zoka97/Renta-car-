<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quiz extends Model
{
    use Auditable, HasTranslations;

    protected $fillable = ['title', 'slug', 'description', 'decade', 'is_published'];

    protected array $translatable = ['title', 'description'];

    protected $casts = ['is_published' => 'boolean'];

    public function questions(): HasMany
    {
        return $this->hasMany(QuizQuestion::class)->orderBy('sort_order')->orderBy('id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function url(?string $locale = null): string
    {
        return lroute('quiz', ['slug' => $this->slug], $locale ?? app()->getLocale());
    }
}
