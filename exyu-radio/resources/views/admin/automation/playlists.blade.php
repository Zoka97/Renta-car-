<x-admin.layout title="Generisani rasporedi" subtitle="Plejliste koje je napravio generator iz nedeljnog rasporeda.">
    <x-slot:actions><a href="{{ route('admin.automation') }}" class="a-btn a-btn-primary">+ Generiši novi</a></x-slot:actions>
    <div class="a-card overflow-x-auto">
        <table class="a-table w-full text-sm">
            <thead><tr><th>Period</th><th>Pesama</th><th>Izveštaj</th><th>Napravljeno</th><th></th></tr></thead>
            <tbody>
                @forelse ($playlists as $p)
                    @php $r = $p->report ?? []; $issues = count($r['empty_slots'] ?? []) + count($r['no_clock'] ?? []); @endphp
                    <tr>
                        <td><a class="text-accent" href="{{ route('admin.automation.playlists.show', $p) }}">{{ $p->starts_at?->format('d.m.Y H:i') }} – {{ $p->ends_at?->format('d.m.Y H:i') }}</a>
                            @if ($p->ends_at && $p->ends_at->isPast())<span class="badge">prošao</span>@elseif ($p->starts_at && $p->starts_at->isPast())<span class="badge badge-green">u toku</span>@endif</td>
                        <td>{{ $p->items_count }}</td>
                        <td>@if ($issues)<span class="badge badge-red">{{ $issues }} problema</span>@else<span class="badge badge-green">potpun</span>@endif</td>
                        <td class="text-muted">{{ $p->created_at->format('d.m.Y H:i') }}</td>
                        <td class="text-right"><a class="a-btn a-btn-ghost a-btn-sm" href="{{ route('admin.automation.playlists.export', $p) }}">CSV</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-6 text-center text-muted">Još nema generisanih rasporeda.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $playlists->links() }}</div>
</x-admin.layout>
