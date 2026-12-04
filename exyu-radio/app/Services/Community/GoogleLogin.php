<?php

namespace App\Services\Community;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * "Prijava preko Google naloga" for listeners (2.7.6) – OAuth 2.0 / OpenID Connect authorization code flow with PKCE.
 * The client ID and the (encrypted) client secret are set in Admin → Podešavanja → Zajednica slušalaca.
 * Only the name, the verified email and the Google account ID are used; nothing is posted to Google.
 */
class GoogleLogin
{
    public const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';

    public const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    public const USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

    public static function enabled(): bool
    {
        return (bool) setting('community.google_login', false) && self::clientId() !== '' && (string) secret_setting('community.google_client_secret') !== '';
    }

    public static function clientId(): string
    {
        return trim((string) setting('community.google_client_id', ''));
    }

    /** The address to enter in Google Cloud Console → Credentials → Authorized redirect URIs. */
    public static function redirectUri(): string
    {
        return route('google.callback');
    }

    /** URL of Google's consent screen; $state and $verifier are kept in the session by the caller. */
    public function authorizeUrl(string $state, string $verifier): string
    {
        return self::AUTH_URL.'?'.http_build_query([
            'client_id' => self::clientId(), 'redirect_uri' => self::redirectUri(), 'response_type' => 'code',
            'scope' => 'openid email profile', 'state' => $state, 'prompt' => 'select_account',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='), 'code_challenge_method' => 'S256',
        ]);
    }

    /**
     * Exchanges the code for the Google profile. Returns ['sub', 'email', 'name', 'locale'] of a VERIFIED email,
     * or throws \RuntimeException with a message for the listener.
     */
    public function user(string $code, string $verifier): array
    {
        $token = Http::asForm()->timeout(20)->post(self::TOKEN_URL, [
            'code' => $code, 'client_id' => self::clientId(), 'client_secret' => (string) secret_setting('community.google_client_secret'),
            'redirect_uri' => self::redirectUri(), 'grant_type' => 'authorization_code', 'code_verifier' => $verifier,
        ]);
        if (! $token->successful() || ! $token->json('access_token')) {
            throw new \RuntimeException(__('Google nije potvrdio prijavu. Pokušajte ponovo.'));
        }
        $info = Http::withToken((string) $token->json('access_token'))->acceptJson()->timeout(20)->get(self::USERINFO_URL);
        if (! $info->successful() || ! $info->json('sub') || ! $info->json('email')) {
            throw new \RuntimeException(__('Podaci Google naloga nisu dostupni. Pokušajte ponovo.'));
        }
        if (! filter_var($info->json('email_verified'), FILTER_VALIDATE_BOOLEAN)) {
            throw new \RuntimeException(__('Email adresa Google naloga nije potvrđena kod Google-a.'));
        }

        return [
            'sub' => Str::limit((string) $info->json('sub'), 64, ''),
            'email' => Str::lower((string) $info->json('email')),
            'name' => Str::limit(trim(strip_tags((string) ($info->json('name') ?: $info->json('given_name') ?: Str::before((string) $info->json('email'), '@')))), 80, ''),
            'locale' => substr((string) $info->json('locale'), 0, 2),
        ];
    }
}
