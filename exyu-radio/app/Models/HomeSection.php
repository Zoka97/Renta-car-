<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class HomeSection extends Model
{
    use Auditable, HasTranslations;

    protected $fillable = ['type', 'title', 'subtitle', 'content', 'settings', 'is_active', 'sort_order'];

    protected array $translatable = ['title', 'subtitle', 'content'];

    protected $casts = ['settings' => 'array', 'is_active' => 'boolean'];

    public function setting(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings, $key, $default);
    }
}
