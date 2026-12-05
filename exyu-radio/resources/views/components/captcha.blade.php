{{-- Used inside Livewire forms: binds captcha fields to the component. --}}
@props(['question' => null, 'inline' => false])
@php $provider = app(\App\Services\Captcha::class)->provider(); @endphp
<div class="hidden" aria-hidden="true"><label>Website <input type="text" wire:model="website" tabindex="-1" autocomplete="off"></label></div>
@if ($provider === 'math' && $inline)
    <div class="flex shrink-0 items-center gap-2" data-captcha-inline>
        <label class="form-label !mb-0 whitespace-nowrap" for="captcha-{{ $attributes->get('id', 'x') }}">{{ __('Zaštita od spama') }}: <span class="font-mono text-accent normal-case">{{ $question }}</span></label>
        <input id="captcha-{{ $attributes->get('id', 'x') }}" type="text" inputmode="numeric" wire:model="captcha_answer" class="form-input !w-20 !px-3" required autocomplete="off" aria-label="{{ __('Odgovor') }}">
    </div>
@elseif ($provider === 'math')
    <div>
        <label class="form-label">{{ __('Zaštita od spama') }}: <span class="font-mono text-accent normal-case">{{ $question }}</span></label>
        <input type="text" inputmode="numeric" wire:model="captcha_answer" class="form-input max-w-40" required autocomplete="off" aria-label="{{ __('Odgovor') }}">
        @error('captcha_answer')<p class="form-error">{{ $message }}</p>@enderror
    </div>
@elseif ($provider === 'turnstile')
    <div wire:ignore x-data x-init="const render = () => window.turnstile ? turnstile.render($refs.w, { sitekey: '{{ setting('security.captcha_site_key') }}', theme: 'dark', callback: (t) => $wire.set('captcha_token', t, false) }) : setTimeout(render, 300); render()"><div x-ref="w"></div></div>
    @error('captcha_answer')<p class="form-error">{{ $message }}</p>@enderror
@elseif ($provider === 'hcaptcha')
    <div wire:ignore x-data x-init="const render = () => window.hcaptcha ? hcaptcha.render($refs.w, { sitekey: '{{ setting('security.captcha_site_key') }}', theme: 'dark', callback: (t) => $wire.set('captcha_token', t, false) }) : setTimeout(render, 300); render()"><div x-ref="w"></div></div>
    @error('captcha_answer')<p class="form-error">{{ $message }}</p>@enderror
@endif
