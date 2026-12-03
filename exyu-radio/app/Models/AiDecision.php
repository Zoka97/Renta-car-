<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AiDecision extends Model
{
    public const LABELS = [
        'approve' => 'Odobreno', 'reject' => 'Odbijeno', 'escalate' => 'Prosleđeno moderatoru', 'queue' => 'U redu za emitovanje',
        'not_found' => 'Nije u biblioteci', 'unavailable' => 'Nije dostupno za emitovanje', 'duplicate' => 'Već u redu', 'limit' => 'Pravilo/limit',
        'suggest_approve' => 'Predlog: odobri', 'suggest_reject' => 'Predlog: odbij', 'suggest_queue' => 'Predlog: u red',
    ];

    protected $fillable = ['agent', 'ai_run_id', 'subject_type', 'subject_id', 'category', 'decision', 'confidence', 'reason', 'mode', 'source', 'applied', 'previous_status', 'payload', 'override_decision', 'overridden_by', 'overridden_at', 'override_note'];

    protected $casts = ['applied' => 'boolean', 'payload' => 'array', 'overridden_at' => 'datetime', 'confidence' => 'float'];

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(AiRun::class, 'ai_run_id');
    }

    public function overrider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'overridden_by');
    }

    public function label(): string
    {
        return self::LABELS[$this->decision] ?? $this->decision;
    }
}
