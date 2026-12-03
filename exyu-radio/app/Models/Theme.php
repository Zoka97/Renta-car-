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

    /** Stored value, falling back to the manifest default. */
    public function value(string $key, mixed $default = null): mixed
    {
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
