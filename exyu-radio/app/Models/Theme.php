<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Theme extends Model
{
    protected $fillable = ['slug', 'name', 'version', 'author', 'description', 'manifest', 'settings', 'is_active', 'is_builtin', 'activated_at'];

    protected $casts = ['manifest' => 'array', 'settings' => 'array', 'is_active' => 'boolean', 'is_builtin' => 'boolean', 'activated_at' => 'datetime'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** Setting schema declared in theme.json. */
    public function schema(): array
    {
        return (array) data_get($this->manifest, 'settings', []);
    }

    /** Unsaved values shown only in an administrator's preview (e.g. a colour palette being tried out). */
    public array $previewOverrides = [];

    /** Ready-made colour palettes declared in theme.json (key => [name, description, values]). */
    public function presets(): array
    {
        return (array) data_get($this->manifest, 'presets', []);
    }

    /** Named swatches offered next to every colour field. */
    public function palette(): array
    {
        return (array) data_get($this->manifest, 'palette', []);
    }

    /** Key of the preset whose colours match the current values, or null for a custom combination. */
    public function activePreset(): ?string
    {
        foreach ($this->presets() as $key => $p) {
            $match = true;
            foreach ((array) ($p['values'] ?? []) as $k => $v) {
                if (strcasecmp((string) $this->value($k), (string) $v) !== 0) {
                    $match = false;
                    break;
                }
            }
            if ($match) {
                return (string) $key;
            }
        }

        return null;
    }

    /** Stored value, falling back to the manifest default. */
    public function value(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->previewOverrides)) {
            return $this->previewOverrides[$key];
        }
        $stored = $this->settings ?? [];
        if (array_key_exists($key, $stored) && $stored[$key] !== null && $stored[$key] !== '') {
            return $stored[$key];
        }

        return data_get($this->manifest, "settings.$key.default", $default);
    }

    public function path(string $rel = ''): string
    {
        return base_path('themes/'.$this->slug.($rel !== '' ? '/'.ltrim($rel, '/') : ''));
    }

    public function filesPresent(): bool
    {
        return is_file($this->path('theme.json'));
    }

    public function assetUrl(string $rel): string
    {
        return asset('themes/'.$this->slug.'/'.ltrim($rel, '/')).'?v='.rawurlencode($this->version);
    }

    public function previewImageUrl(): ?string
    {
        $img = data_get($this->manifest, 'screenshot');

        return $img && is_file($this->path('assets/'.$img)) ? $this->assetUrl($img) : null;
    }
}
