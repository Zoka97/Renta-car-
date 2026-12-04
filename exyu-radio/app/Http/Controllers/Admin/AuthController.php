<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlockedIp;
use App\Models\SecurityLog;
use App\Models\User;
use App\Services\TwoFactor;
use App\Support\SecurityLogger;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:191', 'password' => 'required|string|max:200']);
        $remember = $request->boolean('remember');

        if (! Auth::attempt(['email' => mb_strtolower($data['email']), 'password' => $data['password']], $remember)) {
            $this->maybeAutoBlock($request);

            return back()->withInput($request->only('email', 'remember'))->withErrors(['email' => __('Pogrešan email ili lozinka.')]);
        }

        $user = $request->user();
        if (! $user->canAccessAdmin()) {
            Auth::logout();
            SecurityLogger::log('login_denied', 'warning', $user->id, $user->email);

            return back()->withErrors(['email' => __('Nalog nema pristup administraciji ili je deaktiviran.')]);
        }

        $request->session()->regenerate();
        $request->session()->forget('2fa_passed');
        if (Hash::needsRehash($user->password)) {
            $user->forceFill(['password' => $data['password']])->saveQuietly();
        }
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->saveQuietly();

        if ($user->hasTwoFactorEnabled()) {
            SecurityLogger::log('login_password_ok', 'info', $user->id, $user->email);

            return redirect()->route('admin.2fa.challenge');
        }
        SecurityLogger::log('login_success', 'info', $user->id, $user->email);

        return redirect()->intended(route('admin.dashboard'));
    }

    private function maybeAutoBlock(Request $request): void
    {
        $limit = (int) setting('security.autoblock_failures', 20);
        if ($limit < 1) {
            return;
        }
        $ip = $request->ip();
        $count = SecurityLog::where('ip', $ip)->whereIn('event', ['login_failed', '2fa_failed'])->where('created_at', '>=', now()->subHour())->count();
        if ($count >= $limit && ! BlockedIp::where('ip', $ip)->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->exists()) {
            BlockedIp::create(['ip' => $ip, 'reason' => "Automatski: $count neuspešnih prijava u satu", 'expires_at' => now()->addMinutes((int) setting('security.autoblock_minutes', 60))]);
            SecurityLogger::log('ip_autoblocked', 'critical', null, null, ['failures' => $count]);
        }
    }

    public function showChallenge(Request $request)
    {
        if (! $request->user()->hasTwoFactorEnabled() || $request->session()->get('2fa_passed')) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.challenge');
    }

    public function challenge(Request $request, TwoFactor $tf)
    {
        $request->validate(['code' => 'required|string|max:20']);
        $user = $request->user();
        $code = trim($request->input('code'));
        $ok = str_contains($code, '-')
            ? $tf->useRecoveryCode($user, $code)
            : $tf->verify($user->two_factor_secret, $code, $user->id);
        if (! $ok) {
            SecurityLogger::log('2fa_failed', 'warning', $user->id, $user->email);
            $this->maybeAutoBlock($request);

            return back()->withErrors(['code' => __('Neispravan kod.')]);
        }
        $request->session()->regenerate();
        $request->session()->put('2fa_passed', true);
        SecurityLogger::log(str_contains($code, '-') ? '2fa_recovery_used' : 'login_success', 'info', $user->id, $user->email);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        $u = $request->user();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        if ($u) {
            SecurityLogger::log('logout', 'info', $u->id, $u->email);
        }

        return redirect()->route('admin.login')->with('success', __('Odjavljeni ste.'));
    }

    public function showForgot()
    {
        return view('admin.auth.forgot');
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        Password::sendResetLink(['email' => mb_strtolower($request->email)]);
        SecurityLogger::log('password_reset_requested', 'info', null, $request->email);

        // Same answer whether or not the account exists (no user enumeration).
        return back()->with('success', __('Ako nalog postoji, poslali smo link za promenu lozinke na navedenu adresu.'));
    }

    public function showReset(Request $request, string $token)
    {
        return view('admin.auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => 'required', 'email' => 'required|email',
            'password' => ['required', 'confirmed', \Illuminate\Validation\Rules\Password::min(12)->mixedCase()->numbers()],
        ]);
        $status = Password::reset($request->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60), 'password_changed_at' => now()])->save();
            event(new PasswordReset($user));
            SecurityLogger::log('password_reset', 'info', $user->id, $user->email);
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('admin.login')->with('success', __('Lozinka je promenjena. Prijavite se.'))
            : back()->withErrors(['email' => __('Link je nevažeći ili je istekao.')]);
    }
}
