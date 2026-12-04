<x-layouts.site>
    <section class="container-x max-w-md py-14">
        <h1 class="section-title !text-[clamp(2.2rem,5vw,3.4rem)]">{{ __('Nova lozinka') }}</h1>
        <form method="POST" action="{{ lroute('account.reset.post') }}" class="card mt-8 space-y-4 p-6">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div><label class="form-label" for="email">{{ __('Email') }}</label><input id="email" type="email" name="email" value="{{ old('email', $email) }}" class="form-input" required>@error('email')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div><label class="form-label" for="password">{{ __('Nova lozinka') }}</label><input id="password" type="password" name="password" class="form-input" required autocomplete="new-password">@error('password')<p class="form-error">{{ $message }}</p>@enderror</div>
            <div><label class="form-label" for="password_confirmation">{{ __('Ponovite lozinku') }}</label><input id="password_confirmation" type="password" name="password_confirmation" class="form-input" required autocomplete="new-password"></div>
            <button class="btn btn-primary w-full py-3">{{ __('Sačuvaj lozinku') }}</button>
        </form>
    </section>
</x-layouts.site>
