<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AiRun extends Model
{
    protected $fillable = ['agent', 'task', 'status', 'subject_type', 'subject_id', 'model', 'input_tokens', 'output_tokens', 'web_searches', 'cost_usd', 'duration_ms', 'summary', 'error', 'transcript', 'triggered_by'];

    protected $casts = ['transcript' => 'array', 'cost_usd' => 'decimal:5'];

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }
}
