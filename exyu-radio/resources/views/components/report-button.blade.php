{{-- 2.7.7: „Prijavi sadržaj“ – opens the report dialog (partials/report-dialog). --}}
@props(['type', 'id'])
@if (setting('legal.reports', true))
    <button type="button" {{ $attributes->merge(['class' => 'report-btn']) }} @click="$dispatch('exyu-report', { type: @js($type), id: {{ (int) $id }} })" data-report-button aria-haspopup="dialog">
        <svg viewBox="0 0 24 24" class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 21V4m0 0h11l-2 4 2 4H4"/></svg>
        <span>{{ __('Prijavi') }}</span>
    </button>
@endif
