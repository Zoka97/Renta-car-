<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** "This section is supported by …" – an advertiser sponsoring a site section (magazine category, page, chart, history…). */
class Sponsorship extends Model
{
    use Auditable, HasTranslations;

    protected array $translatable = ['label'];

    protected array $auditExclude = ['impressions_count', 'clicks_count'];

    protected $fillable = ['advertiser_id', 'target', 'label', 'logo_media_id', 'target_url', 'starts_on', 'ends_on', 'is_active'];

    protected $casts = ['label' => 'array', 'starts_on' => 'date', 'ends_on' => 'date', 'is_active' => 'boolean'];

    /** Fixed site sections that can be sponsored (besides magazine categories and CMS pages). */
    public const SECTIONS = ['chart' => 'Top lista', 'requests' => 'Muzičke želje', 'messages' => 'Poruke slušalaca', 'history' => 'Istorija emitovanja',
        'magazine' => 'Magazin (početna)', 'encyclopedia' => 'Enciklopedija', 'song_of_day' => 'Pesma dana', 'quizzes' => 'Kvizovi', 'dedications' => 'Posvete'];

    public function advertiser(): BelongsTo
    {
        return $this->belongsTo(Advertiser::class);
    }

    public function logo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'logo_media_id');
    }

    public function scopeRunning($q)
    {
        return $q->where('is_active', true)
            ->where(fn ($w) => $w->whereNull('starts_on')->orWhere('starts_on', '<=', today()))
            ->where(fn ($w) => $w->whereNull('ends_on')->orWhere('ends_on', '>=', today()))
            ->whereHas('advertiser', fn ($a) => $a->where('is_active', true));
    }

    /** The running sponsorship for a target (only when the advertising module is on). */
    public static function for(string $target): ?self
    {
        if (! module_enabled('advertising')) {
            return null;
        }

        return self::running()->where('target', $target)->with('logo', 'advertiser')->latest('id')->first();
    }

    public static function targetOptions(): array
    {
        $o = [];
        foreach (self::SECTIONS as $k => $l) {
            $o['section:'.$k] = 'Sekcija: '.$l;
        }
        foreach (Category::all() as $c) {
            $o['category:'.$c->id] = 'Kategorija magazina: '.$c->t('name');
        }
        foreach (Page::all() as $p) {
            $o['page:'.$p->id] = 'Stranica: '.$p->t('title');
        }

        return $o;
    }
}
