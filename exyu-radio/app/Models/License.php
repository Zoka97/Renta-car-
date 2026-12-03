<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class License extends Model
{
    public const STATUSES = ['active' => 'Aktivna', 'suspended' => 'Deaktivirana', 'revoked' => 'Opozvana'];

    protected $fillable = ['key_hash', 'key_encrypted', 'key_hint', 'customer', 'customer_email', 'domain', 'installation_id', 'status', 'starts_at', 'expires_at', 'transfer_allowed', 'notes', 'created_by'];

    protected $hidden = ['key_encrypted', 'key_hash'];

    protected $casts = ['starts_at' => 'date', 'expires_at' => 'date', 'transfer_allowed' => 'boolean'];

    public function activations(): HasMany
    {
        return $this->hasMany(LicenseActivation::class)->latest('id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(LicenseEvent::class)->latest('id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->endOfDay()->isPast();
    }

    public function notStarted(): bool
    {
        return $this->starts_at->startOfDay()->isFuture();
    }

    /** Display state: active / expired / not started / suspended / revoked. */
    public function state(): string
    {
        return match (true) {
            $this->status !== 'active' => $this->status,
            $this->isExpired() => 'expired',
            $this->notStarted() => 'pending',
            default => 'active',
        };
    }

    public static function stateLabel(string $state): string
    {
        return ['active' => 'Aktivna', 'expired' => 'Istekla', 'pending' => 'Počinje kasnije', 'suspended' => 'Deaktivirana', 'revoked' => 'Opozvana'][$state] ?? $state;
    }

    public static function stateBadge(string $state): string
    {
        return ['active' => 'badge-green', 'pending' => 'badge-gray', 'expired' => 'badge-orange', 'suspended' => 'badge-orange', 'revoked' => 'badge-red'][$state] ?? 'badge-gray';
    }
}
