<div>
    @if ($sent)
        <p class="text-cream" role="status">{{ __('Proverite email i potvrdite prijavu.') }}</p>
    @else
        <form wire:submit="submit" class="grid gap-3" novalidate>
            @if ($wide)
                {{-- 2.7.8: email, spam check and button in one row on a computer; stacked on a phone --}}
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
                    <label for="{{ $uid }}-email" class="sr-only">Email</label>
                    <input id="{{ $uid }}-email" type="email" wire:model="email" placeholder="email@adresa.com" class="form-input lg:flex-1" required autocomplete="email">
                    <x-captcha :question="$captchaQuestion" :inline="true" :id="$uid" />
                    <button type="submit" class="btn btn-accent shrink-0 px-7">{{ __('Prijavi se') }}</button>
                </div>
                @error('email')<p class="form-error">{{ $message }}</p>@enderror
                @error('captcha_answer')<p class="form-error">{{ $message }}</p>@enderror
            @else
            <div class="flex flex-col gap-3 sm:flex-row">
                <label for="{{ $uid }}-email" class="sr-only">Email</label>
                <input id="{{ $uid }}-email" type="email" wire:model="email" placeholder="email@adresa.com" class="form-input flex-1" required autocomplete="email">
                <button type="submit" class="btn btn-accent">{{ __('Prijavi se') }}</button>
            </div>
            @error('email')<p class="form-error">{{ $message }}</p>@enderror
            <x-captcha :question="$captchaQuestion" />
            @endif
            <label class="flex items-start gap-3 text-xs text-muted">
                <input type="checkbox" wire:model="accept" class="mt-0.5 h-4 w-4 accent-[var(--c-accent)]">
                <span>{{ __('Želim da primam novosti ExYu Radija. Odjava je moguća u svakom trenutku.') }} <x-consent-links /></span>
            </label>
            @error('accept')<p class="form-error -mt-2">{{ __('Potrebna je saglasnost.') }}</p>@enderror
        </form>
    @endif
</div>
