<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LicenseEvent extends Model
{
    public $timestamps = false;

    public const LABELS = [
        'generated' => 'Licenca izdata', 'issuer_created' => 'Licensing Manager pokrenut', 'activated' => 'Aktivacija', 'activation_denied' => 'Aktivacija odbijena', 'checked' => 'Provera',
        'check_denied' => 'Provera odbijena', 'released' => 'Instalacija oslobođena', 'suspended' => 'Deaktivirana', 'reactivated' => 'Ponovo aktivirana',
        'revoked' => 'Opozvana', 'transfer_allowed' => 'Prenos odobren', 'transferred' => 'Prenesena na drugu instalaciju', 'updated' => 'Izmenjena',
        'key_revealed' => 'Ključ prikazan', 'invalid_key' => 'Nepostojeći ili neispravan ključ', 'rate_limited' => 'Previše pokušaja',
    ];

    protected $fillable = ['license_id', 'event', 'success', 'installation_id', 'domain', 'ip_hash', 'message', 'user_id', 'created_at'];

    protected $casts = ['success' => 'boolean', 'created_at' => 'datetime'];

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
