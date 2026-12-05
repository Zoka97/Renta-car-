<div>
    @if ($sent)
        <div class="card flex flex-col items-start gap-4 p-6" role="status">
            <span class="led led-teal"></span>
            <p class="text-cream">{{ $resultMessage }}</p>
            @if ($statusUrl)<a href="{{ $statusUrl }}" class="text-sm text-accent underline">{{ __('Pratite status vaše želje') }} →</a>@endif
            <button type="button" wire:click="again" class="btn btn-ghost px-4 py-2">{{ __('Nova muzička želja') }}</button>
        </div>
    @else
        <form wire:submit="submit" class="grid gap-4" novalidate>
            <div class="relative">
                <label class="form-label" for="rf-search">{{ __('Pronađi pesmu u arhivi') }}</label>
                <input id="rf-search" type="search" wire:model.live.debounce.300ms="search" class="form-input" placeholder="{{ __('Izvođač ili naziv pesme…') }}" autocomplete="off">
                @if ($this->suggestions->isNotEmpty())
                    <ul class="card absolute inset-x-0 top-full z-20 mt-1 max-h-64 overflow-auto p-1" role="listbox">
                        @foreach ($this->suggestions as $t)
                            <li><button type="button" wire:click="pick({{ $t->id }})" class="w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-white/5"><span class="text-cream">{{ $t->title }}</span> <span class="text-muted">— {{ $t->artist?->name }}</span></button></li>
                        @endforeach
                    </ul>
                @endif
            </div>
            @if ($progressive && ! $expanded)
                <p class="-mt-1 text-xs text-muted" data-request-more>{{ __('Ukucajte izvođača ili pesmu i izaberite je sa liste.') }}
                    <button type="button" wire:click="$set('expanded', true)" class="text-accent underline">{{ __('Pesma nije u arhivi? Upišite je ručno') }}</button></p>
            @else
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="form-label" for="rf-artist">{{ __('Izvođač') }} *</label>
                    <input id="rf-artist" type="text" wire:model.live.blur="artist_name" maxlength="150" class="form-input" required>
                    @error('artist_name')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="rf-title">{{ __('Pesma') }} *</label>
                    <input id="rf-title" type="text" wire:model.live.blur="track_title" maxlength="150" class="form-input" required>
                    @error('track_title')<p class="form-error">{{ $message }}</p>@enderror
                </div>
            </div>
            @if ($track_id)<p class="-mt-2 text-xs text-teal">✓ {{ __('Pesma je pronađena u muzičkoj arhivi.') }}</p>@endif
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label class="form-label" for="rf-name">{{ __('Vaše ime') }} *</label>
                    <input id="rf-name" type="text" wire:model="name" maxlength="80" class="form-input" required autocomplete="nickname">
                    @error('name')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="rf-city">{{ __('Grad') }}</label>
                    <input id="rf-city" type="text" wire:model="city" maxlength="80" class="form-input">
                </div>
                <div>
                    <label class="form-label" for="rf-country">{{ __('Država') }}</label>
                    <input id="rf-country" type="text" wire:model="country" maxlength="80" class="form-input">
                </div>
            </div>
            @unless ($compact)
                <div>
                    <label class="form-label" for="rf-to">{{ __('Pesma za (posveta)') }}</label>
                    <input id="rf-to" type="text" wire:model="dedicated_to" maxlength="120" class="form-input" placeholder="{{ __('npr. za moju mamu Jasnu') }}">
                </div>
                <div>
                    <label class="form-label" for="rf-msg">{{ __('Poruka uz pesmu') }}</label>
                    <textarea id="rf-msg" wire:model="message" rows="3" maxlength="{{ setting('moderation.max_length', 500) }}" class="form-input"></textarea>
                    @error('message')<p class="form-error">{{ $message }}</p>@enderror
                </div>
            @endunless
            <x-captcha :question="$captchaQuestion" />
            <label class="flex items-start gap-3 text-xs text-muted">
                <input type="checkbox" wire:model="accept" class="mt-0.5 h-4 w-4 accent-[var(--c-accent)]">
                <span>{{ __('Saglasan/na sam da se želja sa imenom i posvetom javno objavi nakon odobrenja.') }} <x-consent-links :docs="['privacy', 'rules']" /></span>
            </label>
            @error('accept')<p class="form-error -mt-2">{{ __('Potrebna je saglasnost.') }}</p>@enderror
            @endif
            <div><button type="submit" class="btn btn-accent" wire:loading.attr="disabled"><span wire:loading.remove wire:target="submit">{{ __('Pošalji želju') }}</span><span wire:loading wire:target="submit">{{ __('Slanje…') }}</span></button></div>
        </form>
    @endif
</div>
