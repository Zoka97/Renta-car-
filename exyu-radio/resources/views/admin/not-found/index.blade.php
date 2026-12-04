<x-admin.layout :title="__('404 nadzor')">
    <x-slot:actions><form method="POST" action="{{ route('admin.not-found.clear') }}" onsubmit="return window.confirm(@js(__('Obrisati celu listu?')))">@csrf @method('DELETE')<button class="a-btn a-btn-ghost">{{ __('Očisti listu') }}</button></form></x-slot:actions>
    <p class="mb-4 text-sm text-muted">{{ __('Adrese koje su posetioci ili pretraživači tražili, a ne postoje. Napravite preusmerenje na odgovarajuću stranicu da ne biste gubili posete i SEO vrednost.') }}</p>
    <div class="a-card">
        <form method="GET" class="flex flex-wrap items-center gap-2 border-b border-line p-3">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Putanja…') }}" class="a-input max-w-xs">
            <label class="flex items-center gap-2 text-xs text-muted"><input type="checkbox" name="ignored" value="1" @checked(request('ignored'))> {{ __('Prikaži i ignorisane') }}</label>
            <button class="a-btn a-btn-ghost a-btn-sm">{{ __('Traži') }}</button>
        </form>
        <table class="a-table">
            <thead><tr><th>{{ __('Putanja') }}</th><th>{{ __('Pogodaka') }}</th><th>{{ __('Poslednji put') }}</th><th>{{ __('Izvor (referrer)') }}</th><th class="text-right">{{ __('Akcije') }}</th></tr></thead>
            <tbody>
            @forelse ($logs as $l)
                <tr class="{{ $l->is_ignored ? 'opacity-50' : '' }}">
                    <td class="max-w-sm break-all">{{ $l->path }}</td><td>{{ $l->hits }}</td><td class="whitespace-nowrap text-xs">{{ $l->last_seen_at?->format('d.m.Y H:i') }}</td>
                    <td class="max-w-xs truncate text-xs text-muted">{{ $l->referrer ?: '—' }}</td>
                    <td class="whitespace-nowrap text-right">
                        <a href="{{ route('admin.redirects.create', ['from' => $l->path]) }}" class="a-btn a-btn-primary a-btn-sm">{{ __('Preusmeri') }}</a>
                        <form method="POST" action="{{ route('admin.not-found.ignore', $l) }}" class="inline">@csrf<button class="a-btn a-btn-ghost a-btn-sm">{{ $l->is_ignored ? __('Vrati') : __('Ignoriši') }}</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-muted">{{ __('Nema zabeleženih 404 adresa.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="p-3">{{ $logs->links('admin.partials.pagination') }}</div>
    </div>
</x-admin.layout>
