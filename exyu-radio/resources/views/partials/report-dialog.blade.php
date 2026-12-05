{{-- 2.7.7: one report dialog per page; opened by <x-report-button>. --}}
<div x-data="reportDialog" @exyu-report.window="show($event.detail)" @keydown.escape.window="open = false" x-cloak x-show="open" x-transition.opacity
     class="fixed inset-0 z-[70] grid place-items-center bg-black/70 p-4" role="dialog" aria-modal="true" aria-labelledby="report-title" data-report-dialog>
    <form class="card w-full max-w-md space-y-4 p-6" @submit.prevent="send()" @click.outside="open = false" action="{{ route('report.store') }}" x-ref="form">
        <input type="hidden" name="_token" value="{{ csrf_token() }}">
        <div class="flex items-start justify-between gap-3">
            <h2 id="report-title" class="font-display text-2xl text-cream">{{ __('Prijavi sadržaj') }}</h2>
            <button type="button" class="text-muted hover:text-accent" @click="open = false" aria-label="{{ __('Zatvori') }}">✕</button>
        </div>
        <template x-if="!done">
            <div class="space-y-4">
                <div>
                    <label class="form-label" for="report-reason">{{ __('Razlog') }}</label>
                    <select id="report-reason" x-model="reason" class="form-input" required>
                        <option value="">{{ __('Izaberite…') }}</option>
                        @foreach (\App\Models\ContentReport::REASONS as $k => $label)<option value="{{ $k }}">{{ __((string) $label) }}</option>@endforeach
                    </select>
                </div>
                <div><label class="form-label" for="report-details">{{ __('Opis (nije obavezno)') }}</label><textarea id="report-details" x-model="details" rows="3" maxlength="1000" class="form-input"></textarea></div>
                <div><label class="form-label" for="report-email">{{ __('Vaš email, ako želite odgovor (nije obavezno)') }}</label><input id="report-email" type="email" x-model="email" maxlength="191" class="form-input" autocomplete="email"></div>
                <input type="text" x-model="website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">
                <p class="text-xs text-muted">{{ __('Prijavu pregleda moderator. Lažne prijave ne utiču na objavljeni sadržaj.') }} <x-consent-links :docs="['rules', 'privacy']" /></p>
                <p x-show="error" x-text="error" class="form-error" role="alert"></p>
                <button class="btn btn-accent w-full py-2.5" :disabled="busy || !reason">{{ __('Pošalji prijavu') }}</button>
            </div>
        </template>
        <p x-show="done" x-text="done" class="text-cream" role="status"></p>
    </form>
</div>
