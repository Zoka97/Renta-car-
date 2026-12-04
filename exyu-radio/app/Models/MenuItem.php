<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuItem extends Model
{
    use HasTranslations;

    public const TYPES = ['route' => 'Sistemska stranica', 'page' => 'CMS stranica', 'category' => 'Kategorija magazina', 'article' => 'Članak', 'url' => 'Spoljni / prilagođeni link'];

    public const ROUTES = ['home' => 'Početna', 'magazine' => 'Magazin', 'archive' => 'Muzička arhiva', 'chart' => 'Top lista', 'requests' => 'Muzičke želje', 'messages' => 'Poruke slušalaca', 'history' => 'Istorija emitovanja', 'live' => 'Slušaj uživo', 'now_playing' => 'Trenutno se emituje', 'contact' => 'Kontakt', 'search' => 'Pretraga', 'facts' => 'Zanimljivosti',
        'encyclopedia' => 'Enciklopedija', 'timeline' => 'Vremenska linija', 'map' => 'Muzička mapa', 'song_of_day' => 'Pesma dana', 'on_this_day' => 'Na današnji dan', 'quizzes' => 'Kvizovi', 'retro_archive' => 'Retro arhiva',
        'dedications' => 'Posvete', 'account' => 'Nalog slušaoca (prijava / moj nalog)'];

    protected $fillable = ['menu_id', 'parent_id', 'label', 'type', 'target', 'url', 'icon', 'new_tab', 'is_active', 'sort_order'];

    protected array $translatable = ['label', 'url'];

    protected $casts = ['new_tab' => 'boolean', 'is_active' => 'boolean'];

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function children(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'parent_id')->orderBy('sort_order');
    }

    public function resolveUrl(?string $locale = null): ?string
    {
        $locale ??= content_locale();
        try {
            return match ($this->type) {
                'route' => lroute($this->target ?: 'home', [], $locale),
                'page' => optional(Page::find($this->target))->url($locale),
                'category' => optional(Category::find($this->target))->url($locale),
                'article' => optional(Article::find($this->target))->url($locale),
                default => $this->t('url', $locale),
            };
        } catch (\Throwable) {
            return null;
        }
    }

    public function isActiveUrl(?string $url): bool
    {
        if (! $url) {
            return false;
        }
        $current = url()->current();

        return $current === $url || ($this->type !== 'route' || $this->target !== 'home') && str_starts_with($current, rtrim($url, '/').'/');
    }
}
