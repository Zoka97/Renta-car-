<x-layouts.site>
    <section class="container-x max-w-md py-14">
        <h1 class="section-title !text-[clamp(2.2rem,5vw,3.4rem)]">{{ __('Zaboravljena lozinka') }}</h1>
        <form method="POST" action="{{ lroute('account.forgot.post') }}" class="card mt-8 space-y-4 p-6">
            @csrf
            <div><label class="form-label" for="email">{{ __('Email naloga') }}</label><input id="email" type="email" name="email" value="{{ old('email') }}" class="form-input" required autocomplete="email">@error('email')<p class="form-error">{{ $message }}</p>@enderror</div>
            <button class="btn btn-primary w-full py-3">{{ __('Pošalji link za novu lozinku') }}</button>
        </form>
    </section>
</x-layouts.site>
