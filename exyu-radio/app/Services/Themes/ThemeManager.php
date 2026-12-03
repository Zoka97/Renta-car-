<?php

namespace App\Services\Themes;

use App\Models\Theme;
use App\Models\ThemeEvent;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Theme engine. Themes live outside the CMS core in /themes/<slug> and contain:
 *   theme.json   – manifest (name, version, settings schema, player styles ...)
 *   assets/      – CSS, fonts, images (published to public/themes/<slug>)
 *   views/       – optional Blade overrides for public-site views (never admin views)
 * Content (pages, articles, home sections, settings) is stored in the database and is never
 * touched by installing, switching or removing a theme.
 */
class ThemeManager
{
    public const DEFAULT = 'classic';

    public const ALLOWED_EXT = ['json', 'css', 'js', 'svg', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'avif', 'woff', 'woff2', 'ttf', 'otf', 'txt', 'md'];

    /** View folders a theme is not allowed to override. */
    public const FORBIDDEN_VIEW_DIRS = ['admin', 'components/admin', 'livewire/admin', 'install', 'emails', 'vendor'];

    /** Patterns refused inside theme Blade files (themes are presentation only). */
    public const FORBIDDEN_CODE = ['<?php', '<?=', '@php', '@eval', 'eval(', 'exec(', 'shell_exec', 'system(', 'passthru', 'proc_open', 'popen(', 'file_put_contents', 'fopen(', 'unlink(', 'Artisan::', 'DB::', '`', 'base64_decode', 'putenv', 'ini_set', 'config(['];

    public const MAX_ZIP_BYTES = 30 * 1024 * 1024;

    private ?Theme $active = null;

    private ?Theme $preview = null;

    private bool $viewsApplied = false;

    public function themesPath(string $rel = ''): string
    {
        return base_path('themes'.($rel !== '' ? '/'.$rel : ''));
    }

    // ------------------------------------------------------------------ discovery

    /** Registers themes found on disk and refreshes manifests. Returns the list of synced slugs. */
    public function sync(): array
    {
        $found = [];
        foreach (glob($this->themesPath('*/theme.json')) ?: [] as $file) {
            $dir = dirname($file);
            try {
                $m = $this->readManifest($dir);
            } catch (RuntimeException) {
                continue;
            }
            if ($m['slug'] !== basename($dir)) {
                continue;
            }
            $theme = Theme::firstOrNew(['slug' => $m['slug']]);
            $isNew = ! $theme->exists;
            $theme->fill([
                'name' => $m['name'], 'version' => $m['version'], 'author' => $m['author'] ?? null,
                'description' => $m['description'] ?? null, 'manifest' => $m, 'is_builtin' => (bool) ($m['builtin'] ?? false),
            ]);
            if ($isNew) {
                $theme->settings = $this->initialSettings($m);
            }
            $theme->save();
            $found[] = $m['slug'];
            if (! is_dir(public_path('themes/'.$m['slug'])) && is_dir($dir.'/assets')) {
                $this->publishAssets($theme);
            }
        }

        if (! Theme::where('is_active', true)->exists()) {
            $default = Theme::where('slug', self::DEFAULT)->first() ?? Theme::first();
            $default?->forceFill(['is_active' => true, 'activated_at' => now()])->save();
        }

        return $found;
    }

    /** Older installs kept colours in global settings – carry them over to the Classic theme so nothing is lost. */
    private function initialSettings(array $m): array
    {
        if ($m['slug'] !== self::DEFAULT) {
            return [];
        }
        $map = ['accent' => 'theme.accent', 'accent2' => 'theme.accent2', 'cream' => 'theme.cream', 'background' => 'theme.background', 'surface' => 'theme.surface'];
        $out = [];
        foreach ($map as $k => $legacy) {
            $v = setting($legacy);
            if (is_string($v) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $v)) {
                $out[$k] = $v;
            }
        }

        return $out;
    }

    public function readManifest(string $dir): array
    {
        $file = $dir.'/theme.json';
        if (! is_file($file) || filesize($file) > 200_000) {
            throw new RuntimeException('Nedostaje theme.json.');
        }
        $m = json_decode((string) file_get_contents($file), true);
        if (! is_array($m)) {
            throw new RuntimeException('theme.json nije ispravan JSON.');
        }
        $errors = $this->validateManifest($m);
        if ($errors) {
            throw new RuntimeException(implode(' ', $errors));
        }

        return $m;
    }

    public function validateManifest(array $m): array
    {
        $e = [];
        if (! preg_match('/^[a-z0-9][a-z0-9-]{1,58}$/', (string) ($m['slug'] ?? ''))) {
            $e[] = 'Neispravan "slug" (mala slova, brojevi i crtice).';
        }
        if (! is_string($m['name'] ?? null) || trim($m['name']) === '' || mb_strlen($m['name']) > 120) {
            $e[] = 'Nedostaje "name".';
        }
        if (! preg_match('/^\d+\.\d+\.\d+$/', (string) ($m['version'] ?? ''))) {
            $e[] = 'Neispravna "version" (npr. 1.0.0).';
        }
        $req = (string) data_get($m, 'requires.core', '');
        if ($req !== '' && ! $this->coreSatisfies($req)) {
            $e[] = 'Tema zahteva verziju sistema '.$req.' (instalirano: '.config('exyu.version').').';
        }
        foreach ((array) ($m['settings'] ?? []) as $key => $def) {
            if (! preg_match('/^[a-z0-9_]{1,40}$/', (string) $key) || ! in_array($def['type'] ?? '', ['color', 'select', 'bool', 'media', 'text'], true)) {
                $e[] = "Neispravno podešavanje \"$key\".";
            }
            if (isset($def['css']) && ! preg_match('/^--[a-z0-9-]{1,40}$/', (string) $def['css'])) {
                $e[] = "Neispravna CSS promenljiva za \"$key\".";
            }
        }
        $hex = fn ($v) => is_string($v) && preg_match('/^#[0-9a-fA-F]{6}$/', $v);
        foreach ((array) ($m['palette'] ?? []) as $name => $color) {
            if (! is_string($name) || mb_strlen($name) > 60 || ! $hex($color)) {
                $e[] = 'Neispravna boja u paleti.';
            }
        }
        foreach ((array) ($m['presets'] ?? []) as $key => $p) {
            if (! preg_match('/^[a-z0-9_]{1,40}$/', (string) $key) || ! is_string($p['name'] ?? null) || ! is_array($p['values'] ?? null)) {
                $e[] = "Neispravna paleta \"$key\".";

                continue;
            }
            foreach ($p['values'] as $k => $v) {
                if (data_get($m, "settings.$k.type") !== 'color' || ! $hex($v)) {
                    $e[] = "Paleta \"$key\": neispravna vrednost za \"$k\".";
                }
            }
        }
        foreach ((array) data_get($m, 'recolor.map', []) as $from => $key) {
            if (! $hex($from) || data_get($m, "settings.$key.type") !== 'color') {
                $e[] = 'Neispravno pravilo prebojavanja ilustracija.';
            }
        }
        foreach ((array) data_get($m, 'recolor.images', []) as $name => $rel) {
            if (! preg_match('/^[a-z0-9_-]{1,30}$/', (string) $name) || ! preg_match('#^[a-z0-9_/.-]+\.svg$#i', (string) $rel) || str_contains((string) $rel, '..')) {
                $e[] = 'Neispravna ilustracija za prebojavanje.';
            }
        }
        foreach ((array) ($m['contrast'] ?? []) as $c) {
            if (! is_array($c) || count($c) < 3 || data_get($m, 'settings.'.$c[0].'.type') !== 'color' || data_get($m, 'settings.'.$c[1].'.type') !== 'color' || ! is_numeric($c[2])) {
                $e[] = 'Neispravno pravilo kontrasta.';
            }
        }
        foreach ((array) ($m['stylesheets'] ?? []) as $css) {
            if (! is_string($css) || ! preg_match('#^[a-z0-9_/.-]+\.css$#i', $css) || str_contains($css, '..')) {
                $e[] = 'Neispravan stylesheet.';
            }
        }

        return $e;
    }

    public function coreSatisfies(string $constraint): bool
    {
        if (! preg_match('/^(>=|>|=|<=|<)?\s*(\d+\.\d+\.\d+)$/', trim($constraint), $mm)) {
            return false;
        }

        return version_compare((string) config('exyu.version'), $mm[2], $mm[1] ?: '>=');
    }

    // ------------------------------------------------------------------ resolution

    public function active(): Theme
    {
        if ($this->active) {
            return $this->active;
        }
        $theme = Theme::where('is_active', true)->first();
        if (! $theme || ! $theme->filesPresent()) {
            $this->sync();
            $theme = Theme::where('is_active', true)->first();
            if ($theme && ! $theme->filesPresent()) {
                // Files of the active theme disappeared – fall back to the built-in theme.
                $theme = Theme::where('slug', self::DEFAULT)->first() ?? $theme;
            }
        }

        return $this->active = $theme ?? new Theme(['slug' => self::DEFAULT, 'name' => 'Classic', 'version' => '0.0.0', 'manifest' => []]);
    }

    /** Theme used to render the current request (preview wins over the active theme). */
    public function current(): Theme
    {
        return $this->preview ?? $this->active();
    }

    public function setPreview(?Theme $theme, array $overrides = []): void
    {
        if ($theme) {
            $theme->previewOverrides = $overrides;
        }
        $this->preview = $theme;
        $this->viewsApplied = false;
    }

    public function previewing(): ?Theme
    {
        return $this->preview;
    }

    /** Prepends the theme's view folder so its Blade files override the public-site views. */
    public function applyViews(): void
    {
        if ($this->viewsApplied) {
            return;
        }
        $this->viewsApplied = true;
        $dir = $this->current()->path('views');
        if (is_dir($dir)) {
            View::getFinder()->prependLocation($dir);
            View::getFinder()->flush();
        }
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return $this->current()->value($key, $default);
    }

    /** :root CSS variables generated from the theme settings. */
    public function cssVariables(?Theme $theme = null): string
    {
        $theme ??= $this->current();
        $vars = [];
        foreach ($theme->schema() as $key => $def) {
            if (empty($def['css'])) {
                continue;
            }
            $v = $theme->value($key);
            $css = match ($def['type']) {
                'color' => is_string($v) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $v) ? $v : null,
                'select' => isset($def['options'][$v]) ? ($def['values'][$v] ?? $v) : null,
                'media' => $v && ($url = media_url((int) $v)) ? 'url("'.str_replace(['"', '\\', "\n"], '', $url).'")' : null,
                default => null,
            };
            if ($css !== null) {
                $vars[] = $def['css'].':'.preg_replace('/[<>{};]/', '', (string) $css);
            }
        }

        foreach ($this->recoloredImages($theme) as $name => $uri) {
            $vars[] = '--rt-img-'.$name.':url("'.$uri.'")';
        }

        return $vars ? ':root{'.implode(';', $vars).'}' : '';
    }

    /**
     * Theme SVG illustrations re-coloured with the current palette ("recolor" in theme.json maps the
     * colours used in the files to colour settings). Returned as data: URIs, cached per palette.
     * @return array<string,string> name => data URI
     */
    public function recoloredImages(Theme $theme): array
    {
        $cfg = (array) data_get($theme->manifest, 'recolor', []);
        $map = (array) ($cfg['map'] ?? []);
        $images = (array) ($cfg['images'] ?? []);
        if (! $map || ! $images) {
            return [];
        }
        $replace = [];
        foreach ($map as $from => $key) {
            $to = (string) $theme->value((string) $key);
            if (preg_match('/^#[0-9a-fA-F]{6}$/', (string) $from) && preg_match('/^#[0-9a-fA-F]{3,6}$/', $to)) {
                $replace[strtolower($from)] = $to;
            }
        }
        $key = 'exyu:theme-img:'.$theme->slug.':'.$theme->version.':'.md5(json_encode([$replace, $images]));

        return cache()->remember($key, now()->addDay(), function () use ($theme, $images, $replace) {
            $out = [];
            foreach ($images as $name => $rel) {
                $file = $theme->path('assets/'.$rel);
                if (! preg_match('/^[a-z0-9_-]{1,30}$/', (string) $name) || ! str_ends_with(strtolower((string) $rel), '.svg') || str_contains((string) $rel, '..') || ! is_file($file) || filesize($file) > 20000) {
                    continue;
                }
                $svg = preg_replace_callback('/#[0-9a-fA-F]{6}\b/', fn ($m) => $replace[strtolower($m[0])] ?? $m[0], (string) file_get_contents($file));
                $out[$name] = 'data:image/svg+xml;base64,'.base64_encode($svg);
            }

            return $out;
        });
    }

    /** Extra <body> classes declared by the theme and its settings. */
    public function bodyClasses(?Theme $theme = null): string
    {
        $theme ??= $this->current();
        $classes = ['theme-'.$theme->slug];
        if ($c = data_get($theme->manifest, 'body_class')) {
            $classes[] = $c;
        }
        foreach ($theme->schema() as $key => $def) {
            $v = $theme->value($key);
            if ($def['type'] === 'bool' && ! empty($def['body_class']) && $v) {
                $classes[] = $def['body_class'];
            }
            if ($def['type'] === 'select' && ! empty($def['body_class_prefix']) && isset($def['options'][$v])) {
                $classes[] = $def['body_class_prefix'].$v;
            }
        }

        return implode(' ', array_map(fn ($c) => preg_replace('/[^a-z0-9 _-]/i', '', (string) $c), $classes));
    }

    public function stylesheets(?Theme $theme = null): array
    {
        $theme ??= $this->current();

        return array_map(fn ($css) => $theme->assetUrl($css), (array) data_get($theme->manifest, 'stylesheets', []));
    }

    /** Player looks supported by the theme (key => label). */
    public function playerStyles(?Theme $theme = null): array
    {
        $theme ??= $this->current();

        return (array) data_get($theme->manifest, 'settings.player_style.options', ['cassette' => 'Kasetofon']);
    }

    // ------------------------------------------------------------------ lifecycle

    public function activate(Theme $theme, ?User $user = null, string $action = 'activated'): void
    {
        if (! $theme->filesPresent()) {
            throw new RuntimeException('Fajlovi teme nisu pronađeni na serveru.');
        }
        $this->readManifest($theme->path()); // must still be valid
        $from = Theme::where('is_active', true)->value('slug');
        if ($from === $theme->slug) {
            return;
        }
        DB::transaction(function () use ($theme) {
            Theme::where('is_active', true)->update(['is_active' => false]);
            $theme->forceFill(['is_active' => true, 'activated_at' => now()])->save();
        });
        $this->publishAssets($theme);
        $this->event($theme->slug, $action, $from, $user);
        $this->active = null;
    }

    /** Deactivating the active theme returns the site to the built-in default theme. */
    public function deactivate(Theme $theme, ?User $user = null): void
    {
        if (! $theme->is_active) {
            return;
        }
        $default = Theme::where('slug', self::DEFAULT)->firstOrFail();
        if ($default->is($theme)) {
            throw new RuntimeException('Podrazumevana tema ne može da se deaktivira – aktivirajte drugu temu.');
        }
        $this->activate($default, $user, 'activated');
        $this->event($theme->slug, 'deactivated', null, $user);
    }

    /** The theme that was active before the current one (if it is still installed). */
    public function previous(): ?Theme
    {
        $current = Theme::where('is_active', true)->value('slug');
        $ev = ThemeEvent::where('theme_slug', $current)->whereIn('action', ['activated', 'reverted'])->whereNotNull('from_slug')->latest('id')->first();

        return $ev ? Theme::where('slug', $ev->from_slug)->first() : null;
    }

    public function revert(?User $user = null): Theme
    {
        $prev = $this->previous();
        if (! $prev || ! $prev->filesPresent()) {
            throw new RuntimeException('Nema prethodne teme na koju se može vratiti.');
        }
        $this->activate($prev, $user, 'reverted');

        return $prev;
    }

    /** @param  array|null  $onlyGroups  save only these setting groups (others keep their stored value) */
    public function saveSettings(Theme $theme, array $input, ?User $user = null, ?array $onlyGroups = null): void
    {
        $clean = [];
        $stored = $theme->settings ?? [];
        foreach ($theme->schema() as $key => $def) {
            if ($onlyGroups !== null && ! in_array($def['group'] ?? 'other', $onlyGroups, true)) {
                if (array_key_exists($key, $stored)) {
                    $clean[$key] = $stored[$key];
                }

                continue;
            }
            $v = $input[$key] ?? null;
            $clean[$key] = match ($def['type']) {
                'color' => is_string($v) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $v) ? $v : null,
                'select' => is_string($v) && isset($def['options'][$v]) ? $v : null,
                'bool' => (bool) $v,
                'media' => $v && \App\Models\Media::whereKey((int) $v)->exists() ? (int) $v : null,
                'text' => is_string($v) ? Str::limit(strip_tags($v), (int) ($def['max'] ?? 200), '') : null,
            };
        }
        $old = $theme->settings ?? [];
        $theme->settings = $clean;
        $theme->save();
        $this->event($theme->slug, 'settings', null, $user, ['changed' => array_keys(array_diff_assoc(array_map('strval', $clean), array_map('strval', $old)))]);
    }

    public function resetSettings(Theme $theme, ?User $user = null): void
    {
        $theme->settings = [];
        $theme->save();
        $this->event($theme->slug, 'settings', null, $user, ['reset' => true]);
    }

    // ------------------------------------------------------------------ colour palettes

    /** Saves a ready-made palette into the theme settings (other settings such as fonts and logos stay as they are). */
    public function applyPreset(Theme $theme, string $preset, ?User $user = null): void
    {
        $p = $theme->presets()[$preset] ?? null;
        if (! $p) {
            throw new RuntimeException('Paleta ne postoji.');
        }
        $input = [];
        foreach (array_keys($theme->schema()) as $k) {
            $input[$k] = $theme->settings[$k] ?? null;
        }
        $this->saveSettings($theme, array_merge($input, (array) $p['values']), $user);
        $this->event($theme->slug, 'palette', null, $user, ['preset' => $preset]);
    }

    /** WCAG 2.x relative-luminance contrast ratio of two #rrggbb colours. */
    public static function contrastRatio(string $a, string $b): float
    {
        $lum = function (string $hex): float {
            $hex = ltrim($hex, '#');
            if (strlen($hex) === 3) {
                $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
            }
            $c = array_map(fn ($i) => hexdec(substr($hex, $i, 2)) / 255, [0, 2, 4]);
            $c = array_map(fn ($v) => $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4, $c);

            return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
        };
        $l1 = $lum($a);
        $l2 = $lum($b);

        return round((max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05), 2);
    }

    /**
     * Readability report for the theme's colour pairs declared in theme.json ("contrast").
     * @return array<int, array{label:string, fg:string, bg:string, ratio:float, min:float, ok:bool}>
     */
    public function contrastReport(Theme $theme, array $values = []): array
    {
        $get = fn ($k) => (string) ($values[$k] ?? $theme->value($k));
        $out = [];
        foreach ((array) data_get($theme->manifest, 'contrast', []) as $c) {
            [$fg, $bg, $min] = $c;
            $f = $get($fg);
            $b = $get($bg);
            if (! preg_match('/^#[0-9a-fA-F]{3,6}$/', $f) || ! preg_match('/^#[0-9a-fA-F]{3,6}$/', $b)) {
                continue;
            }
            $ratio = self::contrastRatio($f, $b);
            $out[] = ['label' => (string) ($c[3] ?? "$fg / $bg"), 'fg' => $f, 'bg' => $b, 'ratio' => $ratio, 'min' => (float) $min, 'ok' => $ratio >= (float) $min];
        }

        return $out;
    }

    public function publishAssets(Theme $theme): void
    {
        $src = $theme->path('assets');
        $dst = public_path('themes/'.$theme->slug);
        if (is_dir($dst)) {
            File::deleteDirectory($dst);
        }
        if (is_dir($src)) {
            File::ensureDirectoryExists(dirname($dst));
            File::copyDirectory($src, $dst);
        }
    }

    /**
     * Installs or updates a theme from a ZIP package. Packages are validated before anything is
     * written into /themes: manifest, file types, paths, size and forbidden code in Blade files.
     */
    public function install(string $zipPath, ?User $user = null, bool $allowUpdate = false): Theme
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP ekstenzija zip nije dostupna.');
        }
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('Fajl nije ispravna ZIP arhiva.');
        }

        try {
            [$prefix, $entries] = $this->inspectZip($zip);
            $tmp = storage_path('app/theme-tmp/'.Str::random(16));
            File::ensureDirectoryExists($tmp);
            foreach ($entries as $i => $rel) {
                $target = $tmp.'/'.$rel;
                File::ensureDirectoryExists(dirname($target));
                $stream = $zip->getStream($zip->getNameIndex($i));
                if (! $stream) {
                    throw new RuntimeException('Neuspešno čitanje arhive.');
                }
                file_put_contents($target, $stream);
                fclose($stream);
            }
        } finally {
            $zip->close();
        }

        try {
            $m = $this->readManifest($tmp);
            $this->scanBladeFiles($tmp);
            $slug = $m['slug'];
            $existing = Theme::where('slug', $slug)->first();
            $dest = $this->themesPath($slug);
            if ($existing || is_dir($dest)) {
                if ($existing?->is_builtin || ! empty($m['builtin'])) {
                    throw new RuntimeException('Ugrađene teme se ažuriraju samo zajedno sa sistemom.');
                }
                if (! $allowUpdate) {
                    throw new RuntimeException('Tema "'.$slug.'" je već instalirana. Označite "ažuriraj postojeću temu".');
                }
                if ($existing && version_compare($m['version'], $existing->version, '<')) {
                    throw new RuntimeException('Paket ima stariju verziju ('.$m['version'].') od instalirane ('.$existing->version.').');
                }
                $this->backupThemeDir($slug, $existing?->version ?? 'unknown');
                File::deleteDirectory($dest);
            } elseif (! empty($m['builtin'])) {
                throw new RuntimeException('Paket ne sme da se označi kao ugrađena tema.');
            }
            File::ensureDirectoryExists($this->themesPath());
            if (! File::moveDirectory($tmp, $dest)) {
                throw new RuntimeException('Tema ne može da se upiše u folder themes/ (proverite dozvole).');
            }
        } finally {
            if (is_dir($tmp)) {
                File::deleteDirectory($tmp);
            }
        }

        $theme = Theme::firstOrNew(['slug' => $slug]);
        $action = $theme->exists ? 'updated' : 'installed';
        $theme->fill(['name' => $m['name'], 'version' => $m['version'], 'author' => $m['author'] ?? null, 'description' => $m['description'] ?? null, 'manifest' => $m, 'is_builtin' => false]);
        $theme->settings ??= [];
        $theme->save();
        $this->publishAssets($theme);
        $this->event($slug, $action, null, $user, ['version' => $m['version']]);

        return $theme;
    }

    /** @return array{0:string, 1:array<int,string>} common prefix + index => relative path */
    private function inspectZip(ZipArchive $zip): array
    {
        if ($zip->numFiles < 1 || $zip->numFiles > 2000) {
            throw new RuntimeException('Arhiva je prazna ili ima previše fajlova.');
        }
        $names = [];
        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $st = $zip->statIndex($i);
            $name = str_replace('\\', '/', (string) $st['name']);
            $total += (int) $st['size'];
            if ($total > self::MAX_ZIP_BYTES) {
                throw new RuntimeException('Raspakovana tema je veća od 30 MB.');
            }
            if (str_starts_with($name, '/') || preg_match('#(^|/)\.\.(/|$)#', $name) || str_contains($name, ':') || str_contains($name, "\0")) {
                throw new RuntimeException('Nedozvoljena putanja u arhivi: '.$name);
            }
            if (str_ends_with($name, '/') || str_starts_with($name, '__MACOSX/') || basename($name) === '.DS_Store') {
                continue;
            }
            $names[$i] = $name;
        }
        // Theme may be zipped as "<slug>/theme.json" or with files at the root.
        $prefix = '';
        if (! in_array('theme.json', $names, true)) {
            $roots = array_unique(array_map(fn ($n) => explode('/', $n)[0], $names));
            if (count($roots) !== 1 || ! in_array($roots[0].'/theme.json', $names, true)) {
                throw new RuntimeException('Arhiva ne sadrži theme.json.');
            }
            $prefix = $roots[0].'/';
        }
        $out = [];
        foreach ($names as $i => $n) {
            $rel = substr($n, strlen($prefix));
            $base = basename($rel);
            if ($base === '' || str_starts_with($base, '.')) {
                throw new RuntimeException('Skriveni fajlovi nisu dozvoljeni: '.$rel);
            }
            if (str_starts_with($rel, 'views/')) {
                if (! str_ends_with($rel, '.blade.php')) {
                    throw new RuntimeException('U folderu views/ dozvoljeni su samo .blade.php fajlovi: '.$rel);
                }
                foreach (self::FORBIDDEN_VIEW_DIRS as $dir) {
                    if (str_starts_with(substr($rel, 6), $dir.'/')) {
                        throw new RuntimeException('Tema ne sme da menja administraciju ili sistemske prikaze: '.$rel);
                    }
                }
            } else {
                $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
                if (! in_array($ext, self::ALLOWED_EXT, true) || str_contains(strtolower($rel), '.php')) {
                    throw new RuntimeException('Nedozvoljen tip fajla: '.$rel);
                }
            }
            $out[$i] = $rel;
        }

        return [$prefix, $out];
    }

    private function scanBladeFiles(string $dir): void
    {
        if (! is_dir($dir.'/views')) {
            return;
        }
        foreach (File::allFiles($dir.'/views') as $f) {
            $code = $f->getContents();
            foreach (self::FORBIDDEN_CODE as $needle) {
                if (stripos($code, $needle) !== false) {
                    throw new RuntimeException('Blade fajl '.$f->getRelativePathname().' sadrži nedozvoljen kod ('.$needle.'). Teme smeju da sadrže samo prikaz.');
                }
            }
        }
    }

    private function backupThemeDir(string $slug, string $version): ?string
    {
        $src = $this->themesPath($slug);
        if (! is_dir($src)) {
            return null;
        }
        $dir = storage_path('app/theme-backups');
        File::ensureDirectoryExists($dir);
        $file = $dir.'/'.$slug.'-'.$version.'-'.now()->format('Ymd-His').'.zip';
        $zip = new ZipArchive;
        $zip->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach (File::allFiles($src) as $f) {
            $zip->addFile($f->getPathname(), $slug.'/'.$f->getRelativePathname());
        }
        $zip->close();

        return $file;
    }

    /** Removes theme files (a backup ZIP is kept). Built-in and active themes cannot be removed. */
    public function remove(Theme $theme, ?User $user = null): void
    {
        if ($theme->is_builtin) {
            throw new RuntimeException('Ugrađena tema ne može da se ukloni.');
        }
        if ($theme->is_active) {
            throw new RuntimeException('Aktivna tema ne može da se ukloni – prvo aktivirajte drugu temu.');
        }
        $backup = $this->backupThemeDir($theme->slug, $theme->version);
        File::deleteDirectory($this->themesPath($theme->slug));
        File::deleteDirectory(public_path('themes/'.$theme->slug));
        $this->event($theme->slug, 'removed', null, $user, ['backup' => $backup ? basename($backup) : null]);
        $theme->delete();
    }

    private function event(string $slug, string $action, ?string $from, ?User $user, array $meta = []): void
    {
        ThemeEvent::create(['theme_slug' => $slug, 'action' => $action, 'from_slug' => $from, 'user_id' => $user?->id, 'meta' => $meta ?: null]);
        Audit::log('theme_'.$action, null, sr_text('Tema: :slug:from', ['slug' => $slug, 'from' => $from ? sr_text(' (prethodna: :from)', ['from' => $from]) : '']));
    }
}
