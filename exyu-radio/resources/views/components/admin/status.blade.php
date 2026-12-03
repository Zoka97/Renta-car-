@props(['state'])
{{-- Unified module/connection status: active · not_connected · disabled · error (plus coming_soon for unfinished modules). --}}
@php
    $map = [
        'active' => ['badge-green', 'Aktivan'],
        'not_connected' => ['badge-gold', 'Nije povezan'],
        'disabled' => ['badge-gray', 'Isključen'],
        'error' => ['badge-red', 'Greška'],
        'coming_soon' => ['', 'Coming Soon'],
    ];
    [$cls, $label] = $map[$state] ?? $map['not_connected'];
@endphp
<span {{ $attributes->merge(['class' => "badge $cls justify-center"]) }} data-status="{{ $state }}">{{ __($label) }}</span>
