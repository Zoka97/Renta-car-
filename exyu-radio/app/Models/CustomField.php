<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class CustomField extends Model
{
    use Auditable, HasTranslations;

    public const TYPES = ['text' => 'Tekst', 'textarea' => 'Višeredni tekst', 'number' => 'Broj', 'url' => 'URL', 'date' => 'Datum', 'boolean' => 'Da/Ne', 'select' => 'Izbor', 'image' => 'Slika (Media Library)'];

    protected $fillable = ['entity', 'key', 'label', 'type', 'options', 'is_translatable', 'sort_order'];

    protected array $translatable = ['label'];

    protected $casts = ['options' => 'array', 'is_translatable' => 'boolean'];

    public static function for(string $entity)
    {
        return static::where('entity', $entity)->orderBy('sort_order')->get();
    }
}
