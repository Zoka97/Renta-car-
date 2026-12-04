<x-admin.layout :title="__('Newsletter pretplatnici')">
    <x-slot:actions><a href="{{ route('admin.subscribers.export', ['status' => 'confirmed']) }}" class="a-btn a-btn-primary">{{ __('Izvezi potvrđene (CSV)') }}</a></x-slot:actions>
    <p class="mb-4 text-sm text-muted">{{ __('Prijave koriste potvrdu emailom (double opt-in). Slanje newsletter kampanja') }} <strong>{{ __('nije deo ove verzije') }}</strong> {{ __('– izvezite potvrđene adrese u CSV i koristite servis za slanje (npr. Mailchimp, Brevo).') }}</p>
    <div class="mb-4 flex gap-3 text-sm">@foreach ($statuses as $k => $l)<span class="badge badge-gray">{{ __((string) ($l)) }}: {{ $counts[$k] ?? 0 }}</span>@endforeach</div>
    <div class="a-card">
        <form method="GET" class="flex flex-wrap items-center gap-2 border-b border-line p-3">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Email ili ime…') }}" class="a-input max-w-xs">
            <select name="status" class="a-input max-w-44" onchange="this.form.submit()"><option value="">{{ __('Svi') }}</option>@foreach ($statuses as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ __((string) ($l)) }}</option>@endforeach</select>
            <button class="a-btn a-btn-ghost a-btn-sm">{{ __('Traži') }}</button>
        </form>
        <table class="a-table">
            <thead><tr><th>{{ __('Email') }}</th><th>{{ __('Ime') }}</th><th>{{ __('Jezik') }}</th><th>{{ __('Status') }}</th><th>{{ __('Prijava') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($subscribers as $s)
                <tr>
                    <td>{{ $s->email }}</td><td>{{ $s->name ?: '—' }}</td><td class="uppercase">{{ $s->locale }}</td>
                    <td><span class="badge {{ $s->status === 'confirmed' ? 'badge-green' : 'badge-gray' }}">{{ $statuses[$s->status] ?? $s->status }}</span></td>
                    <td class="text-xs text-muted">{{ $s->created_at->format('d.m.Y') }}</td>
                    <td class="text-right"><form method="POST" action="{{ route('admin.subscribers.destroy', $s) }}" onsubmit="return window.confirm(@js(__('Obrisati pretplatnika?')))">@csrf @method('DELETE')<button class="a-btn a-btn-danger a-btn-sm">{{ __('Obriši') }}</button></form></td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-muted">{{ __('Nema pretplatnika.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="p-3">{{ $subscribers->links('admin.partials.pagination') }}</div>
    </div>
</x-admin.layout>
