<x-admin.layout :title="__('Stranice')">
    <x-slot:actions><a href="{{ route('admin.pages.create') }}" class="a-btn a-btn-primary">{{ __('+ Nova stranica') }}</a></x-slot:actions>
    <div class="a-card">
        <form method="GET" class="flex flex-wrap items-center gap-2 border-b border-line p-3">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Pretraga po naslovu…') }}" class="a-input max-w-xs">
            <select name="status" class="a-input max-w-44" onchange="this.form.submit()"><option value="">{{ __('Svi statusi') }}</option>@foreach (config('exyu.content_statuses') as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ __((string) ($l)) }}</option>@endforeach</select>
            <button class="a-btn a-btn-ghost a-btn-sm">{{ __('Traži') }}</button>
            <a href="{{ request('trashed') ? route('admin.pages.index') : route('admin.pages.index', ['trashed' => 1]) }}" class="ml-auto text-xs {{ request('trashed') ? 'text-accent' : 'text-muted' }}">{{ request('trashed') ? __('← Sve stranice') : __('Korpa (').$trashedCount.')' }}</a>
        </form>
        <div class="overflow-x-auto"><table class="a-table">
            <thead><tr><th>{{ __('Naslov') }}</th><th>{{ __('Putanja') }}</th><th>{{ __('Status') }}</th><th>{{ __('Prevod') }}</th><th>{{ __('Izmenjeno') }}</th><th class="text-right">{{ __('Akcije') }}</th></tr></thead>
            <tbody>
            @forelse ($pages as $p)
                <tr>
                    <td><a href="{{ $p->trashed() ? '#' : route('admin.pages.edit', $p) }}" class="font-semibold hover:text-accent">{{ $p->t('title') }}</a> @if ($p->is_system)<span class="badge badge-blue">{{ __('sistemska') }}</span>@endif</td>
                    <td class="text-xs text-muted">/{{ locales()[0] }}/{{ $p->path(locales()[0]) }}</td>
                    <td>@include('admin.content.status-badge', ['item' => $p])</td>
                    <td><x-admin.tstatus-badges :model="$p" /></td>
                    <td class="whitespace-nowrap text-xs text-muted">{{ $p->updated_at->format('d.m.Y H:i') }}<br>{{ $p->author?->name }}</td>
                    <td class="whitespace-nowrap text-right">
                        @if ($p->trashed())
                            <form method="POST" action="{{ route('admin.pages.untrash', $p->id) }}" class="inline">@csrf<button class="a-btn a-btn-ghost a-btn-sm">{{ __('Vrati') }}</button></form>
                            <form method="POST" action="{{ route('admin.pages.destroy', $p) }}" class="inline" onsubmit="return window.confirm(@js(__('Trajno obrisati? Ovo se ne može poništiti.')))">@csrf @method('DELETE')<input type="hidden" name="force" value="1"><button class="a-btn a-btn-danger a-btn-sm">{{ __('Obriši trajno') }}</button></form>
                        @else
                            <a href="{{ route('admin.pages.edit', $p) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Uredi') }}</a>
                            <form method="POST" action="{{ route('admin.pages.duplicate', $p) }}" class="inline">@csrf<button class="a-btn a-btn-ghost a-btn-sm">{{ __('Kopiraj') }}</button></form>
                            @unless ($p->is_system)<form method="POST" action="{{ route('admin.pages.destroy', $p) }}" class="inline" onsubmit="return window.confirm(@js(__('Premestiti stranicu u korpu?')))">@csrf @method('DELETE')<button class="a-btn a-btn-danger a-btn-sm">{{ __('U korpu') }}</button></form>@endunless
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-10 text-center text-muted">{{ __('Nema stranica.') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="p-3">{{ $pages->links('admin.partials.pagination') }}</div>
    </div>
</x-admin.layout>
