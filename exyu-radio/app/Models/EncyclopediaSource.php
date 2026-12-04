<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** 2.7.0 – the source of one fact of an encyclopedia entry (URL, domain, reliability 0–100). */
class EncyclopediaSource extends Model
{
    protected $fillable = ['subject_type', 'subject_id', 'field', 'url', 'title', 'domain', 'reliability', 'origin', 'ai_run_id'];

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public static function domainOf(string $url): string
    {
        return mb_substr(preg_replace('#^www\.#', '', mb_strtolower((string) parse_url($url, PHP_URL_HOST))), 0, 120);
    }
}
