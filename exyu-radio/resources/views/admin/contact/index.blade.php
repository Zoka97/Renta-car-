<x-admin.layout :title="__('Kontakt poruke')">
    <div class="a-card">
        <form method="GET" class="flex flex-wrap items-center gap-2 border-b border-line p-3">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Pretraga…') }}" class="a-input max-w-xs">
            <select name="status" class="a-input max-w-44" onchange="this.form.submit()"><option value="">{{ __('Svi statusi') }}</option>@foreach ($statuses as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ __((string) ($l)) }}</option>@endforeach</select>
            <button class="a-btn a-btn-ghost a-btn-sm">{{ __('Traži') }}</button>
        </form>
        <table class="a-table">
            <thead><tr><th>{{ __('Od') }}</th><th>{{ __('Naslov') }}</th><th>{{ __('Status') }}</th><th>{{ __('Primljeno') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($messages as $m)
                <tr class="{{ $m->status === 'new' ? 'font-semibold' : '' }}">
                    <td>{{ $m->name }}<br><span class="text-xs text-muted">{{ $m->email }}</span></td>
                    <td><a href="{{ route('admin.contact.show', $m) }}" class="hover:text-accent">{{ $m->subject ?: \Illuminate\Support\Str::limit($m->message, 60) }}</a></td>
                    <td><span class="badge {{ $m->status === 'new' ? 'badge-orange' : 'badge-gray' }}">{{ $statuses[$m->status] ?? $m->status }}</span></td>
                    <td class="whitespace-nowrap text-xs text-muted">{{ $m->created_at->format('d.m.Y H:i') }}</td>
                    <td class="text-right"><a href="{{ route('admin.contact.show', $m) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Otvori') }}</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-muted">{{ __('Nema poruka.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="p-3">{{ $messages->links('admin.partials.pagination') }}</div>
    </div>
</x-admin.layout>
