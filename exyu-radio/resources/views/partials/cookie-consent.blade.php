<div x-data="consent" x-cloak x-show="open" x-transition class="fixed inset-x-3 bottom-24 z-[60] sm:left-auto sm:right-6 sm:max-w-md" role="dialog" aria-live="polite" aria-label="{{ __('Kolačići') }}">
    <div class="card p-5">
        <p class="text-sm text-silver">{{ __('Koristimo neophodne kolačiće za rad sajta. Uz vaš pristanak koristimo i analitičke i reklamne kolačiće.') }}</p>
        <div class="mt-4 flex flex-wrap gap-2">
            <button type="button" class="btn btn-accent px-4 py-2" @click="accept(true)">{{ __('Prihvatam sve') }}</button>
            <button type="button" class="btn btn-ghost px-4 py-2" @click="accept(false)">{{ __('Samo neophodni') }}</button>
        </div>
    </div>
</div>
