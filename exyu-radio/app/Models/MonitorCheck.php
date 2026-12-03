<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MonitorCheck extends Model
{
    public $timestamps = false;

    public const STATUSES = ['ok' => 'U redu', 'warning' => 'Upozorenje', 'fail' => 'Greška', 'unknown' => 'Not Connected'];

    protected $fillable = ['check', 'status', 'message', 'value', 'checked_at'];

    protected $casts = ['checked_at' => 'datetime', 'value' => 'float'];

    public function badgeClass(): string
    {
        return ['ok' => 'badge-green', 'warning' => 'badge-orange', 'fail' => 'badge-red'][$this->status] ?? 'badge-gray';
    }
}
