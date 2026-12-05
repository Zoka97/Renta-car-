<x-admin.layout :title="__('Prijave sadržaja')" :subtitle="__('Prijave slušalaca za komentare, poruke i želje (dugme „Prijavi sadržaj“ na sajtu). Prijavljeni sadržaj ostaje objavljen dok ne odlučite.')">
    <div class="mb-4 flex flex-wrap gap-2">
        @foreach (\App\Models\ContentReport::STATUSES as $k => $l)<a href="{{ route('admin.reports.index', ['status' => $k]) }}" class="a-btn {{ $status === $k ? 'a-btn-primary' : 'a-btn-ghost' }} a-btn-sm">{{ __((string) ($l)) }} ({{ $counts[$k] ?? 0 }})</a>@endforeach
        @unless (setting('legal.reports', true))<span class="badge badge-orange ml-auto">{{ __('Dugme „Prijavi sadržaj“ je isključeno u podešavanjima') }}</span>@endunless
    </div>
    <div class="a-card">
        @forelse ($items as $r)
            <div class="border-b border-line p-4 last:border-0" data-report="{{ $r->id }}">
                <div class="flex flex-wrap items-center gap-2 text-xs text-muted">
                    <span class="badge badge-red">{{ __((string) (\App\Models\ContentReport::REASONS[$r->reason] ?? $r->reason)) }}</span>
                    <span>{{ __((string) $r->typeLabel()) }} #{{ $r->reportable_id }}</span>
                    <span>· {{ $r->created_at->format('d.m.Y H:i') }}</span>
                    @if ($r->email)<span>· {{ __('prijavilac:') }} {{ $r->email }}</span>@endif
                    @if ($r->handler)<span>· {{ __('odlučio:') }} {{ $r->handler->name }}, {{ $r->handled_at?->format('d.m.Y H:i') }}</span>@endif
                </div>
                @if ($r->reportable)
                    <p class="mt-2 text-sm font-semibold">{{ $r->authorName() ?? __('Slušalac') }}</p>
                    <p class="mt-1 whitespace-pre-line text-sm">{{ $r->excerpt() }}</p>
                @else
                    <p class="mt-2 text-sm text-muted">{{ __('Sadržaj je u međuvremenu obrisan.') }}</p>
                @endif
                @if ($r->details)<p class="mt-2 rounded-lg bg-white/5 p-2 text-xs"><span class="text-muted">{{ __('Opis prijave:') }}</span> {{ $r->details }}</p>@endif
                @if ($r->resolution)<p class="mt-2 text-xs text-muted">{{ __('Obrazloženje:') }} {{ $r->resolution }}</p>@endif
                @if ($r->status === 'open')
                    <form method="POST" action="{{ route('admin.reports.resolve', $r) }}" class="mt-3 flex flex-wrap items-center gap-2">
                        @csrf
                        <input name="resolution" maxlength="500" class="a-input max-w-md flex-1" placeholder="{{ __('Obrazloženje (šalje se prijaviocu ako je ostavio email)') }}">
                        <button name="action" value="remove" class="a-btn a-btn-danger a-btn-sm">{{ __('Ukloni sadržaj') }}</button>
                        <button name="action" value="dismiss" class="a-btn a-btn-ghost a-btn-sm">{{ __('Odbaci prijavu') }}</button>
                    </form>
                @endif
            </div>
        @empty
            <p class="p-6 text-center text-sm text-muted">{{ __('Nema prijava u ovom statusu.') }}</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $items->links() }}</div>
</x-admin.layout>
