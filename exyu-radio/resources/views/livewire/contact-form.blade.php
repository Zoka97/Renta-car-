<div>
    @if ($sent)
        <div class="card p-6" role="status"><p class="text-cream">{{ __('Hvala! Vaša poruka je poslata. Odgovorićemo u najkraćem roku.') }}</p></div>
    @else
        <form wire:submit="submit" class="grid gap-4" novalidate>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="form-label" for="cf-name">{{ __('Ime') }} *</label>
                    <input id="cf-name" type="text" wire:model="name" class="form-input" required autocomplete="name">
                    @error('name')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="cf-email">Email *</label>
                    <input id="cf-email" type="email" wire:model="email" class="form-input" required autocomplete="email">
                    @error('email')<p class="form-error">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label class="form-label" for="cf-subject">{{ __('Naslov') }}</label>
                <input id="cf-subject" type="text" wire:model="subject" class="form-input">
            </div>
            <div>
                <label class="form-label" for="cf-msg">{{ __('Poruka') }} *</label>
                <textarea id="cf-msg" wire:model="message" rows="6" class="form-input" required></textarea>
                @error('message')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <x-captcha :question="$captchaQuestion" />
            <label class="flex items-start gap-3 text-xs text-muted">
                <input type="checkbox" wire:model="accept" class="mt-0.5 h-4 w-4 accent-[var(--c-accent)]">
                <span>{{ __('Saglasan/na sam sa obradom podataka radi odgovora na poruku.') }} <x-consent-links /></span>
            </label>
            @error('accept')<p class="form-error -mt-2">{{ __('Potrebna je saglasnost.') }}</p>@enderror
            <div><button type="submit" class="btn btn-accent" wire:loading.attr="disabled">{{ __('Pošalji') }}</button></div>
        </form>
    @endif
</div>
