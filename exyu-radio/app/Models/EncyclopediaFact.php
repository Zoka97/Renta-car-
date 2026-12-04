<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * 2.7.5 – a short fact about a song or album shown to listeners ("Zanimljivosti").
 * Every fact comes from a structured open source (MusicBrainz, Wikidata) with its link, or from an editor.
 * Nothing is written by AI or guessed.
 */
class EncyclopediaFact extends Model
{
    use HasTranslations;

    public const KINDS = ['covers' => 'Obrade', 'award' => 'Nagrada', 'nomination' => 'Nominacija', 'festival' => 'Festival / takmičenje',
        'releases' => 'Izdanja', 'recorded_at' => 'Mesto snimanja', 'producer' => 'Producent', 'editor' => 'Zanimljivost (urednik)'];

    public const ORIGINS = ['musicbrainz' => 'MusicBrainz', 'wikidata' => 'Wikidata', 'editor' => 'Urednik'];

    protected $attributes = ['is_active' => true, 'sort_order' => 0, 'origin' => 'editor'];

    protected $fillable = ['subject_type', 'subject_id', 'kind', 'body', 'source_url', 'source_title', 'origin', 'dedupe_key', 'is_active', 'sort_order', 'created_by'];

    protected array $translatable = ['body'];

    protected $casts = ['is_active' => 'boolean'];

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }

    /** Stores (or updates) a fact from an open source; the same fact is never added twice. Hidden facts stay hidden. */
    public static function remember(Model $subject, string $kind, string $key, array $body, ?string $url, ?string $title, string $origin, int $sort = 0): self
    {
        $fact = static::firstOrNew(['subject_type' => $subject->getMorphClass(), 'subject_id' => $subject->getKey(), 'dedupe_key' => mb_substr($kind.':'.$key, 0, 191)]);
        $fact->fill(['kind' => $kind, 'body' => $body, 'source_url' => $url ? mb_substr($url, 0, 500) : null, 'source_title' => $title ? mb_substr($title, 0, 255) : null, 'origin' => $origin, 'sort_order' => $sort]);
        $fact->save();

        return $fact;
    }
}
