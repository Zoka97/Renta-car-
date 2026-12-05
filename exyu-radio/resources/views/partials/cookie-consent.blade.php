<div x-data="consent" @exyu-consent-open.window="reopen()" x-cloak x-show="open" x-transition class="fixed inset-x-3 bottom-24 z-[60] sm:left-auto sm:right-6 sm:max-w-md" role="dialog" aria-live="polite" aria-label="{{ __('Kolačići') }}">
    <div class="card p-5">
        <p class="text-sm text-silver">{{ __('Koristimo neophodne kolačiće za rad sajta. Uz vaš pristanak koristimo i analitičke i reklamne kolačiće.') }}
            @if ($u = \App\Services\Legal\LegalPages::url('cookies'))<a href="{{ $u }}" class="text-accent underline underline-offset-2">{{ __('Više o kolačićima') }}</a>@endif</p>
        <p x-show="current" class="mt-2 text-xs text-muted" data-consent-current>{{ __('Trenutni izbor:') }} <span x-text="current === 'all' ? @js(__('svi kolačići')) : @js(__('samo neophodni'))"></span></p>
        <div class="mt-4 flex flex-wrap gap-2">
            <button type="button" class="btn btn-accent px-4 py-2" @click="accept(true)">{{ __('Prihvatam sve') }}</button>
            <button type="button" class="btn btn-ghost px-4 py-2" @click="accept(false)">{{ __('Samo neophodni') }}</button>
        </div>
    </div>
</div>
