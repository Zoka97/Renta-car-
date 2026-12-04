<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class SeoAudit extends Model
{
    public $timestamps = false;

    protected $fillable = ['auditable_type', 'auditable_id', 'locale', 'score', 'issues', 'word_count', 'internal_links', 'checked_at'];

    protected $casts = ['issues' => 'array', 'checked_at' => 'datetime'];

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    public static function band(int $score): string
    {
        return match (true) {
            $score >= 80 => 'good',
            $score >= 50 => 'fair',
            default => 'poor',
        };
    }

    public function badgeClass(): string
    {
        return ['good' => 'badge-green', 'fair' => 'badge-orange', 'poor' => 'badge-red'][static::band($this->score)];
    }
}
