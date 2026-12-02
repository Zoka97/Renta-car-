<?php

namespace App\Models\Concerns;

use App\Models\PageRevision;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Content versioning: every save creates a snapshot that can be restored later. */
trait HasRevisions
{
    public function revisions(): MorphMany
    {
        return $this->morphMany(PageRevision::class, 'revisionable')->latest('id');
    }

    public function revisionFields(): array
    {
        return property_exists($this, 'revisionable') ? $this->revisionable : $this->getFillable();
    }

    public function snapshot(): array
    {
        $data = [];
        foreach ($this->revisionFields() as $f) {
            $data[$f] = $this->getAttribute($f);
            if ($data[$f] instanceof \DateTimeInterface) {
                $data[$f] = $data[$f]->format('Y-m-d H:i:s');
            }
        }
        if (method_exists($this, 'revisionRelations')) {
            $data['_relations'] = $this->revisionRelations();
        }

        return $data;
    }

    public function createRevision(?string $note = null, bool $autosave = false, ?array $data = null): PageRevision
    {
        if (! $autosave) {
            // Drop older autosaves once a real save happens.
            $this->revisions()->where('is_autosave', true)->delete();
        }

        $rev = $this->revisions()->create([
            'user_id' => auth()->id(),
            'version' => (int) $this->version,
            'is_autosave' => $autosave,
            'note' => $note,
            'data' => $data ?? $this->snapshot(),
            'created_at' => now(),
        ]);

        // Keep the history bounded.
        $keep = (int) setting('cms.revisions_keep', 50);
        $ids = $this->revisions()->where('is_autosave', false)->skip($keep)->take(1000)->pluck('id');
        if ($ids->isNotEmpty()) {
            PageRevision::whereIn('id', $ids)->delete();
        }

        return $rev;
    }

    public function restoreRevision(PageRevision $revision): void
    {
        $data = $revision->data;
        $relations = $data['_relations'] ?? null;
        unset($data['_relations']);
        foreach ($data as $k => $v) {
            if (in_array($k, $this->revisionFields(), true)) {
                $this->setAttribute($k, $v);
            }
        }
        $this->version = (int) $this->version + 1;
        $this->save();
        if ($relations && method_exists($this, 'restoreRevisionRelations')) {
            $this->restoreRevisionRelations($relations);
        }
        $this->createRevision('Vraćeno na verziju '.$revision->version);
    }
}
