<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** 2.7.0 – an AI proposal for the encyclopedia. Nothing is written to the encyclopedia until an editor applies it. */
class EncyclopediaSuggestion extends Model
{
    public const KINDS = ['new_entity' => 'Nova odrednica', 'fill_fields' => 'Dopuna podataka', 'duplicate' => 'Mogući duplikat'];

    public const STATUSES = ['pending' => 'Čeka pregled', 'applied' => 'Primenjeno', 'rejected' => 'Odbijeno'];

    public const ENTITY_TYPES = ['artist' => 'Izvođač', 'album' => 'Album', 'label' => 'Izdavačka kuća', 'festival' => 'Festival'];

    protected $attributes = ['status' => 'pending', 'confidence' => 0];

    protected $fillable = ['kind', 'entity_type', 'entity_id', 'name', 'dedupe_key', 'payload', 'conflicts', 'sources', 'confidence', 'status', 'origin', 'ai_draft_id', 'ai_run_id', 'applied', 'reviewed_by', 'reviewed_at', 'review_note'];

    protected $casts = ['payload' => 'array', 'conflicts' => 'array', 'sources' => 'array', 'applied' => 'array', 'reviewed_at' => 'datetime'];

    public function entity(): ?Model
    {
        $class = ['artist' => Artist::class, 'album' => Album::class, 'label' => Label::class, 'festival' => Festival::class][$this->entity_type] ?? null;

        return $class && $this->entity_id ? $class::find($this->entity_id) : null;
    }

    public function draft(): BelongsTo
    {
        return $this->belongsTo(AiDraft::class, 'ai_draft_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
