<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LinkCheck extends Model
{
    public const RESULTS = ['pending' => 'Nije provereno', 'ok' => 'Ispravan', 'retry' => 'Greška – čeka ponovnu proveru', 'broken' => 'Neispravan', 'unverified' => 'Nije moguće proveriti'];

    protected $fillable = ['url_hash', 'url', 'is_internal', 'sources', 'status_code', 'result', 'error', 'fail_count', 'is_ignored', 'checked_at'];

    protected $casts = ['sources' => 'array', 'is_internal' => 'boolean', 'is_ignored' => 'boolean', 'checked_at' => 'datetime'];

    public static function hashFor(string $url): string
    {
        return sha1($url);
    }
}
