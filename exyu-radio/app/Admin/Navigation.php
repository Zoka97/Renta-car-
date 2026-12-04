<?php

namespace App\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/** Builds the Control Center sidebar and section tabs from config/admin_nav.php (permissions + modules applied). */
class Navigation
{
    public function __construct(private User $user) {}

    public static function for(?User $user): self
    {
        return new self($user ?? new User);
    }

    public function can(string|array|null $perm): bool
    {
        if ($perm === null) {
            return true;
        }

        // "@owner": the system owner only (Licensing Manager).
        return collect((array) $perm)->contains(fn ($p) => $p === '@owner' ? $this->user->isOwner() : $this->user->hasPermission($p));
    }

    private function visible(array $item): bool
    {
        if (! Route::has($item['route'])) {
            return false;
        }
        if (! empty($item['module']) && ! module_enabled($item['module'])) {
            return false;
        }

        return $this->can($item['perm'] ?? null);
    }

    public function url(array $item): string
    {
        return route($item['route'], $item['params'] ?? []);
    }

    /** @return array<string, array<int, array>> */
    public function groups(): array
    {
        $out = [];
        foreach (config('admin_nav', []) as $group => $items) {
            $vis = array_values(array_filter($items, fn ($i) => $this->visible($i)));
            if ($vis) {
                // Labels are written in Serbian (source language) and shown in the admin language.
                $out[__($group)] = array_map(fn ($i) => ['label' => __($i['label'])] + (isset($i['tabs']) ? ['tabs' => array_map(fn ($t) => array_replace($t, [1 => __($t[1])]), $i['tabs'])] : []) + $i, $vis);
            }
        }

        return $out;
    }

    /** Flat list of visible items (used by global search and quick actions). */
    public function items(): array
    {
        $flat = [];
        foreach ($this->groups() as $group => $items) {
            foreach ($items as $item) {
                $flat[] = $item + ['group' => $group, 'url' => $this->url($item)];
            }
        }

        return $flat;
    }

    /** True when the current request belongs to $item (its route, its tabs or nested routes of the same resource). */
    public function isActive(array $item, bool $strict = false): bool
    {
        $req = request();
        $current = $req->route()?->getName();
        if (! $current) {
            return false;
        }
        $params = $item['params'] ?? [];
        $routes = array_merge([[$item['route'], $params]], array_map(fn ($t) => [$t[0], $t[3] ?? []], $item['tabs'] ?? []));
        foreach ($routes as [$route, $p]) {
            if ($p) {
                if ($current === $route && collect($p)->every(fn ($v, $k) => (string) $req->route($k) === (string) $v)) {
                    return true;
                }

                continue;
            }
            if ($current === $route) {
                return true;
            }
            // nested resource routes: admin.articles.index → admin.articles.*
            if (! $strict && str_ends_with($route, '.index') && $route !== 'admin.dashboard' && str_starts_with($current, substr($route, 0, -5))) {
                return true;
            }
        }

        return false;
    }

    public function active(): ?array
    {
        return $this->cachedActive ??= $this->findActive();
    }

    private ?array $cachedActive = null;

    private function findActive(): ?array
    {
        $all = array_merge(...array_values($this->groups() ?: [[]]));
        foreach ($all as $item) {
            if ($this->isActive($item, true)) {
                return $item;
            }
        }
        // Loose match: prefer the item whose route prefix is the longest (admin.ai.drafts.* before admin.ai.*).
        $best = null;
        $len = -1;
        foreach ($all as $item) {
            if ($this->isActive($item)) {
                $l = strlen($item['route']);
                if ($l > $len) {
                    [$best, $len] = [$item, $l];
                }
            }
        }

        return $best;
    }

    /** Section tabs for the current page (only tabs the user may open). */
    public function tabs(): array
    {
        $item = $this->active();
        if (! $item || empty($item['tabs'])) {
            return [];
        }
        $tabs = [];
        foreach ($item['tabs'] as $t) {
            [$route, $label, $perm] = $t;
            $p = $t[3] ?? [];
            if (! Route::has($route) || ! $this->can($perm) || (! empty($t[4]) && ! module_enabled($t[4]))) {
                continue;
            }
            $sub = ['route' => $route, 'params' => $p, 'tabs' => []];
            $tabs[] = ['label' => $label, 'url' => route($route, $p), 'active' => $this->isActive($sub, true), 'loose' => $this->isActive($sub), 'route' => $route];
        }
        // No exact match (e.g. a detail page): the tab whose route is the longest prefix of the current route wins.
        if (! collect($tabs)->contains('active', true)) {
            $current = (string) request()->route()?->getName();
            $best = collect($tabs)->filter(fn ($t) => $t['loose'] || str_starts_with($current, $t['route'].'.'))
                ->sortByDesc(fn ($t) => strlen(str_ends_with($t['route'], '.index') ? substr($t['route'], 0, -6) : $t['route']))->keys()->first();
            if ($best !== null) {
                $tabs[$best]['active'] = true;
            }
        }
        $tabs = array_map(fn ($t) => array_diff_key($t, ['loose' => 1, 'route' => 1]), $tabs);

        return count($tabs) > 1 ? $tabs : [];
    }

    /** Counters shown next to menu items – real database counts only. */
    public function badges(): array
    {
        return [
            'messages' => $this->user->hasPermission('messages.moderate') ? \App\Models\ListenerMessage::pending()->count() : 0,
            'requests' => $this->user->hasPermission('requests.moderate') ? \App\Models\MusicRequest::pending()->count() : 0,
            'comments' => $this->user->hasPermission('comments.moderate') && module_enabled('community') ? \App\Models\Comment::where('status', 'pending')->count() : 0,
            'seo_suggestions' => $this->user->hasPermission('seo.manage') && module_enabled('ai_seo') ? \App\Models\SeoSuggestion::pending()->count() : 0,
            'license' => $this->user->hasPermission('license.manage') ? (int) ! in_array(rescue(fn () => app(\App\Services\Licensing\LicenseClient::class)->state()['status'], 'active', false), ['active', 'issuer'], true) : 0,
            'monitor' => $this->user->hasPermission('monitoring.view') && module_enabled('monitoring') ? rescue(fn () => app(\App\Services\Monitoring\Monitor::class)->failingCount(), 0, false) : 0,
            'notifications' => $this->user->exists ? $this->user->unreadNotifications()->count() : 0,
        ];
    }
}
