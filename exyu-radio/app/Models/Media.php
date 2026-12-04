<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    use Auditable, HasTranslations;

    protected $table = 'media';

    protected $fillable = ['disk', 'path', 'filename', 'original_name', 'mime_type', 'extension', 'size', 'width', 'height', 'folder', 'alt', 'title', 'caption', 'variants', 'uploaded_by', 'license', 'credit', 'source_url', 'rights_confirmed'];

    /** Usage rights of a file (2.4.1). A photo may be used by the AI journalist only when the rights are confirmed. */
    public const LICENSES = ['own' => 'Sopstvena fotografija / arhiva radija', 'licensed' => 'Licencirana (kupljena ili ustupljena uz dozvolu)', 'press' => 'Promo / press fotografija za medije', 'cc' => 'Creative Commons (uz navođenje autora)', 'public_domain' => 'Javno dobro', 'cover' => 'Omot izdanja (prava zadržava izdavač – prikazuje se samo uz album)', 'unknown' => 'Nepoznato – ne koristiti bez provere'];

    public function hasUsageRights(): bool
    {
        return $this->rights_confirmed && in_array($this->license, ['own', 'licensed', 'press', 'cc', 'public_domain'], true);
    }

    protected array $translatable = ['alt', 'title', 'caption'];

    protected $casts = ['variants' => 'array', 'rights_confirmed' => 'boolean'];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    public function url(?string $variant = null): string
    {
        $path = $variant && isset($this->variants[$variant]) ? $this->variants[$variant] : $this->path;

        return $this->disk === 'uploads' ? asset('uploads/'.$path) : Storage::disk($this->disk)->url($path);
    }

    public function altText(?string $locale = null): string
    {
        return (string) ($this->t('alt', $locale) ?: $this->t('title', $locale) ?: pathinfo($this->original_name, PATHINFO_FILENAME));
    }

    public function srcset(): string
    {
        $parts = [];
        foreach (['small' => 480, 'medium' => 960, 'large' => 1600] as $k => $w) {
            if (isset($this->variants[$k])) {
                $parts[] = $this->url($k).' '.$w.'w';
            }
        }

        return implode(', ', $parts);
    }

    public function toPickerArray(): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url(),
            'thumb' => $this->isImage() ? $this->url(isset($this->variants['thumb']) ? 'thumb' : null) : null,
            'name' => $this->original_name,
            'mime' => $this->mime_type,
            'width' => $this->width,
            'height' => $this->height,
            'size' => $this->size,
            'alt' => $this->alt,
        ];
    }
}
