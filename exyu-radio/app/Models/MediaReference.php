<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * 2.7.0 – a photo we may NOT copy (usage rights unclear or restricted): only the link, author and license
 * are stored, so an editor can ask the owner for permission. The file itself is never downloaded.
 */
class MediaReference extends Model
{
    public const RIGHTS = ['clear' => 'Slobodna licenca – urednik može da preuzme uz proveru', 'unclear' => 'Prava nejasna', 'restricted' => 'Ograničena licenca (NC/ND ili sva prava zadržana)'];

    protected $fillable = ['page_url', 'source', 'title', 'author', 'license', 'rights', 'description', 'subject', 'artist_id', 'owner_type', 'owner_id'];

    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class);
    }

    public function owner(): MorphTo
    {
        return $this->morphTo();
    }
}
