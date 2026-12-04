<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizQuestion extends Model
{
    use HasTranslations;

    protected $fillable = ['quiz_id', 'question', 'options', 'correct', 'explanation', 'sort_order'];

    protected array $translatable = ['question', 'options', 'explanation'];

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /** Answers for the locale (stored one per line). */
    public function answers(?string $locale = null): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->t('options', $locale))), fn ($a) => $a !== ''));
    }
}
