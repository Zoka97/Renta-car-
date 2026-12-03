<x-admin.layout :title="__('Audit log')">
    <x-admin.saved-filters :page="request()->route()->getName()" />
    <div class="a-card">
        <form method="GET" class="flex flex-wrap items-center gap-2 border-b border-line p-3">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Opis…') }}" class="a-input max-w-xs">
            <select name="user" class="a-input max-w-48" onchange="this.form.submit()"><option value="">{{ __('Svi korisnici') }}</option>@foreach ($users as $id => $n)<option value="{{ $id }}" @selected((string) request('user') === (string) $id)>{{ $n }}</option>@endforeach</select>
            <select name="event" class="a-input max-w-44" onchange="this.form.submit()"><option value="">{{ __('Svi događaji') }}</option>@foreach ($events as $e)<option @selected(request('event') === $e)>{{ $e }}</option>@endforeach</select>
            <select name="type" class="a-input max-w-44" onchange="this.form.submit()"><option value="">{{ __('Svi tipovi') }}</option>@foreach ($types as $t)<option @selected(request('type') === $t)>{{ $t }}</option>@endforeach</select>
        </form>
        <table class="a-table">
            <thead><tr><th>{{ __('Vreme') }}</th><th>{{ __('Korisnik') }}</th><th>{{ __('Događaj') }}</th><th>{{ __('Opis') }}</th><th>{{ __('IP') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($logs as $l)
                <tr>
                    <td class="whitespace-nowrap text-xs">{{ $l->created_at?->format('d.m.Y H:i:s') }}</td>
                    <td>{{ $l->user?->name ?? __('Sistem') }}</td>
                    <td><span class="badge {{ $l->event === 'deleted' ? 'badge-red' : ($l->event === 'created' ? 'badge-green' : 'badge-blue') }}">{{ $l->event }}</span></td>
                    <td class="text-sm">{{ stored_text($l->description) }} @if ($l->auditable_type)<span class="text-xs text-muted">({{ class_basename($l->auditable_type) }} #{{ $l->auditable_id }})</span>@endif</td>
                    <td class="text-xs text-muted">{{ $l->ip }}</td>
                    <td class="text-right"><a href="{{ route('admin.audit.show', $l) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Detalji') }}</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-muted">{{ __('Nema zapisa.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="p-3">{{ $logs->links('admin.partials.pagination') }}</div>
    </div>
</x-admin.layout>
