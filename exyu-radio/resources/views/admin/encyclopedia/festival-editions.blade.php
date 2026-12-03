<div class="sm:col-span-2 border-t border-line pt-4">
    <div class="mb-2 flex items-center gap-2"><h2 class="stat-label flex-1">Izdanja festivala</h2>
        @if ($item)<a href="{{ route('admin.festival-editions.create', ['festival' => $item->id]) }}" class="a-btn a-btn-ghost a-btn-sm">+ Novo izdanje</a>@endif</div>
    @if (! $item)
        <p class="text-sm text-muted">Sačuvajte festival da biste dodali izdanja (godine) i nastupe.</p>
    @elseif ($item->editions->isEmpty())
        <p class="text-sm text-muted">Još nema unetih izdanja.</p>
    @else
        <ul class="divide-y divide-line text-sm">
            @foreach ($item->editions()->withCount('performances')->get() as $e)
                <li class="flex items-center gap-3 py-2"><span class="w-14 font-semibold">{{ $e->year }}</span><span class="flex-1 text-muted">{{ $e->venue }}</span><span class="text-xs text-muted">{{ $e->performances_count }} nastupa</span><a href="{{ route('admin.festival-editions.edit', $e) }}" class="text-accent">uredi</a></li>
            @endforeach
        </ul>
    @endif
</div>
