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

    protected $fillable = ['advertiser_id', 'ad_placement_id', 'name', 'campaign', 'type', 'media_id', 'mobile_media_id', 'html_code', 'target_url', 'alt_text', 'locale', 'device', 'starts_at', 'ends_at', 'is_active', 'priority', 'weight', 'max_impressions', 'max_clicks', 'price_model', 'price', 'budget', 'days', 'hour_from', 'hour_to', 'max_per_visitor_day'];

    protected array $translatable = ['alt_text'];

    protected array $auditExclude = ['impressions_count', 'clicks_count', 'alerts_sent'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean', 'days' => 'array', 'alerts_sent' => 'array'];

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

    public const PRICE_MODELS = ['cpm' => 'CPM (cena na 1000 prikaza)', 'cpc' => 'CPC (cena po kliku)', 'flat' => 'Paušal (fiksna cena)'];

    /** Spend from real impressions/clicks (null when no price model). */
    public function spend(): ?float
    {
        return match ($this->price_model) {
            'cpm' => round($this->impressions_count * (float) $this->price / 1000, 2),
            'cpc' => round($this->clicks_count * (float) $this->price, 2),
            'flat' => (float) $this->price,
            default => null,
        };
    }

    public function budgetExhausted(): bool
    {
        return $this->budget !== null && in_array($this->price_model, ['cpm', 'cpc'], true) && $this->spend() >= (float) $this->budget;
    }

    /** Campaign currently running (active flag, dates, caps and budget). */
    public function scopeRunning($q)
    {
        $now = now();

        return $q->where('is_active', true)
            ->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
            ->where(fn ($w) => $w->whereNull('max_impressions')->orWhereColumn('impressions_count', '<', 'max_impressions'))
            ->where(fn ($w) => $w->whereNull('max_clicks')->orWhereColumn('clicks_count', '<', 'max_clicks'))
            ->where(fn ($w) => $w->whereNull('budget')->orWhereNotIn('price_model', ['cpm', 'cpc'])->orWhereNull('price_model')
                ->orWhere(fn ($x) => $x->where('price_model', 'cpm')->whereRaw('impressions_count * price / 1000 < budget'))
                ->orWhere(fn ($x) => $x->where('price_model', 'cpc')->whereRaw('clicks_count * price < budget')));
    }

    public function isRunning(): bool
    {
        return static::whereKey($this->id)->running()->exists();
    }

    public const WEEKDAYS = [1 => 'Pon', 2 => 'Uto', 3 => 'Sre', 4 => 'Čet', 5 => 'Pet', 6 => 'Sub', 7 => 'Ned'];

    /** Day/hour schedule (site time zone). hour_to is exclusive; from > to spans midnight (e.g. 22–6). */
    public function inSchedule(?\Illuminate\Support\Carbon $at = null): bool
    {
        $at ??= now();
        if ($this->days && ! in_array($at->isoWeekday(), array_map('intval', $this->days), true)) {
            return false;
        }
        if ($this->hour_from === null && $this->hour_to === null) {
            return true;
        }
        $from = (int) ($this->hour_from ?? 0);
        $to = (int) ($this->hour_to ?? 24);
        $h = $at->hour;

        return $from <= $to ? ($h >= $from && $h < $to) : ($h >= $from || $h < $to);
    }

    public function scheduleLabel(): ?string
    {
        $parts = [];
        if ($this->days && count($this->days) < 7) {
            $parts[] = collect($this->days)->sort()->map(fn ($d) => __(self::WEEKDAYS[(int) $d] ?? ''))->implode(', ');
        }
        if ($this->hour_from !== null || $this->hour_to !== null) {
            $parts[] = sprintf('%02d–%02d h', $this->hour_from ?? 0, $this->hour_to ?? 24);
        }

        return $parts ? implode(' · ', $parts) : null;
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
        if ($this->budgetExhausted()) {
            return 'Budžet potrošen';
        }
        if (! $this->inSchedule()) {
            return 'Van termina prikazivanja';
        }

        return 'Aktivna';
    }
}
