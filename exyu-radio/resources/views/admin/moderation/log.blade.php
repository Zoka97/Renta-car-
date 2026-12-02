<x-admin.layout title="Evidencija moderacije">
    <div class="a-card overflow-x-auto">
        <table class="a-table">
            <thead><tr><th>Vreme</th><th>Moderator</th><th>Tip</th><th>ID</th><th>Akcija</th><th>Promena statusa</th><th>Napomena</th></tr></thead>
            <tbody>
            @php $st = \App\Models\ListenerMessage::STATUSES; $act = ['status' => 'Promena statusa', 'deleted' => 'Brisanje', 'fulfilled' => 'Označeno kao ispunjeno', 'unfulfilled' => 'Poništeno „ispunjeno“', 'auto' => 'Automatski filter']; @endphp
            @forelse ($logs as $l)
                <tr>
                    <td class="whitespace-nowrap text-xs">{{ $l->created_at?->format('d.m.Y H:i:s') }}</td>
                    <td>{{ $l->user?->name ?? 'Sistem' }}</td>
                    <td>{{ str_contains($l->moderatable_type, 'MusicRequest') ? 'Želja' : 'Poruka' }}</td>
                    <td class="text-muted">#{{ $l->moderatable_id }}</td>
                    <td>{{ $act[$l->action] ?? $l->action }}</td>
                    <td class="text-xs">{{ $st[$l->from_status] ?? $l->from_status ?? '—' }} → {{ $st[$l->to_status] ?? $l->to_status }}</td>
                    <td class="text-xs text-muted">{{ $l->note }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-muted">Još nema zabeleženih akcija.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="p-3">{{ $logs->links('admin.partials.pagination') }}</div>
    </div>
</x-admin.layout>
