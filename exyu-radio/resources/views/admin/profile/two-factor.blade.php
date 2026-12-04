<x-admin.layout :title="__('Dvofaktorska autentifikacija (2FA)')">
    <div class="max-w-2xl space-y-6">
        @if ($codes)
            <div class="a-card border-accent p-5">
                <h2 class="font-display text-xl text-cream">{{ __('Rezervni kodovi') }}</h2>
                <p class="mt-1 text-sm text-muted">{{ __('Sačuvajte ih na bezbednom mestu (npr. menadžer lozinki). Svaki kod se može iskoristiti samo jednom ako izgubite telefon. Ovi kodovi se više neće prikazati.') }}</p>
                <div class="mt-4 grid grid-cols-2 gap-2 font-mono text-sm">@foreach ($codes as $c)<code class="rounded bg-black/40 px-3 py-2">{{ $c }}</code>@endforeach</div>
            </div>
        @endif

        @if ($enabled)
            <div class="a-card p-5">
                <p class="flex items-center gap-2"><span class="badge badge-green">{{ __('UKLJUČENO') }}</span> {{ __('2FA je aktivan od :user. Preostalo rezervnih kodova: :user2.', ['user' => $user->two_factor_confirmed_at->format('d.m.Y H:i'), 'user2' => count($user->two_factor_recovery_codes ?? [])]) }}</p>
                <form method="POST" action="{{ route('admin.profile.2fa.recovery') }}" class="mt-5 flex flex-wrap items-end gap-3">
                    @csrf
                    <div><label class="a-label">{{ __('Lozinka') }}</label><input type="password" name="password" required class="a-input"></div>
                    <button class="a-btn a-btn-ghost">{{ __('Generiši nove rezervne kodove') }}</button>
                </form>
                @unless ($required)
                    <form method="POST" action="{{ route('admin.profile.2fa.disable') }}" class="mt-5 flex flex-wrap items-end gap-3 border-t border-line pt-5" onsubmit="return window.confirm(@js(__('Isključiti 2FA? Nalog će biti manje zaštićen.')))">
                        @csrf
                        <div><label class="a-label">{{ __('Lozinka') }}</label><input type="password" name="password" required class="a-input"></div>
                        <button class="a-btn a-btn-danger">{{ __('Isključi 2FA') }}</button>
                    </form>
                @else
                    <p class="mt-4 text-xs text-muted">{{ __('Vaša uloga zahteva 2FA, pa se ne može isključiti.') }}</p>
                @endunless
            </div>
        @elseif ($pendingSecret)
            <div class="a-card p-5">
                <h2 class="font-display text-xl text-cream">{{ __('Korak 2: skenirajte QR kod') }}</h2>
                <p class="mt-1 text-sm text-muted">{{ __('Otvorite aplikaciju (Google Authenticator, Microsoft Authenticator, Authy, 1Password…) i skenirajte kod, ili ručno unesite ključ.') }}</p>
                <div class="mt-4 flex flex-wrap items-center gap-6">
                    <div class="rounded-lg bg-[#fff] p-3">{!! $qr !!}</div>
                    <div><p class="a-label">{{ __('Ključ za ručni unos') }}</p><code class="break-all font-mono text-sm">{{ chunk_split($pendingSecret, 4, ' ') }}</code></div>
                </div>
                <form method="POST" action="{{ route('admin.profile.2fa.confirm') }}" class="mt-5 flex flex-wrap items-end gap-3">
                    @csrf
                    <div><label class="a-label">{{ __('Kod iz aplikacije') }}</label><input name="code" inputmode="numeric" autocomplete="one-time-code" required class="a-input font-mono tracking-widest" placeholder="000000"></div>
                    <button class="a-btn a-btn-primary">{{ __('Potvrdi i uključi') }}</button>
                </form>
            </div>
        @else
            <div class="a-card p-5">
                <p class="flex items-center gap-2"><span class="badge badge-red">{{ __('ISKLJUČENO') }}</span> @if ($required)<span class="text-sm text-amber-200">{{ __('Obavezno za vašu ulogu – pristup administraciji je ograničen dok ne uključite 2FA.') }}</span>@endif</p>
                <p class="mt-3 text-sm text-muted">{{ __('Dvofaktorska autentifikacija traži i kod sa telefona pri svakoj prijavi, pa ukradena lozinka nije dovoljna za pristup.') }}</p>
                <form method="POST" action="{{ route('admin.profile.2fa.enable') }}" class="mt-4">@csrf<button class="a-btn a-btn-primary">{{ __('Započni podešavanje') }}</button></form>
            </div>
        @endif
    </div>
</x-admin.layout>
