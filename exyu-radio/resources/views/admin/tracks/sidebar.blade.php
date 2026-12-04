@if ($item)
<div class="a-card p-5">
    <p class="a-label">{{ __('Emitovanje') }}</p>
    <p class="text-sm">{{ __('Ukupno:') }} <strong>{{ $item->play_count }}</strong>{{ __('× · poslednji put:') }} {{ $item->last_played_at?->format('d.m.Y H:i') ?? '—' }}</p>
    <ul class="mt-2 space-y-1 text-xs text-muted">@foreach ($history as $h)<li>{{ $h->played_at->format('d.m.Y H:i') }}</li>@endforeach</ul>
    <p class="mt-3 text-xs text-muted">{{ __('Ključ za prepoznavanje u stream metapodacima:') }} <code>{{ $item->match_key }}</code></p>
</div>
@endif

@if ($item)
@push('outside')
    <div class="a-card mt-6 max-w-3xl border border-red-900/40 p-5">
        <h2 class="font-display text-xl text-cream">{{ __('Brisanje pesme') }}</h2>
        @if ($deletionImpact)
            <p class="mt-2 text-sm">{{ __('Zajedno sa pesmom trajno se brišu:') }}</p>
            <ul class="mt-1 list-disc pl-5 text-sm">@foreach ($deletionImpact as $label => $n)<li>{{ $n }} {{ __($label) }}</li>@endforeach</ul>
            <p class="mt-2 text-xs text-muted">{{ __('Istorija emitovanja, muzičke želje i nastupi na festivalima ostaju (bez veze sa pesmom).') }}</p>
        @else
            <p class="mt-2 text-sm text-muted">{{ __('Pesma se ne koristi u glasanju, plejlistama, omiljenim, redu za emitovanje ni pesmi dana.') }}</p>
        @endif
        <form method="POST" action="{{ route('admin.tracks.destroy', $item) }}" class="mt-4 flex flex-wrap items-center gap-3" onsubmit="return window.confirm(@js(__('Trajno obrisati pesmu? Ovo se ne može poništiti.')))">
            @csrf @method('DELETE')
            @if ($deletionImpact)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="confirm_cascade" value="1" required> {{ __('Razumem da se navedeni podaci trajno brišu') }}</label>@endif
            <button class="a-btn a-btn-danger a-btn-sm">{{ __('Obriši pesmu') }}</button>
        </form>
    </div>
@endpush
@endif
