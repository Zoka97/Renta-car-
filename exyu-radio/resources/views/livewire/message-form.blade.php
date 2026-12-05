<div>
    @if ($sent)
        <div class="card flex flex-col items-start gap-4 p-6" role="status">
            <span class="led led-teal"></span>
            <p class="text-cream">{{ $resultMessage }}</p>
            <button type="button" wire:click="again" class="btn btn-ghost px-4 py-2">{{ __('Pošalji novu poruku') }}</button>
        </div>
    @else
        <form wire:submit="submit" class="grid gap-4" novalidate>
            <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="{{ __('Vrsta poruke') }}">
                @foreach (\App\Models\ListenerMessage::TYPES as $key => $label)
                    <label class="cursor-pointer">
                        <input type="radio" wire:model.live="type" value="{{ $key }}" class="peer sr-only">
                        <span class="chip peer-checked:border-accent peer-checked:bg-accent peer-checked:text-black peer-focus-visible:ring-2 peer-focus-visible:ring-teal">{{ __($label) }}</span>
                    </label>
                @endforeach
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="sm:col-span-1">
                    <label class="form-label" for="mf-name">{{ __('Ime ili nadimak') }} *</label>
                    <input id="mf-name" type="text" wire:model="name" maxlength="80" class="form-input" required autocomplete="nickname">
                    @error('name')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="mf-city">{{ __('Grad') }}</label>
                    <input id="mf-city" type="text" wire:model="city" maxlength="80" class="form-input" autocomplete="address-level2">
                </div>
                <div>
                    <label class="form-label" for="mf-country">{{ __('Država') }}</label>
                    <input id="mf-country" type="text" wire:model="country" maxlength="80" class="form-input" autocomplete="country-name">
                </div>
            </div>
            @if ($type === 'dedication')
                <div>
                    <label class="form-label" for="mf-to">{{ __('Posveta za') }} *</label>
                    <input id="mf-to" type="text" wire:model="dedicated_to" maxlength="120" class="form-input">
                    @error('dedicated_to')<p class="form-error">{{ $message }}</p>@enderror
                </div>
            @endif
            <div>
                <label class="form-label" for="mf-msg">{{ __('Poruka') }} *</label>
                <textarea id="mf-msg" wire:model="message" rows="4" maxlength="{{ setting('moderation.max_length', 500) }}" class="form-input" required></textarea>
                @error('message')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <x-captcha :question="$captchaQuestion" />
            <label class="flex items-start gap-3 text-xs text-muted">
                <input type="checkbox" wire:model="accept" class="mt-0.5 h-4 w-4 accent-[var(--c-accent)]">
                <span>{{ __('Saglasan/na sam da se poruka sa imenom i gradom javno objavi nakon odobrenja.') }} <x-consent-links :docs="['privacy', 'rules']" /></span>
            </label>
            @error('accept')<p class="form-error -mt-2">{{ __('Potrebna je saglasnost.') }}</p>@enderror
            <div><button type="submit" class="btn btn-accent" wire:loading.attr="disabled"><span wire:loading.remove wire:target="submit">{{ __('Pošalji poruku') }}</span><span wire:loading wire:target="submit">{{ __('Slanje…') }}</span></button></div>
        </form>
    @endif
</div>
