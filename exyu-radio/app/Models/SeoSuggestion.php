<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Output of the AI SEO agent. Nothing is changed on the site until a person applies it. */
class SeoSuggestion extends Model
{
    public const KINDS = ['meta' => 'SEO naslov i opis', 'alt' => 'ALT tekst slike', 'duplicate' => 'Mogući duplikat'];

    public const STATUSES = ['pending' => 'Čeka odluku', 'applied' => 'Primenjeno', 'dismissed' => 'Odbačeno'];

    protected $fillable = ['kind', 'subject_type', 'subject_id', 'locale', 'payload', 'status', 'ai_run_id', 'decided_by', 'decided_at'];

    protected $casts = ['payload' => 'array', 'decided_at' => 'datetime'];

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(AiRun::class, 'ai_run_id');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function scopePending($q)
    {
        return $q->where('status', 'pending');
    }
}
