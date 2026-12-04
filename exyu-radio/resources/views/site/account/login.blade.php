<x-layouts.site>
    <section class="container-x max-w-md py-14">
        <h1 class="section-title !text-[clamp(2.2rem,5vw,3.4rem)]">{{ __('Prijava') }}</h1>
        <p class="mt-2 text-silver">{{ __('Nalog slušaoca: omiljene pesme, komentari i pregled vaših poruka i želja.') }}</p>
        <form method="POST" action="{{ lroute('account.login.post') }}" class="card mt-8 space-y-4 p-6">
            <x-google-button />
            @csrf
            <div><label class="form-label" for="email">{{ __('Email') }}</label><input id="email" type="email" name="email" value="{{ old('email') }}" class="form-input" required autocomplete="email" autofocus>@error('email')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div><label class="form-label" for="password">{{ __('Lozinka') }}</label><input id="password" type="password" name="password" class="form-input" required autocomplete="current-password"></div>
            <label class="flex items-center gap-2 text-sm text-silver"><input type="checkbox" name="remember" value="1" class="accent-[var(--c-accent)]"> {{ __('Zapamti me na ovom uređaju') }}</label>
            <button class="btn btn-primary w-full py-3">{{ __('Prijavi se') }}</button>
            <p class="flex justify-between text-sm"><a href="{{ lroute('account.forgot') }}" class="text-muted hover:text-accent">{{ __('Zaboravljena lozinka?') }}</a>
                @if (setting('community.registration_open', true))<a href="{{ lroute('account.register') }}" class="text-accent">{{ __('Napravi nalog') }}</a>@endif</p>
        </form>
    </section>
</x-layouts.site>
