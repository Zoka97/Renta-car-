<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Band membership: member (a solo artist entry) in band, with role and years. */
class ArtistMember extends Model
{
    use Auditable;

    protected $fillable = ['band_id', 'member_id', 'role', 'from_year', 'to_year', 'sort_order'];

    public function band(): BelongsTo
    {
        return $this->belongsTo(Artist::class, 'band_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Artist::class, 'member_id');
    }

    public function years(): string
    {
        if (! $this->from_year && ! $this->to_year) {
            return '';
        }

        return ($this->from_year ?: '?').'–'.($this->to_year ?: '');
    }
}
