<?php

namespace App\Services\Licensing;

use App\Services\NotificationCenter;
use App\Support\Settings;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Licence of THIS installation (client side).
 *
 * The installation stores the licence key (encrypted) and the last signed answer of the
 * licence server. The answer is verified with the public key embedded in the release
 * (config/licensing.php); it is valid until `valid_until` (= offline period), and the
 * installation renews it once a day from cron.
 */
class LicenseClient
{
    private static ?array $fake = null;

    private ?array $state = null;

    public function __construct(private Settings $settings, private Issuer $issuer) {}

    /** Tests: force a state ('active', 'missing', …) or null for the real check. */
    public static function fake(?string $status): void
    {
        self::$fake = $status === null ? null : ['status' => $status, 'ok' => in_array($status, ['active', 'offline', 'issuer'], true), 'message' => 'test', 'payload' => null];
    }

    public function installationId(): string
    {
        $id = (string) setting('license.installation_id');
        if (! preg_match('/^[A-Za-z0-9-]{16,64}$/', $id)) {
            $id = 'inst-'.Str::lower(Str::random(32));
            $this->settings->set('license.installation_id', $id, 'license');
        }

        return $id;
    }

    public function domain(): ?string
    {
        return Issuer::normalizeDomain(parse_url((string) config('app.url'), PHP_URL_HOST));
    }

    public function embeddedKey(): ?string
    {
        return trim((string) config('licensing.public_key')) ?: null;
    }

    /** This installation runs the Licensing Manager with the key the package trusts. */
    public function isIssuer(): bool
    {
        return $this->issuer->exists() && (! $this->embeddedKey() || hash_equals($this->embeddedKey(), $this->issuer->publicKey()));
    }

    /** Only a package without an embedded licence server (the owner's own build) may start the issuer. */
    public function canBecomeIssuer(): bool
    {
        return ! $this->embeddedKey() && ! $this->issuer->exists();
    }

    public function publicKey(): ?string
    {
        return $this->embeddedKey() ?? ($this->issuer->exists() ? $this->issuer->publicKey() : null);
    }

    public function server(): ?string
    {
        $s = rtrim(trim((string) config('licensing.server')), '/');

        return $s !== '' ? $s : null;
    }

    public function key(): ?string
    {
        return secret_setting('license.key');
    }

    /**
     * @return array{status:string, ok:bool, message:string, payload:?array}
     *   status: issuer | active | offline | missing | unconfigured | invalid | offline_expired | expired | revoked | suspended | pending | wrong_domain | other_installation | released
     */
    public function state(): array
    {
        if (self::$fake) {
            return self::$fake;
        }

        return $this->state ??= $this->compute();
    }

    public function ok(): bool
    {
        return $this->state()['ok'];
    }

    public function forget(): void
    {
        $this->state = null;
    }

    private function compute(): array
    {
        $r = fn (string $status, string $message, ?array $payload = null, bool $ok = false) => compact('status', 'ok', 'message', 'payload');
        if ($this->isIssuer()) {
            return $r('issuer', __('Ova instalacija je izdavač licenci (Licensing Manager) i ne treba joj licenca.'), null, true);
        }
        if (! $this->publicKey()) {
            return $r('unconfigured', __('Ovaj paket nema podešen licencni server.:this', ['this' => ($this->canBecomeIssuer() ? __(' Vlasnik može pokrenuti Licensing Manager na ovoj instalaciji.') : '')]));
        }
        $token = (string) setting('license.token');
        if (! $token || ! $this->key()) {
            return $r('missing', __('Licenca nije aktivirana. Unesite licencni ključ.'));
        }
        $p = $this->verify($token);
        if (! $p) {
            return $r('invalid', __('Zapis licence nije ispravan (potpis se ne slaže). Ponovo aktivirajte licencu.'));
        }
        if (($p['install'] ?? null) !== $this->installationId()) {
            return $r('invalid', __('Licenca je izdata za drugu instalaciju. Ponovo aktivirajte licencu.'), $p);
        }
        $domain = $this->domain();
        if (! $domain || ! Issuer::domainMatches((string) $p['domain'], $domain)) {
            return $r('wrong_domain', __('Licenca važi za domen :domain, a sajt radi na :domain2.', ['domain' => $p['domain'], 'domain2' => ($domain ?: '?')]), $p);
        }
        if ($p['status'] !== 'active') {
            $msg = ['revoked' => 'Licenca je opozvana.', 'suspended' => 'Licenca je deaktivirana od strane izdavača.', 'expired' => 'Licenca je istekla.',
                'pending' => 'Licenca još ne važi.', 'wrong_domain' => 'Licenca ne važi za ovaj domen.', 'other_installation' => 'Licenca je aktivirana na drugoj instalaciji.',
                'released' => 'Ova instalacija je oslobođena. Ponovo unesite ključ.'][$p['status']] ?? 'Licenca nije važeća.';

            return $r($p['status'], __($msg), $p);
        }
        if ($p['expires'] && now()->startOfDay()->gt(\Illuminate\Support\Carbon::parse($p['expires']))) {
            return $r('expired', __('Licenca je istekla :p.', ['p' => \Illuminate\Support\Carbon::parse($p['expires'])->format('d.m.Y')]), $p);
        }
        if (now()->getTimestamp() > (int) $p['valid_until']) {
            return $r('offline_expired', __('Licencni server nije bio dostupan duže od :value dana. Proverite vezu i kliknite „Proveri sada“.', ['value' => config('licensing.grace_days', 14)]), $p);
        }
        $contacted = (int) setting('license.contacted_at');
        if ($contacted && now()->getTimestamp() - $contacted > 2 * 86400) {
            $left = max(0, (int) ceil(((int) $p['valid_until'] - now()->getTimestamp()) / 86400));

            return $r('offline', "Licencni server nije dostupan. Sistem radi još $left dana bez provere.", $p, true);
        }

        return $r('active', __('Licenca je važeća:p.', ['p' => ($p['expires'] ? __(' do :p', ['p' => \Illuminate\Support\Carbon::parse($p['expires'])->format('d.m.Y')]) : __(' (neograničeno)'))]), $p, true);
    }

    public function verify(string $token): ?array
    {
        $pk = $this->publicKey();
        $parts = explode('.', $token);
        if (! $pk || count($parts) !== 2) {
            return null;
        }
        [$json, $sig] = [Issuer::unb64($parts[0]), Issuer::unb64($parts[1])];
        $pkRaw = base64_decode($pk, true);
        if ($json === false || $sig === false || $pkRaw === false || strlen($sig) !== SODIUM_CRYPTO_SIGN_BYTES || strlen($pkRaw) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            return null;
        }
        if (! sodium_crypto_sign_verify_detached($sig, $json, $pkRaw)) {
            return null;
        }
        $p = json_decode($json, true);

        return is_array($p) && ($p['v'] ?? null) === 1 ? $p : null;
    }

    // ------------------------------------------------------------------ actions

    /** @return array{0:bool,1:string} */
    public function activate(string $key): array
    {
        $key = LicenseKey::normalize($key);
        if (! LicenseKey::isValid($key)) {
            return [false, __('Ključ nije ispravan (proverite da li je prepisan tačno, npr. EXYU-2027-XXXX-XXXX-XXXX).')];
        }

        return $this->call('activate', $key, true);
    }

    /** Daily renewal (cron) and the "Proveri sada" button. */
    public function refresh(): array
    {
        if ($this->isIssuer() || ! $this->key() || ! $this->publicKey()) {
            return [$this->ok(), $this->state()['message']];
        }
        $before = $this->state()['status'];
        $result = $this->call('check', $this->key(), false);
        $after = $this->state();
        if ($after['status'] !== $before && in_array($after['status'], ['revoked', 'suspended', 'expired', 'offline', 'offline_expired', 'wrong_domain', 'other_installation', 'released', 'missing'], true)) {
            $msg = in_source_locale(fn () => $this->compute()['message']);
            NotificationCenter::send('license_alert', sr_text('Licenca: :message', ['message' => $msg]), $msg, route('admin.license'), 'license:'.$after['status'], 720);
        }

        return $result;
    }

    public function deactivate(): void
    {
        if ($this->key() && $this->server()) {
            rescue(fn () => $this->http()->post($this->server().'/api/license/release', $this->body($this->key())), null, false);
        }
        $this->settings->setMany(['license.key' => null, 'license.token' => null, 'license.contacted_at' => null], 'license');
        $this->forget();
    }

    private function call(string $action, string $key, bool $storeKey): array
    {
        if ($this->isIssuer()) {
            return [true, __('Ova instalacija je izdavač licenci.')];
        }
        $server = $this->server();
        if (! $server) {
            return [false, __('Licencni server nije podešen u ovom paketu.')];
        }
        if (! str_starts_with($server, 'https://') && ! app()->environment('local', 'testing')) {
            return [false, __('Licencni server mora koristiti HTTPS.')];
        }
        try {
            $res = $this->http()->post($server.'/api/license/'.$action, $this->body($key));
        } catch (\Throwable $e) {
            $this->settings->set('license.last_error', sr_text('Licencni server nije dostupan: :e', ['e' => Str::limit($e->getMessage(), 150)]), 'license');
            $this->forget();

            return [false, __('Licencni server nije dostupan. :storekey', ['storekey' => ($storeKey ? __('Pokušajte ponovo kasnije.') : __('Sistem nastavlja da radi tokom offline perioda.'))])];
        }
        $data = (array) $res->json();
        $msg = (string) ($data['message'] ?? (__('Odgovor servera: HTTP :status', ['status' => $res->status()])));
        $token = $data['token'] ?? null;
        if ($token && $this->verify($token)) {
            $values = ['license.token' => $token, 'license.contacted_at' => now()->getTimestamp(), 'license.last_error' => null];
            if ($storeKey) {
                $values['license.key'] = Crypt::encryptString($key);
            }
            $this->settings->setMany($values, 'license');
        } elseif ($token) {
            $msg = __('Odgovor licencnog servera nije potpisan ispravnim ključem – odbijen.');
        } elseif (in_array($res->status(), [404, 422], true) && ! $storeKey) {
            // The licence no longer exists on the server.
            $this->settings->setMany(['license.token' => null, 'license.contacted_at' => now()->getTimestamp(), 'license.last_error' => $msg], 'license');
        } else {
            $this->settings->set('license.last_error', $msg, 'license');
        }
        $this->forget();

        return [$res->successful() && $this->ok(), $msg];
    }

    private function body(string $key): array
    {
        return ['key' => $key, 'installation_id' => $this->installationId(), 'domain' => $this->domain(), 'version' => config('exyu.version')];
    }

    private function http()
    {
        return Http::timeout(15)->acceptJson()->withUserAgent('ExYuRadioCMS/'.config('exyu.version'));
    }
}
