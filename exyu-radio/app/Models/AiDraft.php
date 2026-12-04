<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AiDraft extends Model
{
    public const STATUSES = [
        'pending_approval' => 'Čeka odobrenje', 'needs_sources' => 'Nedovoljno izvora – potrebna provera', 'approved' => 'Odobreno (nacrt članka)',
        'published' => 'Objavljeno', 'rejected' => 'Odbijeno',
    ];

    public const TYPES = ['article' => 'Članak', 'fact' => 'Kratka zanimljivost', 'social' => 'Objava za društvene mreže'];

    protected $fillable = ['agent', 'category', 'seo', 'quality', 'checked_at', 'type', 'ai_topic_id', 'ai_run_id', 'status', 'content', 'sources', 'claims', 'related', 'confidence', 'uncertain', 'reviewed_by', 'reviewed_at', 'review_note', 'published_type', 'published_id'];

    protected $casts = ['content' => 'array', 'sources' => 'array', 'claims' => 'array', 'related' => 'array', 'reviewed_at' => 'datetime', 'seo' => 'array', 'quality' => 'array', 'checked_at' => 'datetime'];

    public function scopeAgent($q, string $agent)
    {
        return $q->where('agent', $agent);
    }

    public function article(): ?Article
    {
        return $this->published_type === (new Article)->getMorphClass() && $this->published_id ? Article::withTrashed()->find($this->published_id) : null;
    }

    /** pass / warn / fail – worst state of the quality checks. */
    public function qualityState(): ?string
    {
        $states = collect((array) data_get($this->quality, 'checks', []))->pluck('state');

        return $states->isEmpty() ? null : ($states->contains('fail') ? 'fail' : ($states->contains('warn') ? 'warn' : 'pass'));
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(AiTopic::class, 'ai_topic_id');
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(AiRun::class, 'ai_run_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function published(): MorphTo
    {
        return $this->morphTo();
    }

    public function c(string $locale, string $field, string $default = ''): string
    {
        return (string) data_get($this->content, "$locale.$field", $default);
    }

    public function title(): string
    {
        return $this->c('sr', 'title') ?: $this->c('en', 'title') ?: '(bez naslova)';
    }

    public function confidenceLabel(): string
    {
        return match (true) {
            $this->confidence >= 85 => 'visoka',
            $this->confidence >= 65 => 'srednja',
            default => 'niska',
        };
    }
}
