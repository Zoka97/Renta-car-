<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Advertisement extends Model
{
    use Auditable, HasTranslations;

    public const TYPES = ['image' => 'Baner (slika)', 'html' => 'HTML / skript kod', 'adsense' => 'Google AdSense jedinica'];

    public const DEVICES = ['all' => 'Svi uređaji', 'desktop' => 'Samo desktop', 'mobile' => 'Samo mobilni'];

    protected $fillable = ['advertiser_id', 'ad_placement_id', 'name', 'campaign', 'type', 'media_id', 'mobile_media_id', 'html_code', 'target_url', 'alt_text', 'locale', 'device', 'starts_at', 'ends_at', 'is_active', 'priority', 'weight', 'max_impressions', 'max_clicks'];

    protected array $translatable = ['alt_text'];

    protected array $auditExclude = ['impressions_count', 'clicks_count'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean'];

    public function advertiser(): BelongsTo
    {
        return $this->belongsTo(Advertiser::class);
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(AdPlacement::class, 'ad_placement_id');
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function mobileMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'mobile_media_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(AdEvent::class);
    }

    /** Campaign currently running (active flag, dates and caps). */
    public function scopeRunning($q)
    {
        $now = now();

        return $q->where('is_active', true)
            ->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
            ->where(fn ($w) => $w->whereNull('max_impressions')->orWhereColumn('impressions_count', '<', 'max_impressions'))
            ->where(fn ($w) => $w->whereNull('max_clicks')->orWhereColumn('clicks_count', '<', 'max_clicks'));
    }

    public function isRunning(): bool
    {
        return static::whereKey($this->id)->running()->exists();
    }

    public function ctr(): float
    {
        return $this->impressions_count > 0 ? round($this->clicks_count / $this->impressions_count * 100, 2) : 0.0;
    }

    public function statusLabel(): string
    {
        if (! $this->is_active) {
            return 'Neaktivna';
        }
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return 'Zakazana';
        }
        if ($this->ends_at && $this->ends_at->isPast()) {
            return 'Završena';
        }
        if (($this->max_impressions && $this->impressions_count >= $this->max_impressions) || ($this->max_clicks && $this->clicks_count >= $this->max_clicks)) {
            return 'Limit dostignut';
        }

        return 'Aktivna';
    }
}
