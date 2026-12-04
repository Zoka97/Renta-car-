<x-admin.layout :title="($snap->period_type === 'weekly' ? __('Nedeljna') : __('Mesečna')).' lista '.$snap->period_key">
    <x-slot:actions>
        <a href="{{ route('admin.chart.index') }}" class="a-btn a-btn-ghost">{{ __('← Top lista') }}</a>
        <form method="POST" action="{{ route('admin.chart.destroy', $snap) }}" onsubmit="return window.confirm(@js(__('Obrisati arhivirani rezultat?')))">@csrf @method('DELETE')<button class="a-btn a-btn-danger">{{ __('Obriši') }}</button></form>
    </x-slot:actions>
    <div class="a-card max-w-3xl">
        <table class="a-table">
            <thead><tr><th>#</th><th>{{ __('Pesma') }}</th><th>{{ __('Glasova') }}</th><th>{{ __('Prethodno') }}</th></tr></thead>
            <tbody>@forelse ($snap->entries->sortBy('position') as $e)<tr><td class="font-display text-xl text-accent">{{ $e->position }}</td><td>{{ $e->label }}</td><td>{{ $e->votes }}</td><td class="text-muted">{{ $e->previous_position ?? 'novo' }}</td></tr>
            @empty<tr><td colspan="4" class="py-6 text-center text-muted">{{ __('U ovom periodu nije bilo glasova.') }}</td></tr>@endforelse</tbody>
        </table>
    </div>
</x-admin.layout>
