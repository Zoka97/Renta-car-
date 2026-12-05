<div>
    @if ($wide)
        {{-- 2.7.11: compact band – title left, email in the middle, „Prijavi se“ on the right opposite the title with the spam check under it, consent under everything --}}
        <form wire:submit="submit" class="nl-wide grid gap-x-6 gap-y-3 md:grid-cols-2 lg:grid-cols-12 lg:items-center" novalidate>
            <div class="md:col-span-2 lg:col-span-4">
                <p class="section-kicker mb-1.5">Newsletter</p>
                <h2 id="nl-band-title" class="font-display text-[clamp(1.6rem,2.3vw,2.1rem)] leading-none text-cream">{{ $title ?: __('Budite u toku') }}</h2>
                <p class="mt-1 text-sm text-muted">{{ $subtitle ?: __('Prijavite se na ExYu Radio newsletter') }}</p>
            </div>
            @if ($sent)
                <p class="nl-sent md:col-span-2 lg:col-span-8" role="status">✓ {{ __('Proverite email i potvrdite prijavu.') }}</p>
            @else
                <div class="lg:col-span-5">
                    <label for="{{ $uid }}-email" class="sr-only">Email</label>
                    <input id="{{ $uid }}-email" type="email" wire:model="email" placeholder="email@adresa.com" class="form-input !py-3" required autocomplete="email">
                    @error('email')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <div class="nl-side flex flex-col gap-2 lg:col-span-3">
                    <button type="submit" class="btn btn-accent w-full py-3" wire:loading.attr="disabled">{{ __('Prijavi se') }} <span aria-hidden="true">→</span></button>
                    <x-captcha :question="$captchaQuestion" :inline="true" :id="$uid" />
                    @error('captcha_answer')<p class="form-error -mt-1">{{ $message }}</p>@enderror
                </div>
                <div class="border-t border-white/10 pt-3 md:col-span-2 lg:col-span-12">
                    <label class="flex items-start gap-3 text-xs text-muted">
                        <input type="checkbox" wire:model="accept" class="mt-0.5 h-4 w-4 accent-[var(--c-accent)]">
                        <span>{{ __('Želim da primam novosti ExYu Radija. Odjava je moguća u svakom trenutku.') }} <x-consent-links /></span>
                    </label>
                    @error('accept')<p class="form-error mt-1">{{ __('Potrebna je saglasnost.') }}</p>@enderror
                </div>
            @endif
        </form>
    @elseif ($sent)
        <p class="text-cream" role="status">{{ __('Proverite email i potvrdite prijavu.') }}</p>
    @else
        <form wire:submit="submit" class="grid gap-3" novalidate>
            <div class="flex flex-col gap-3 sm:flex-row">
                <label for="{{ $uid }}-email" class="sr-only">Email</label>
                <input id="{{ $uid }}-email" type="email" wire:model="email" placeholder="email@adresa.com" class="form-input flex-1" required autocomplete="email">
                <button type="submit" class="btn btn-accent">{{ __('Prijavi se') }}</button>
            </div>
            @error('email')<p class="form-error">{{ $message }}</p>@enderror
            <x-captcha :question="$captchaQuestion" />
            <label class="flex items-start gap-3 text-xs text-muted">
                <input type="checkbox" wire:model="accept" class="mt-0.5 h-4 w-4 accent-[var(--c-accent)]">
                <span>{{ __('Želim da primam novosti ExYu Radija. Odjava je moguća u svakom trenutku.') }} <x-consent-links /></span>
            </label>
            @error('accept')<p class="form-error -mt-2">{{ __('Potrebna je saglasnost.') }}</p>@enderror
        </form>
    @endif
</div>
