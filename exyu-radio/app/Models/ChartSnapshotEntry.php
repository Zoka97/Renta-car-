<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChartSnapshotEntry extends Model
{
    public $timestamps = false;

    protected $fillable = ['chart_snapshot_id', 'track_id', 'label', 'position', 'votes', 'previous_position'];

    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class);
    }
}
