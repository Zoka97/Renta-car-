@php $mailOk = \App\Services\Community\NewsletterSender::mailConfigured(); @endphp
<div class="sm:col-span-2 rounded-lg border border-line p-4 text-sm">
    @unless ($mailOk)<p class="text-gold">{{ __('Email nije podešen (mailer „:value“). Kampanju možete pripremiti, ali slanje će biti moguće tek kada podesite SMTP u Podešavanjima › Email (SMTP).', ['value' => config('mail.default')]) }}</p>@endunless
    <p class="{{ $mailOk ? '' : 'mt-1' }} text-xs text-muted">{{ __('Kampanja ide samo potvrđenim pretplatnicima (dvostruka potvrda). Svaki email ima link za odjavu. Posle čuvanja otvorite kampanju da pošaljete test ili pokrenete slanje.') }}</p>
</div>
