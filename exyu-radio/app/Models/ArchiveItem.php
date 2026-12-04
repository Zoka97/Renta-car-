<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Retro archive: record covers, concert/festival posters, photos and tickets. */
class ArchiveItem extends Model
{
    use Auditable, HasTranslations;

    public const TYPES = ['cover' => 'Omot', 'poster' => 'Plakat', 'photo' => 'Fotografija', 'ticket' => 'Ulaznica'];

    protected $fillable = ['type', 'title', 'media_id', 'artist_id', 'album_id', 'festival_id', 'year', 'source', 'copyright', 'is_published'];

    protected array $translatable = ['title'];

    protected $casts = ['is_published' => 'boolean'];

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class);
    }

    public function album(): BelongsTo
    {
        return $this->belongsTo(Album::class);
    }

    public function festival(): BelongsTo
    {
        return $this->belongsTo(Festival::class);
    }
}
