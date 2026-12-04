<x-admin.layout :title="__('Evidencija moderacije')">
    <div class="a-card overflow-x-auto">
        <table class="a-table">
            <thead><tr><th>{{ __('Vreme') }}</th><th>{{ __('Moderator') }}</th><th>{{ __('Tip') }}</th><th>{{ __('ID') }}</th><th>{{ __('Akcija') }}</th><th>{{ __('Promena statusa') }}</th><th>{{ __('Napomena') }}</th></tr></thead>
            <tbody>
            @php $st = \App\Models\ListenerMessage::STATUSES; $act = ['status' => __('Promena statusa'), 'deleted' => __('Brisanje'), 'fulfilled' => __('Označeno kao ispunjeno'), 'unfulfilled' => __('Poništeno „ispunjeno“'), 'auto' => __('Automatski filter')]; @endphp
            @forelse ($logs as $l)
                <tr>
                    <td class="whitespace-nowrap text-xs">{{ $l->created_at?->format('d.m.Y H:i:s') }}</td>
                    <td>{{ $l->user?->name ?? __('Sistem') }}</td>
                    <td>{{ str_contains($l->moderatable_type, 'MusicRequest') ? __('Želja') : __('Poruka') }}</td>
                    <td class="text-muted">#{{ $l->moderatable_id }}</td>
                    <td>{{ $act[$l->action] ?? $l->action }}</td>
                    <td class="text-xs">{{ __((string) ($st[$l->from_status] ?? $l->from_status ?? '—')) }} → {{ __((string) ($st[$l->to_status] ?? $l->to_status)) }}</td>
                    <td class="text-xs text-muted">{{ $l->note }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-muted">{{ __('Još nema zabeleženih akcija.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="p-3">{{ $logs->links('admin.partials.pagination') }}</div>
    </div>
</x-admin.layout>
