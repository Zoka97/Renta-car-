<x-admin.layout :title="__('Generisani rasporedi')" :subtitle="__('Plejliste koje je napravio generator iz nedeljnog rasporeda.')">
    <x-slot:actions><a href="{{ route('admin.automation') }}" class="a-btn a-btn-primary">{{ __('+ Generiši novi') }}</a></x-slot:actions>
    <div class="a-card overflow-x-auto">
        <table class="a-table w-full text-sm">
            <thead><tr><th>{{ __('Period') }}</th><th>{{ __('Pesama') }}</th><th>{{ __('Izveštaj') }}</th><th>{{ __('Napravljeno') }}</th><th></th></tr></thead>
            <tbody>
                @forelse ($playlists as $p)
                    @php $r = $p->report ?? []; $issues = count($r['empty_slots'] ?? []) + count($r['no_clock'] ?? []); @endphp
                    <tr>
                        <td><a class="text-accent" href="{{ route('admin.automation.playlists.show', $p) }}">{{ $p->starts_at?->format('d.m.Y H:i') }} – {{ $p->ends_at?->format('d.m.Y H:i') }}</a>
                            @if ($p->ends_at && $p->ends_at->isPast())<span class="badge">{{ __('prošao') }}</span>@elseif ($p->starts_at && $p->starts_at->isPast())<span class="badge badge-green">{{ __('u toku') }}</span>@endif</td>
                        <td>{{ $p->items_count }}</td>
                        <td>@if ($issues)<span class="badge badge-red">{{ $issues }} {{ __('problema') }}</span>@else<span class="badge badge-green">{{ __('potpun') }}</span>@endif</td>
                        <td class="text-muted">{{ $p->created_at->format('d.m.Y H:i') }}</td>
                        <td class="text-right"><a class="a-btn a-btn-ghost a-btn-sm" href="{{ route('admin.automation.playlists.export', $p) }}">{{ __('CSV') }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-6 text-center text-muted">{{ __('Još nema generisanih rasporeda.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $playlists->links() }}</div>
</x-admin.layout>
