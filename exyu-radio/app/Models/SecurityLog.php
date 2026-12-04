<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecurityLog extends Model
{
    public $timestamps = false;

    public const EVENTS = [
        'login_success' => 'Uspešna prijava', 'login_failed' => 'Neuspešna prijava', 'lockout' => 'Privremena blokada (brute-force)',
        'logout' => 'Odjava', '2fa_failed' => 'Neispravan 2FA kod', '2fa_enabled' => '2FA uključen', '2fa_disabled' => '2FA isključen',
        'password_changed' => 'Promena lozinke', 'email_changed' => 'Promena emaila naloga', 'integrations_checked' => 'Provera integracija', 'password_reset' => 'Reset lozinke', 'captcha_failed' => 'Neuspešna CAPTCHA',
        'ip_blocked' => 'IP blokiran', 'blocked_request' => 'Zahtev sa blokirane IP adrese', 'inactive_login' => 'Prijava neaktivnog naloga',
        'upload_rejected' => 'Odbijen upload', 'spam_blocked' => 'Blokiran spam', 'permission_denied' => 'Odbijen pristup',
        'backup_created' => 'Kreiran backup', 'backup_downloaded' => 'Preuzet backup', 'backup_restored' => 'Vraćen backup', 'system_updated' => 'Ažuriran sistem', 'installer_blocked' => 'Pokušaj pristupa instalaciji',
        'login_password_ok' => 'Lozinka ispravna, čeka 2FA', 'login_denied' => 'Odbijena prijava (bez pristupa)', 'ip_autoblocked' => 'IP automatski blokiran',
        'password_reset_requested' => 'Zahtev za reset lozinke', '2fa_recovery_used' => 'Iskorišćen rezervni 2FA kod', '2fa_reset' => '2FA resetovan od strane administratora',
    ];

    protected $fillable = ['user_id', 'event', 'level', 'email', 'ip', 'user_agent', 'meta', 'created_at'];

    protected $casts = ['meta' => 'array', 'created_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
