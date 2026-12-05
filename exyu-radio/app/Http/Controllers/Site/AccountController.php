<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Mail\NewsletterConfirm;
use App\Models\Comment;
use App\Models\Listener;
use App\Models\Subscriber;
use App\Models\Track;
use App\Services\Captcha;
use App\Services\SeoManager;
use App\Support\SecurityLogger;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

/** Listener accounts on the public site: registration with email confirmation, login, password reset, profile, data export, deletion. */
class AccountController extends Controller
{
    private function guard()
    {
        return Auth::guard('listener');
    }

    private function checkCaptcha(Request $request, string $form): void
    {
        if (! app(Captcha::class)->verify($request, $form)) {
            throw ValidationException::withMessages(['captcha_answer' => __('Provera nije uspela. Pokušajte ponovo.')]);
        }
    }

    public function showLogin(SeoManager $seo)
    {
        if ($this->guard()->check()) {
            return redirect(lroute('account'));
        }
        $seo->title(__('Prijava'))->noindex();

        return view('site.account.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:191', 'password' => 'required|string|max:200']);
        $key = 'listener-login:'.Str::lower($data['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => __('Previše pokušaja. Pokušajte ponovo za :s sekundi.', ['s' => RateLimiter::availableIn($key)])]);
        }
        if (! $this->guard()->attempt(['email' => Str::lower($data['email']), 'password' => $data['password']], $request->boolean('remember'))) {
            RateLimiter::hit($key, 300);
            SecurityLogger::log('listener_login_failed', 'notice', meta: ['email_hash' => hash('sha256', Str::lower($data['email']))]);
            throw ValidationException::withMessages(['email' => __('Pogrešan email ili lozinka.')]);
        }
        RateLimiter::clear($key);
        $l = $this->guard()->user();
        if ($l->is_banned) {
            $this->guard()->logout();
            throw ValidationException::withMessages(['email' => __('Nalog je blokiran.')]);
        }
        $request->session()->regenerate();
        $l->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(lroute('account'));
    }

    public function logout(Request $request)
    {
        $this->guard()->logout();
        $request->session()->regenerateToken();

        return redirect(lroute('home'));
    }

    public function showRegister(SeoManager $seo)
    {
        if ($this->guard()->check()) {
            return redirect(lroute('account'));
        }
        $seo->title(__('Registracija'))->noindex();
        if (! setting('community.registration_open', true)) {
            return view('site.notice', ['title' => __('Registracija'), 'text' => __('Registracija novih naloga je trenutno zatvorena.')]);
        }

        return view('site.account.register', ['captcha' => app(Captcha::class)->provider() === 'math' ? app(Captcha::class)->challenge('register')['question'] : null]);
    }

    public function register(Request $request)
    {
        abort_unless(setting('community.registration_open', true), 403);
        $data = $request->validate([
            'name' => 'required|string|min:2|max:80',
            'email' => 'required|email:rfc|max:191|unique:listeners,email',
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
            'accept' => 'accepted',
            'newsletter' => 'nullable|boolean',
        ]);
        $key = 'listener-register:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => __('Previše pokušaja. Sačekajte malo pa pokušajte ponovo.')]);
        }
        $this->checkCaptcha($request, 'register');
        RateLimiter::hit($key, 3600);

        $l = Listener::create(['name' => strip_tags($data['name']), 'email' => Str::lower($data['email']), 'password' => $data['password'], 'locale' => app()->getLocale()]);
        $l->forceFill(['terms_accepted_at' => now()])->save(); // 2.7.7: when the rules and privacy policy were accepted
        try {
            $l->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            report($e);
        }
        if ($request->boolean('newsletter')) {
            $sub = Subscriber::firstOrNew(['email' => $l->email]);
            if (! $sub->exists || $sub->status !== 'confirmed') {
                $sub->fill(['name' => $l->name, 'locale' => $l->locale, 'status' => 'pending', 'token' => Str::random(48), 'ip_hash' => ip_hash(null, 'newsletter')])->save();
                try {
                    Mail::to($sub->email)->send(new NewsletterConfirm($sub));
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }
        $this->guard()->login($l);
        $request->session()->regenerate();

        return redirect(lroute('account'))->with('success', __('Nalog je napravljen. Poslali smo vam email sa linkom za potvrdu adrese.'));
    }

    public function verify(Request $request, string $id, string $hash)
    {
        $l = Listener::findOrFail($id);
        abort_unless(hash_equals(sha1($l->getEmailForVerification()), $hash), 403);
        if (! $l->hasVerifiedEmail()) {
            $l->markEmailAsVerified();
        }

        return redirect(lroute('account'))->with('success', __('Email adresa je potvrđena. Dobro došli!'));
    }

    public function resend(Request $request)
    {
        $l = $this->guard()->user();
        $key = 'listener-verify:'.$l->id;
        if (! $l->hasVerifiedEmail() && ! RateLimiter::tooManyAttempts($key, 3)) {
            RateLimiter::hit($key, 3600);
            try {
                $l->sendEmailVerificationNotification();
            } catch (\Throwable $e) {
                report($e);

                return back()->with('error', __('Slanje emaila trenutno nije moguće. Pokušajte kasnije.'));
            }
        }

        return back()->with('success', __('Ako adresa još nije potvrđena, poslali smo novi link.'));
    }

    public function showForgot(SeoManager $seo)
    {
        $seo->title(__('Zaboravljena lozinka'))->noindex();

        return view('site.account.forgot');
    }

    public function forgot(Request $request)
    {
        $request->validate(['email' => 'required|email|max:191']);
        $key = 'listener-forgot:'.$request->ip();
        if (! RateLimiter::tooManyAttempts($key, 5)) {
            RateLimiter::hit($key, 3600);
            try {
                Password::broker('listeners')->sendResetLink(['email' => Str::lower($request->input('email'))]);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        // Same answer whether the address exists or not (no account enumeration).
        return back()->with('success', __('Ako nalog sa tom adresom postoji, poslali smo link za novu lozinku.'));
    }

    public function showReset(SeoManager $seo, Request $request, string $token)
    {
        $seo->title(__('Nova lozinka'))->noindex();

        return view('site.account.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $request->validate(['token' => 'required', 'email' => 'required|email', 'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()]]);
        $status = Password::broker('listeners')->reset($request->only('email', 'password', 'password_confirmation', 'token'), function (Listener $l, string $password) {
            $l->forceFill(['password' => $password, 'has_password' => true, 'remember_token' => Str::random(60)])->save();
            if (! $l->hasVerifiedEmail()) {
                $l->markEmailAsVerified(); // the reset link proves ownership of the address
            }
            event(new PasswordReset($l));
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __('Link je istekao ili nije ispravan. Zatražite novi.')]);
        }

        return redirect(lroute('account.login'))->with('success', __('Lozinka je promenjena. Prijavite se.'));
    }

    // ── Logged-in area ──────────────────────────────────────────────────────
    public function show(Request $request, SeoManager $seo)
    {
        $l = $this->guard()->user();
        $seo->title(__('Moj nalog'))->noindex();
        $tab = in_array($request->query('tab'), ['favorites', 'activity', 'security'], true) ? $request->query('tab') : 'profile';

        return view('site.account.show', [
            'l' => $l, 'tab' => $tab,
            'favorites' => $tab === 'favorites' ? $l->favorites()->with('artist', 'album')->paginate(30)->withQueryString() : null,
            'messages' => $tab === 'activity' ? $l->messages()->latest()->limit(30)->get() : collect(),
            'requests' => $tab === 'activity' ? $l->musicRequests()->latest()->limit(30)->get() : collect(),
            'comments' => $tab === 'activity' ? $l->comments()->with('commentable')->latest()->limit(30)->get() : collect(),
            'counts' => ['favorites' => $l->favorites()->count(), 'comments' => $l->comments()->where('status', 'approved')->count()],
        ]);
    }

    public function update(Request $request)
    {
        $l = $this->guard()->user();
        $data = $request->validate([
            'name' => 'required|string|min:2|max:80', 'city' => 'nullable|string|max:80', 'bio' => 'nullable|string|max:500',
            'locale' => 'required|in:'.implode(',', array_keys(config('exyu.locales'))), 'is_public' => 'nullable|boolean',
        ]);
        $l->fill(array_map(fn ($v) => is_string($v) ? trim(strip_tags($v)) : $v, $data) + ['is_public' => $request->boolean('is_public')])->save();

        return back()->with('success', __('Profil je sačuvan.'));
    }

    public function password(Request $request)
    {
        $l = $this->guard()->user();
        // 2.7.6: an account created with Google has no own password yet – the first one is set without the current one
        $request->validate(['current_password' => $l->has_password ? 'required|string' : 'nullable', 'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()]]);
        if ($l->has_password && ! Hash::check($request->input('current_password'), $l->password)) {
            throw ValidationException::withMessages(['current_password' => __('Trenutna lozinka nije tačna.')]);
        }
        $l->forceFill(['password' => $request->input('password'), 'has_password' => true, 'remember_token' => Str::random(60)])->save();
        $this->guard()->logoutOtherDevices($request->input('password'));

        return back()->with('success', __('Lozinka je promenjena.'));
    }

    public function export()
    {
        $l = $this->guard()->user();
        $data = [
            'exported_at' => now()->toIso8601String(),
            'account' => $l->only(['name', 'email', 'city', 'bio', 'locale', 'is_public', 'created_at', 'email_verified_at', 'terms_accepted_at']),
            'favorites' => $l->favorites()->with('artist')->get()->map(fn (Track $t) => ['artist' => $t->artist?->name, 'title' => $t->title, 'added_at' => $t->pivot->created_at])->all(),
            'comments' => $l->comments()->get()->map(fn (Comment $c) => ['body' => $c->body, 'status' => $c->status, 'created_at' => $c->created_at])->all(),
            'messages' => $l->messages()->get(['type', 'name', 'dedicated_to', 'message', 'status', 'created_at'])->all(),
            'music_requests' => $l->musicRequests()->get(['artist_name', 'track_title', 'dedicated_to', 'message', 'status', 'created_at'])->all(),
        ];

        return response()->streamDownload(fn () => print(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)), 'exyu-radio-moji-podaci.json', ['Content-Type' => 'application/json']);
    }

    public function destroy(Request $request)
    {
        $l = $this->guard()->user();
        $request->validate(['current_password' => $l->has_password ? 'required|string' : 'nullable', 'confirm' => 'accepted']);
        if ($l->has_password && ! Hash::check($request->input('current_password'), $l->password)) {
            throw ValidationException::withMessages(['current_password' => __('Trenutna lozinka nije tačna.')]);
        }
        $this->guard()->logout();
        $l->delete(); // favourites and comments are deleted with the account; messages and requests stay without the link to the account
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect(lroute('home'))->with('success', __('Nalog je obrisan.'));
    }

    /** 2.7.6: disconnects the Google account (only when the account has its own password, so the listener can still sign in). */
    public function unlinkGoogle()
    {
        $l = $this->guard()->user();
        if (! $l->has_password) {
            return back()->with('error', __('Prvo postavite lozinku – inače ne biste mogli da se prijavite bez Google-a.'));
        }
        $l->forceFill(['google_id' => null])->save();

        return back()->with('success', __('Google nalog je odvojen od vašeg naloga.'));
    }

    public function toggleFavorite(Request $request, Track $track)
    {
        $l = $this->guard()->user();
        $on = ! $l->hasFavorite($track->id);
        $l->forgetFavorites();
        $on ? $l->favorites()->attach($track->id, ['created_at' => now()]) : $l->favorites()->detach($track->id);
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'favorite' => $on, 'count' => $track->favoritedBy()->count()]);
        }

        return back()->with('success', $on ? __('Dodato u omiljene.') : __('Uklonjeno iz omiljenih.'));
    }

    public function profile(SeoManager $seo, int $id)
    {
        $l = Listener::where('is_public', true)->where('is_banned', false)->whereNotNull('email_verified_at')->findOrFail($id);
        $seo->title($l->name)->noindex();

        return view('site.account.profile', ['l' => $l, 'favorites' => $l->favorites()->with('artist', 'album')->limit(50)->get(),
            'comments' => $l->comments()->approved()->count()]);
    }
}
