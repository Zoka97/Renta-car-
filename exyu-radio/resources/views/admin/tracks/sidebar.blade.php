@if ($item)
<div class="a-card p-5">
    <p class="a-label">Emitovanje</p>
    <p class="text-sm">Ukupno: <strong>{{ $item->play_count }}</strong>× · poslednji put: {{ $item->last_played_at?->format('d.m.Y H:i') ?? '—' }}</p>
    <ul class="mt-2 space-y-1 text-xs text-muted">@foreach ($history as $h)<li>{{ $h->played_at->format('d.m.Y H:i') }}</li>@endforeach</ul>
    <p class="mt-3 text-xs text-muted">Ključ za prepoznavanje u stream metapodacima: <code>{{ $item->match_key }}</code></p>
</div>
@endif
