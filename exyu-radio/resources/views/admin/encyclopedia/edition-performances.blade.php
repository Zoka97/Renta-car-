<div class="sm:col-span-2 border-t border-line pt-4">
    <div class="mb-2 flex items-center gap-2"><h2 class="stat-label flex-1">{{ __('Nastupi') }}</h2>
        @if ($item)<a href="{{ route('admin.festival-performances.create', ['edition' => $item->id]) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('+ Novi nastup') }}</a>@endif</div>
    @if (! $item)
        <p class="text-sm text-muted">{{ __('Sačuvajte izdanje da biste dodali nastupe.') }}</p>
    @elseif ($item->performances->isEmpty())
        <p class="text-sm text-muted">{{ __('Još nema unetih nastupa.') }}</p>
    @else
        <ul class="divide-y divide-line text-sm">
            @foreach ($item->performances()->with('artist', 'track')->get() as $p)
                <li class="flex items-center gap-3 py-2"><span class="w-8 text-muted">{{ $p->placement ? $p->placement.'.' : '–' }}</span><span class="flex-1">{{ $p->artist?->name }} – {{ $p->songTitle() }}</span><span class="text-xs text-gold">{{ $p->award }}</span><a href="{{ route('admin.festival-performances.edit', $p) }}" class="text-accent">{{ __('uredi') }}</a></li>
            @endforeach
        </ul>
    @endif
</div>
