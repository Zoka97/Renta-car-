{{-- Captcha for classic (non-Livewire) forms: honeypot, fill time and the configured challenge. --}}
@props(['form', 'question' => null])
@php $provider = app(\App\Services\Captcha::class)->provider(); @endphp
<div class="hidden" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
<input type="hidden" name="_ts" value="{{ time() }}">
@if ($provider === 'math' && $question)
    <div>
        <label class="form-label" for="captcha_answer">{{ __('Zaštita od spama') }}: <span class="font-mono normal-case text-accent">{{ $question }}</span></label>
        <input id="captcha_answer" type="text" inputmode="numeric" name="captcha_answer" class="form-input max-w-40" required autocomplete="off">
    </div>
@elseif ($provider === 'turnstile')
    <div class="cf-turnstile" data-sitekey="{{ setting('security.captcha_site_key') }}" data-theme="dark"></div>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
@elseif ($provider === 'hcaptcha')
    <div class="h-captcha" data-sitekey="{{ setting('security.captcha_site_key') }}" data-theme="dark"></div>
    <script src="https://js.hcaptcha.com/1/api.js" async defer></script>
@endif
@error('captcha_answer')<p class="form-error">{{ $message }}</p>@enderror
