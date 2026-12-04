<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/** TOTP two-factor authentication (Google Authenticator, Authy, 1Password, Microsoft Authenticator…). */
class TwoFactor
{
    public function __construct(private Google2FA $g = new Google2FA) {}

    public function generateSecret(): string
    {
        return $this->g->generateSecretKey(32);
    }

    public function qrSvg(User $user, string $secret): string
    {
        $url = $this->g->getQRCodeUrl((string) setting('site.name', 'EXYU RADIO'), $user->email, $secret);
        $writer = new Writer(new ImageRenderer(new RendererStyle(220, 1), new SvgImageBackEnd));

        return $writer->writeString($url);
    }

    public function verify(string $secret, string $code, ?int $userId = null): bool
    {
        $code = preg_replace('/\s+/', '', $code);
        if (! preg_match('/^\d{6}$/', $code)) {
            return false;
        }
        // Prevent replay of the same code inside its validity window.
        $key = 'exyu.2fa.used.'.($userId ?? 'x').'.'.$code;
        if ($userId && Cache::has($key)) {
            return false;
        }
        $ok = (bool) $this->g->verifyKey($secret, $code, 1);
        if ($ok && $userId) {
            Cache::put($key, true, 120);
        }

        return $ok;
    }

    public function currentCode(string $secret): string
    {
        return $this->g->getCurrentOtp($secret);
    }

    public function recoveryCodes(): array
    {
        return collect(range(1, 8))->map(fn () => Str::upper(Str::random(5).'-'.Str::random(5)))->all();
    }

    public function useRecoveryCode(User $user, string $code): bool
    {
        $codes = $user->two_factor_recovery_codes ?? [];
        $code = Str::upper(trim($code));
        if (! in_array($code, $codes, true)) {
            return false;
        }
        $user->forceFill(['two_factor_recovery_codes' => array_values(array_diff($codes, [$code]))])->save();

        return true;
    }
}
