<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Listener;
use App\Services\Community\GoogleLogin;
use App\Support\SecurityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Listener sign-in / registration with Google (2.7.6).
 *  - known Google account → signed in;
 *  - existing account with the same (Google-verified) email → linked and signed in;
 *  - otherwise a new account is created (when registration is open) – the email is already verified by Google.
 */
class GoogleAuthController extends Controller
{
    public function redirect(Request $request, GoogleLogin $google)
    {
        abort_unless(module_enabled('community') && GoogleLogin::enabled(), 404);
        $locale = in_array($request->query('lang'), locales(), true) ? $request->query('lang') : app()->getLocale();
        $state = Str::random(40);
        $verifier = Str::random(64);
        $request->session()->put('google_login', ['state' => $state, 'verifier' => $verifier, 'locale' => $locale, 'link' => (bool) $request->query('link') && Auth::guard('listener')->check()]);

        return redirect()->away($google->authorizeUrl($state, $verifier));
    }

    public function callback(Request $request, GoogleLogin $google)
    {
        abort_unless(module_enabled('community') && GoogleLogin::enabled(), 404);
        $saved = (array) $request->session()->pull('google_login', []);
        $locale = $saved['locale'] ?? config('app.locale');
        app()->setLocale($locale);
        $login = lroute('account.login', [], $locale);
        if (! $saved || ! is_string($request->query('state')) || ! hash_equals((string) $saved['state'], $request->query('state'))) {
            return redirect($login)->with('error', __('Prijava preko Google-a je istekla ili nije ispravna. Pokušajte ponovo.'));
        }
        if ($request->query('error') || ! is_string($request->query('code'))) {
            return redirect($login)->with('error', __('Prijava preko Google-a je otkazana.'));
        }
        try {
            $g = $google->user($request->query('code'), (string) $saved['verifier']);
        } catch (\Throwable $e) {
            SecurityLogger::log('listener_google_failed', 'notice', meta: ['reason' => Str::limit($e->getMessage(), 120)]);

            return redirect($login)->with('error', $e instanceof \RuntimeException ? $e->getMessage() : __('Prijava preko Google-a nije uspela. Pokušajte ponovo.'));
        }

        $guard = Auth::guard('listener');
        // linking from the account page
        if (! empty($saved['link']) && $guard->check()) {
            $me = $guard->user();
            if (Listener::where('google_id', $g['sub'])->whereKeyNot($me->id)->exists()) {
                return redirect(lroute('account', [], $locale))->with('error', __('Ovaj Google nalog je već povezan sa drugim nalogom slušaoca.'));
            }
            $me->forceFill(['google_id' => $g['sub']])->save();

            return redirect(lroute('account', [], $locale))->with('success', __('Google nalog je povezan. Možete se prijavljivati jednim klikom.'));
        }

        $listener = Listener::where('google_id', $g['sub'])->first();
        $created = false;
        if (! $listener && ($listener = Listener::where('email', $g['email'])->first())) {
            // Google confirmed that this person owns the email address → the existing account is linked
            $listener->forceFill(['google_id' => $g['sub'], 'email_verified_at' => $listener->email_verified_at ?? now()])->save();
        }
        if (! $listener) {
            if (! setting('community.registration_open', true)) {
                return redirect($login)->with('error', __('Registracija novih naloga je trenutno zatvorena.'));
            }
            $listener = Listener::create(['name' => $g['name'] ?: __('Slušalac'), 'email' => $g['email'], 'password' => Str::random(48),
                'locale' => in_array($g['locale'], locales(), true) ? $g['locale'] : $locale]);
            $listener->forceFill(['google_id' => $g['sub'], 'has_password' => false, 'email_verified_at' => now(), 'terms_accepted_at' => now()])->save();
            $created = true;
        }
        if ($listener->is_banned) {
            return redirect($login)->with('error', __('Nalog je blokiran.'));
        }
        $guard->login($listener, true);
        $request->session()->regenerate();
        $listener->forceFill(['last_login_at' => now()])->save();
        SecurityLogger::log($created ? 'listener_google_registered' : 'listener_google_login', 'info', meta: ['listener_id' => $listener->id]);

        return redirect()->intended(lroute('account', [], $locale))
            ->with('success', $created ? __('Dobro došli! Nalog je napravljen preko Google-a.') : __('Prijavljeni ste preko Google-a.'));
    }
}
