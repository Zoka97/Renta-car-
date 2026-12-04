<?php

namespace App\Modules;

use Illuminate\Support\Collection;

/**
 * Central registry of CMS modules (config/modules.php).
 * State (on/off) is stored in site_settings as "modules.<key>"; core modules are always on,
 * planned ("coming_soon") modules are always off until they are implemented.
 */
class ModuleRegistry
{
    /** @return array<string, array> */
    public function all(): array
    {
        $out = [];
        foreach (config('modules', []) as $key => $m) {
            $out[$key] = $m + ['key' => $key, 'core' => false, 'status' => 'ready', 'requires' => [], 'group' => 'system', 'phase' => null];
        }

        return $out;
    }

    public function get(string $key): ?array
    {
        return $this->all()[$key] ?? null;
    }

    public function exists(string $key): bool
    {
        return isset(config('modules', [])[$key]);
    }

    public function isReady(string $key): bool
    {
        return ($this->get($key)['status'] ?? null) === 'ready';
    }

    /** Unknown keys are treated as enabled so older code paths keep working. */
    public function enabled(string $key): bool
    {
        $m = $this->get($key);
        if (! $m) {
            return (bool) setting('modules.'.$key, true);
        }
        if ($m['status'] !== 'ready') {
            return false;
        }
        if ($m['core']) {
            return true;
        }
        if (! (bool) setting('modules.'.$key, true)) {
            return false;
        }
        foreach ($m['requires'] as $dep) {
            if (! $this->enabled($dep)) {
                return false;
            }
        }

        return true;
    }

    /** Enabled modules that require $key (directly). */
    public function dependents(string $key): Collection
    {
        return collect($this->all())->filter(fn ($m) => in_array($key, $m['requires'], true) && $this->enabled($m['key']));
    }

    /** Why the module can't be switched to $on, or null when it can. */
    public function cannotSwitch(string $key, bool $on): ?string
    {
        $m = $this->get($key);

        return match (true) {
            ! $m => __('Nepoznat modul.'),
            $m['core'] => __('Osnovni modul je uvek uključen.'),
            $m['status'] !== 'ready' => __('Modul još nije implementiran (uskoro, faza :phase).', ['phase' => $m['phase']]),
            $on && ($missing = collect($m['requires'])->reject(fn ($d) => $this->enabled($d)))->isNotEmpty() => __('Prvo uključite: :list.', ['list' => $missing->map(fn ($d) => __($this->get($d)['name'] ?? $d))->implode(', ')]),
            ! $on && ($deps = $this->dependents($key))->isNotEmpty() => __('Od ovog modula zavise: :list. Prvo njih isključite.', ['list' => $deps->pluck('name')->map(fn ($n) => __($n))->implode(', ')]),
            default => null,
        };
    }

    /** Lightweight health check: required tables exist and dependencies are on. */
    public function health(string $key): array
    {
        $m = $this->get($key);
        $issues = [];
        foreach ($m['tables'] ?? [] as $t) {
            if (! \Illuminate\Support\Facades\Schema::hasTable($t)) {
                $issues[] = __('Nedostaje tabela :t (pokrenite migracije).', ['t' => $t]);
            }
        }
        foreach ($m['requires'] ?? [] as $d) {
            if (! $this->enabled($d)) {
                $issues[] = __('Zavisnost isključena: :name', ['name' => __($this->get($d)['name'] ?? $d)]);
            }
        }

        return $issues;
    }
}
