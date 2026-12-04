<?php

namespace App\Services\Licensing;

use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\LicenseEvent;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Licensing Manager – issuer side. Runs on the owner's installation.
 *
 * The Ed25519 key pair in storage/app/licensing/issuer.key signs every answer of the
 * licence API, so installations accept only answers from this server. The same key
 * encrypts the stored licence keys: with a backup of the database AND this key file
 * the issuer can be moved to a new server (APP_KEY is not needed).
 */
class Issuer
{
    public const EXPORT_PREFIX = 'EXYU-ISSUER-KEY-v1:';

    public const MAX_FAILURES_PER_HOUR = 10;

    private ?string $keypair = null;

    public function path(): string
    {
        return config('licensing.issuer_key') ?: storage_path('app/licensing/issuer.key');
    }

    public function exists(): bool
    {
        return is_file($this->path());
    }

    public function init(): void
    {
        abort_if($this->exists(), 409, 'Ključ izdavača već postoji.');
        $this->write(sodium_crypto_sign_keypair());
    }

    public function export(): string
    {
        return self::EXPORT_PREFIX.base64_encode($this->keypair());
    }

    public function import(string $data, bool $force = false): void
    {
        $data = trim($data);
        $raw = str_starts_with($data, self::EXPORT_PREFIX) ? base64_decode(substr($data, strlen(self::EXPORT_PREFIX)), true) : false;
        if ($raw === false || strlen($raw) !== SODIUM_CRYPTO_SIGN_KEYPAIRBYTES) {
            throw new \InvalidArgumentException('Neispravan fajl ključa izdavača.');
        }
        if ($this->exists() && ! $force) {
            throw new \RuntimeException('Ključ izdavača već postoji (koristite --force za zamenu).');
        }
        $this->write($raw);
    }

    public function publicKey(): string
    {
        return base64_encode(sodium_crypto_sign_publickey($this->keypair()));
    }

    /** Signed token: base64url(payload).base64url(signature). */
    public function sign(array $payload): string
    {
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return self::b64($json).'.'.self::b64(sodium_crypto_sign_detached($json, sodium_crypto_sign_secretkey($this->keypair())));
    }

    // ------------------------------------------------------------------ licences

    /** @return array{0:License,1:string} the licence and its plain key (shown to the owner) */
    public function generate(array $data, ?User $by = null): array
    {
        do {
            $key = LicenseKey::generate();
        } while (License::where('key_hash', LicenseKey::hash($key))->exists());
        $license = License::create([
            'key_hash' => LicenseKey::hash($key), 'key_encrypted' => $this->encrypt($key), 'key_hint' => LicenseKey::hint($key),
            'customer' => $data['customer'], 'customer_email' => $data['customer_email'] ?? null,
            'domain' => self::normalizeDomain($data['domain'] ?? null), 'status' => 'active',
            'starts_at' => $data['starts_at'] ?? now()->toDateString(), 'expires_at' => $data['expires_at'] ?? null,
            'notes' => $data['notes'] ?? null, 'created_by' => $by?->id,
        ]);
        $this->event($license, 'generated', true, null, null, null, sr_text('Trajanje: :license', ['license' => ($license->expires_at ? sr_text('do :license', ['license' => $license->expires_at->format('d.m.Y')]) : sr_text('neograničeno'))]), $by);

        return [$license, $key];
    }

    public function revealKey(License $license): string
    {
        return $this->decrypt($license->key_encrypted);
    }

    public function event(?License $license, string $event, bool $success = true, ?string $install = null, ?string $domain = null, ?string $ip = null, ?string $message = null, ?User $by = null): void
    {
        LicenseEvent::create([
            'license_id' => $license?->id, 'event' => $event, 'success' => $success, 'installation_id' => $install ? mb_substr($install, 0, 64) : null,
            'domain' => $domain ? mb_substr($domain, 0, 190) : null, 'ip_hash' => $ip ? hash('sha256', $ip.config('app.key')) : null,
            'message' => $message ? mb_substr($message, 0, 300) : null, 'user_id' => $by?->id ?? auth()->id(), 'created_at' => now(),
        ]);
    }

    // ------------------------------------------------------------------ API (called by installations)

    /**
     * @param  string  $action  activate | check | release
     * @return array{0:int,1:array} HTTP status and JSON body
     */
    public function handle(string $action, array $in, string $ip): array
    {
        $limiter = 'license-fail|'.$ip;
        if (RateLimiter::tooManyAttempts($limiter, self::MAX_FAILURES_PER_HOUR)) {
            $this->event(null, 'rate_limited', false, $in['installation_id'] ?? null, $in['domain'] ?? null, $ip, sr_text('Privremena blokada posle neuspelih pokušaja'));

            return [429, ['ok' => false, 'message' => 'Previše neuspelih pokušaja. Pokušajte ponovo za sat vremena.']];
        }
        $key = LicenseKey::normalize((string) ($in['key'] ?? ''));
        $install = (string) ($in['installation_id'] ?? '');
        $domain = self::normalizeDomain($in['domain'] ?? null);
        if (! preg_match('/^[A-Za-z0-9-]{16,64}$/', $install) || ! $domain) {
            return [422, ['ok' => false, 'message' => 'Neispravan zahtev (instalacija ili domen).']];
        }
        $fail = function (?License $l, string $event, string $msg, int $code, ?string $status = null) use ($limiter, $install, $domain, $ip, $key) {
            if (! $l) {
                RateLimiter::hit($limiter, 3600);
            }
            $this->event($l, $event, false, $install, $domain, $ip, $msg.($l ? '' : ' (…'.LicenseKey::hint($key).')'));
            $body = ['ok' => false, 'message' => $msg];
            if ($l && $status) {
                $body['token'] = $this->sign($this->payload($l, $install, $domain, $status));
            }

            return [$code, $body];
        };

        if (! LicenseKey::isValid($key)) {
            return $fail(null, 'invalid_key', 'Licencni ključ nije ispravan.', 422);
        }
        $license = License::where('key_hash', LicenseKey::hash($key))->first();
        if (! $license) {
            return $fail(null, 'invalid_key', 'Licenca sa ovim ključem ne postoji.', 404);
        }
        $denied = $action === 'activate' ? 'activation_denied' : 'check_denied';
        if (($state = $license->state()) !== 'active') {
            $msg = ['revoked' => 'Licenca je opozvana.', 'suspended' => 'Licenca je deaktivirana.', 'expired' => 'Licenca je istekla '.$license->expires_at?->format('d.m.Y').'.', 'pending' => 'Licenca važi od '.$license->starts_at->format('d.m.Y').'.'][$state];

            return $fail($license, $denied, $msg, 403, $state);
        }
        if ($license->domain && ! self::domainMatches($license->domain, $domain)) {
            return $fail($license, $denied, 'Licenca važi samo za domen '.$license->domain.'.', 403, 'wrong_domain');
        }

        $current = $license->activations()->where('status', 'active')->first();
        if ($action === 'release') {
            if ($current && $current->installation_id === $install) {
                $current->update(['status' => 'released', 'released_at' => now()]);
                $this->event($license, 'released', true, $install, $domain, $ip, sr_text('Oslobodila sama instalacija'));
            }

            return [200, ['ok' => true, 'message' => 'Instalacija je oslobođena.']];
        }
        if ($current && $current->installation_id !== $install) {
            if ($action === 'activate' && $license->transfer_allowed) {
                $current->update(['status' => 'released', 'released_at' => now()]);
                $license->transfer_allowed = false;
                $this->event($license, 'transferred', true, $install, $domain, $ip, sr_text('Sa :domain na :domain2', ['domain' => $current->domain, 'domain2' => $domain]));
                $current = null;
            } else {
                return $fail($license, $denied, 'Licenca je već aktivirana na drugoj instalaciji ('.$current->domain.'). Za prenos se obratite izdavaocu licence.', 409, 'other_installation');
            }
        }
        if (! $current) {
            if ($action !== 'activate') {
                return $fail($license, $denied, 'Ova instalacija nije aktivirana (ili je oslobođena). Ponovo unesite ključ.', 403, 'released');
            }
            $current = $license->activations()->create(['installation_id' => $install, 'domain' => $domain, 'status' => 'active', 'activated_at' => now()]);
            $this->event($license, 'activated', true, $install, $domain, $ip, sr_text('Verzija :in', ['in' => mb_substr((string) ($in['version'] ?? '?'), 0, 20)]));
        } else {
            $this->event($license, 'checked', true, $install, $domain, $ip);
        }
        $current->update(['domain' => $domain, 'version' => mb_substr((string) ($in['version'] ?? ''), 0, 20) ?: null, 'ip_hash' => hash('sha256', $ip.config('app.key')), 'last_check_at' => now()]);
        $license->installation_id = $install;
        $license->save();

        return [200, ['ok' => true, 'message' => 'Licenca je važeća.', 'token' => $this->sign($this->payload($license, $install, $domain, 'active'))]];
    }

    private function payload(License $l, string $install, string $domain, string $status): array
    {
        return [
            'v' => 1, 'lic' => $l->id, 'hint' => $l->key_hint, 'customer' => $l->customer, 'domain' => $l->domain ?: $domain, 'bound' => (bool) $l->domain,
            'install' => $install, 'status' => $status, 'starts' => $l->starts_at->toDateString(), 'expires' => $l->expires_at?->toDateString(),
            'issued' => now()->getTimestamp(), 'valid_until' => now()->addDays((int) config('licensing.grace_days', 14))->getTimestamp(),
        ];
    }

    // ------------------------------------------------------------------ helpers

    public static function normalizeDomain(?string $d): ?string
    {
        $d = mb_strtolower(trim((string) $d));
        $d = preg_replace('#^[a-z]+://#', '', $d);
        $d = preg_replace('#[/:?].*$#', '', $d);
        $d = preg_replace('/^www\./', '', $d);

        return $d !== '' && preg_match('/^[a-z0-9.-]+$/', $d) ? $d : null;
    }

    /** The bound domain itself or any of its subdomains (www, staging copy). */
    public static function domainMatches(string $bound, string $domain): bool
    {
        return $domain === $bound || str_ends_with($domain, '.'.$bound);
    }

    public static function b64(string $s): string
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    }

    public static function unb64(string $s): string|false
    {
        return base64_decode(strtr($s, '-_', '+/'), true);
    }

    private function keypair(): string
    {
        if ($this->keypair === null) {
            abort_unless($this->exists(), 409, 'Licensing Manager nije pokrenut na ovoj instalaciji.');
            $raw = base64_decode(trim((string) file_get_contents($this->path())), true);
            abort_unless($raw !== false && strlen($raw) === SODIUM_CRYPTO_SIGN_KEYPAIRBYTES, 500, 'Fajl ključa izdavača je oštećen.');
            $this->keypair = $raw;
        }

        return $this->keypair;
    }

    private function write(string $keypair): void
    {
        @mkdir(dirname($this->path()), 0700, true);
        file_put_contents($this->path(), base64_encode($keypair));
        @chmod($this->path(), 0600);
        @file_put_contents(dirname($this->path()).'/.htaccess', "Require all denied\n");
        $this->keypair = $keypair;
    }

    private function boxKey(): string
    {
        return sodium_crypto_generichash(sodium_crypto_sign_secretkey($this->keypair()), 'exyu-license-store', SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
    }

    private function encrypt(string $plain): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        return base64_encode($nonce.sodium_crypto_secretbox($plain, $nonce, $this->boxKey()));
    }

    private function decrypt(string $stored): string
    {
        $raw = base64_decode($stored, true);
        $plain = $raw ? sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $this->boxKey()) : false;
        abort_if($plain === false, 500, 'Ključ se ne može dešifrovati (drugi ključ izdavača).');

        return $plain;
    }
}
