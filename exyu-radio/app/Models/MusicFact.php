<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MusicFact extends Model
{
    use Auditable, HasTranslations;

    protected $fillable = ['title', 'body', 'source', 'year', 'media_id', 'is_active', 'sort_order'];

    protected array $translatable = ['title', 'body'];

    protected $casts = ['is_active' => 'boolean'];

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }
}
