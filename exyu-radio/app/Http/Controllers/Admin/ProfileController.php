<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Notifications\EmailChangedNotice;
use App\Services\TwoFactor;
use App\Support\SecurityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('admin.profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:191', Rule::unique('users')->ignore($user->id)],
            'bio' => 'nullable|string|max:2000',
            'avatar_media_id' => 'nullable|exists:media,id',
            // Changing the login e-mail requires the current password (protects an unattended open session).
            'current_password' => [Rule::requiredIf(fn () => mb_strtolower((string) $request->input('email')) !== mb_strtolower((string) $user->email)), 'nullable', 'current_password'],
        ]);
        unset($data['current_password']);
        $data['email'] = mb_strtolower($data['email']);
        $oldEmail = $user->email;
        $user->update($data);
        if ($oldEmail !== $user->email) {
            SecurityLogger::log('email_changed', 'warning', $user->id, $user->email, ['old_email' => $oldEmail]);
            rescue(fn () => Notification::route('mail', $oldEmail)->notify(new EmailChangedNotice($user->name, $user->email, (string) $request->ip())), report: false);
        }

        return back()->with('success', __('Profil je sačuvan.'));
    }

    public function password(Request $request)
    {
        $request->validate([
            'current_password' => 'required|current_password',
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()],
        ]);
        $user = $request->user();
        $user->forceFill(['password' => $request->password, 'password_changed_at' => now()])->save();
        SecurityLogger::log('password_changed', 'info', $user->id, $user->email);

        return back()->with('success', __('Lozinka je promenjena.'));
    }

    public function twoFactor(Request $request, TwoFactor $tf)
    {
        $user = $request->user();
        $pendingSecret = $request->session()->get('2fa_setup_secret');

        return view('admin.profile.two-factor', [
            'user' => $user,
            'enabled' => $user->hasTwoFactorEnabled(),
            'pendingSecret' => $pendingSecret,
            'qr' => $pendingSecret ? $tf->qrSvg($user, $pendingSecret) : null,
            'codes' => $request->session()->get('2fa_codes'),
            'required' => $user->requiresTwoFactor(),
        ]);
    }

    public function enableTwoFactor(Request $request, TwoFactor $tf)
    {
        $request->session()->put('2fa_setup_secret', $tf->generateSecret());

        return redirect()->route('admin.profile.2fa');
    }

    public function confirmTwoFactor(Request $request, TwoFactor $tf)
    {
        $request->validate(['code' => 'required|string|max:10']);
        $secret = $request->session()->get('2fa_setup_secret');
        $user = $request->user();
        if (! $secret || ! $tf->verify($secret, $request->code, $user->id)) {
            return back()->withErrors(['code' => __('Kod nije ispravan. Proverite da li je vreme na telefonu tačno.')]);
        }
        $codes = $tf->recoveryCodes();
        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_recovery_codes' => $codes, 'two_factor_confirmed_at' => now()])->save();
        $request->session()->forget('2fa_setup_secret');
        $request->session()->put('2fa_passed', true);
        SecurityLogger::log('2fa_enabled', 'info', $user->id, $user->email);

        return redirect()->route('admin.profile.2fa')->with('2fa_codes', $codes)->with('success', __('Dvofaktorska autentifikacija je uključena. Sačuvajte rezervne kodove.'));
    }

    public function disableTwoFactor(Request $request)
    {
        $request->validate(['password' => 'required|current_password']);
        $user = $request->user();
        if ($user->requiresTwoFactor()) {
            return back()->withErrors(['password' => __('Vaša uloga zahteva 2FA – ne može se isključiti.')]);
        }
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
        SecurityLogger::log('2fa_disabled', 'warning', $user->id, $user->email);

        return back()->with('success', __('2FA je isključen.'));
    }

    public function regenerateCodes(Request $request, TwoFactor $tf)
    {
        $request->validate(['password' => 'required|current_password']);
        $codes = $tf->recoveryCodes();
        $request->user()->forceFill(['two_factor_recovery_codes' => $codes])->save();

        return back()->with('2fa_codes', $codes)->with('success', __('Generisani su novi rezervni kodovi. Stari više ne važe.'));
    }
}
