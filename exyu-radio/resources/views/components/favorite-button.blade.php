{{-- Heart toggle for a track (listener accounts). Guests get a link to the login page. --}}
@props(['track', 'size' => 'sm'])
@if (module_enabled('community'))
    @php $me = auth('listener')->user(); $on = $me && $me->hasFavorite($track->id); @endphp
    @if ($me && $me->hasVerifiedEmail())
        <button type="button" x-data="{ on: @js($on), busy: false }" :aria-pressed="on" :title="on ? '{{ __('Ukloni iz omiljenih') }}' : '{{ __('Dodaj u omiljene') }}'"
            @click="if (busy) return; busy = true; fetch('{{ lroute('account.favorite', ['track' => $track->id]) }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' } }).then(r => r.json()).then(d => { if (d.ok) on = d.favorite }).finally(() => busy = false)"
            class="inline-flex shrink-0 items-center justify-center rounded-full p-1.5 transition hover:text-accent" :class="on ? 'text-accent' : 'text-muted'" aria-label="{{ __('Omiljena pesma') }}: {{ $track->title }}">
            <svg class="{{ $size === 'lg' ? 'h-6 w-6' : 'h-4 w-4' }}" viewBox="0 0 24 24" :fill="on ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s-7.5-4.6-9.5-9.2C1 8.3 3.2 5 6.6 5c2 0 3.5 1.1 4.4 2.6h2C13.9 6.1 15.4 5 17.4 5 20.8 5 23 8.3 21.5 11.8 19.5 16.4 12 21 12 21Z"/></svg>
        </button>
    @else
        <a href="{{ $me ? lroute('account') : lroute('account.login') }}" class="inline-flex shrink-0 items-center rounded-full p-1.5 text-muted hover:text-accent" title="{{ $me ? __('Potvrdite email da biste čuvali omiljene pesme') : __('Prijavite se da biste čuvali omiljene pesme') }}" aria-label="{{ __('Dodaj u omiljene') }}">
            <svg class="{{ $size === 'lg' ? 'h-6 w-6' : 'h-4 w-4' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s-7.5-4.6-9.5-9.2C1 8.3 3.2 5 6.6 5c2 0 3.5 1.1 4.4 2.6h2C13.9 6.1 15.4 5 17.4 5 20.8 5 23 8.3 21.5 11.8 19.5 16.4 12 21 12 21Z"/></svg>
        </a>
    @endif
@endif
