<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeoReport extends Model
{
    protected $fillable = ['period_start', 'period_end', 'data', 'ai_summary', 'ai_run_id', 'created_by'];

    protected $casts = ['period_start' => 'date', 'period_end' => 'date', 'data' => 'array'];

    public function run(): BelongsTo
    {
        return $this->belongsTo(AiRun::class, 'ai_run_id');
    }

    public function d(string $key, mixed $default = null): mixed
    {
        return data_get($this->data, $key, $default);
    }
}
