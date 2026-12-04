<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class AiTopic extends Model
{
    public const STATUSES = ['suggested' => 'Predložena', 'in_progress' => 'U izradi', 'drafted' => 'Nacrt napravljen', 'used' => 'Objavljena', 'rejected' => 'Odbačena'];

    protected $fillable = ['title', 'topic_key', 'category', 'angle', 'status', 'origin', 'article_id', 'used_at'];

    protected $casts = ['used_at' => 'datetime'];

    public static function keyFor(string $title): string
    {
        $t = Str::lower(Str::ascii(str_replace(['đ', 'Đ'], 'dj', $title)));
        $t = preg_replace('/[^a-z0-9 ]+/', ' ', $t);
        $stop = ['i', 'u', 'na', 'o', 'od', 'za', 'je', 'the', 'of', 'and', 'a', 'an', 'in', 'kako', 'sta', 'zasto', 'koji', 'koja', 'koje', 'priča', 'prica', 'story'];
        $words = array_values(array_diff(array_filter(explode(' ', $t)), $stop));
        sort($words);

        return mb_substr(implode(' ', array_unique($words)), 0, 191);
    }

    /** True when the title is the same as, or very close to, a topic already in the registry. */
    public static function isDuplicate(string $title, ?int $ignoreId = null): bool
    {
        $key = static::keyFor($title);
        if ($key === '') {
            return true;
        }
        foreach (static::query()->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->pluck('topic_key') as $existing) {
            if ($existing === $key) {
                return true;
            }
            similar_text($existing, $key, $pct);
            if ($pct >= 82) {
                return true;
            }
        }

        return false;
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function drafts(): HasMany
    {
        return $this->hasMany(AiDraft::class, 'ai_topic_id');
    }
}
