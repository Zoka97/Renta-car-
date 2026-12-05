<x-layouts.site>
    <section class="container-x max-w-md py-14">
        <h1 class="section-title !text-[clamp(2.2rem,5vw,3.4rem)]">{{ __('Registracija') }}</h1>
        <p class="mt-2 text-silver">{{ __('Posle registracije stiže email sa linkom za potvrdu adrese.') }}</p>
        <form method="POST" action="{{ lroute('account.register.post') }}" class="card mt-8 space-y-4 p-6">
            <x-google-button :label="__('Registruj se preko Google naloga')" />
            @if (\App\Services\Community\GoogleLogin::enabled())<p class="-mt-2 text-center text-xs text-muted">{{ __('Registracijom preko Google-a prihvatate uslove korišćenja i politiku privatnosti. Email je već potvrđen – nije potrebna lozinka.') }} <x-consent-links :docs="['terms', 'privacy']" /></p>@endif
            @csrf
            <div><label class="form-label" for="name">{{ __('Ime ili nadimak') }}</label><input id="name" name="name" value="{{ old('name') }}" class="form-input" required maxlength="80" autocomplete="nickname">@error('name')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div><label class="form-label" for="email">{{ __('Email') }}</label><input id="email" type="email" name="email" value="{{ old('email') }}" class="form-input" required autocomplete="email">@error('email')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div><label class="form-label" for="password">{{ __('Lozinka') }}</label><input id="password" type="password" name="password" class="form-input" required autocomplete="new-password" minlength="8">
                <p class="mt-1 text-xs text-muted">{{ __('Najmanje 8 znakova, slova i brojevi.') }}</p>@error('password')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div><label class="form-label" for="password_confirmation">{{ __('Ponovite lozinku') }}</label><input id="password_confirmation" type="password" name="password_confirmation" class="form-input" required autocomplete="new-password"></div>
            <x-captcha-form form="register" :question="$captcha" />
            <label class="flex items-start gap-2 text-sm text-silver"><input type="checkbox" name="newsletter" value="1" @checked(old('newsletter')) class="mt-1 accent-[var(--c-accent)]"> {{ __('Želim i ExYu Radio newsletter (potvrda stiže posebnim emailom).') }}</label>
            <label class="flex items-start gap-2 text-sm text-silver"><input type="checkbox" name="accept" value="1" required class="mt-1 accent-[var(--c-accent)]"> <span>{{ __('Slažem se sa pravilima korišćenja i obradom podataka radi vođenja naloga.') }} <x-consent-links :docs="['terms', 'rules', 'privacy']" /></span></label>
            @error('accept')<p class="form-error">{{ $message }}</p>@enderror
            <button class="btn btn-primary w-full py-3">{{ __('Napravi nalog') }}</button>
            <p class="text-center text-sm"><a href="{{ lroute('account.login') }}" class="text-muted hover:text-accent">{{ __('Već imate nalog? Prijavite se') }}</a></p>
        </form>
    </section>
</x-layouts.site>
