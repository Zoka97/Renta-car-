<x-admin.layout title="Članci (magazin)">
    <x-slot:actions><a href="{{ route('admin.articles.create') }}" class="a-btn a-btn-primary">+ Novi članak</a></x-slot:actions>
    <x-admin.saved-filters :page="request()->route()->getName()" />
    <div class="a-card">
        <form method="GET" class="flex flex-wrap items-center gap-2 border-b border-line p-3">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Pretraga po naslovu…" class="a-input max-w-xs">
            <select name="status" class="a-input max-w-40" onchange="this.form.submit()"><option value="">Svi statusi</option>@foreach (config('exyu.content_statuses') as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select>
            <select name="category" class="a-input max-w-52" onchange="this.form.submit()"><option value="">Sve kategorije</option>@foreach ($categories as $id => $n)<option value="{{ $id }}" @selected((string) request('category') === (string) $id)>{{ $n }}</option>@endforeach</select>
            @if ($authors->count() > 1)<select name="author" class="a-input max-w-44" onchange="this.form.submit()"><option value="">Svi autori</option>@foreach ($authors as $id => $n)<option value="{{ $id }}" @selected((string) request('author') === (string) $id)>{{ $n }}</option>@endforeach</select>@endif
            <select name="translation" class="a-input max-w-52" onchange="this.form.submit()"><option value="">Prevod: svi</option>@foreach (array_slice(locales(), 1) as $l)<option value="{{ $l }}" @selected(request('translation') === $l)>Nije objavljen na {{ strtoupper($l) }}</option>@endforeach</select>
            <select name="sort" class="a-input max-w-44" onchange="this.form.submit()"><option value="">Najnovije izmene</option><option value="views" @selected(request('sort') === 'views')>Najčitanije</option></select>
            <a href="{{ request('trashed') ? route('admin.articles.index') : route('admin.articles.index', ['trashed' => 1]) }}" class="ml-auto text-xs {{ request('trashed') ? 'text-accent' : 'text-muted' }}">{{ request('trashed') ? '← Svi članci' : 'Korpa ('.$trashedCount.')' }}</a>
        </form>
        @unless (request('trashed'))
        <form id="bulk-articles" method="POST" action="{{ route('admin.articles.bulk') }}" x-data="bulkSelect" @change="ids = [...document.querySelectorAll('input[form=bulk-articles][data-bulk-id]:checked')].map(c => c.value)" class="flex flex-wrap items-center gap-2 border-b border-line px-3 py-2 text-sm" x-show="count" x-cloak data-confirm="Primeniti izabranu radnju na označene članke?">
            @csrf
            <span class="text-muted" x-text="'Izabrano: ' + count"></span>
            <select name="action" class="a-input !w-auto !py-1 text-xs" required>
                <option value="">Masovna radnja…</option>
                @can('articles.publish')<option value="publish">Objavi (samo dozvoljene)</option>@endcan
                <option value="draft">Vrati u nacrt</option>
                <option value="feature">Označi kao izdvojene</option>
                <option value="unfeature">Ukloni oznaku izdvojen</option>
                <option value="trash">Premesti u korpu</option>
            </select>
            <button class="a-btn a-btn-primary a-btn-sm">Primeni</button>
        </form>
        @endunless
        <div class="overflow-x-auto"><table class="a-table">
            <thead><tr><th class="w-8">@unless (request('trashed'))<input type="checkbox" aria-label="Izaberi sve" class="accent-[var(--a-accent)]" onclick="document.querySelectorAll('input[form=bulk-articles][data-bulk-id]').forEach(c => { c.checked = this.checked }); document.getElementById('bulk-articles').dispatchEvent(new Event('change'))">@endunless</th><th></th><th>Naslov</th><th>Kategorije</th><th>Status</th><th>Prevod</th><th>Čitanja</th><th>Autor / izmena</th><th class="text-right">Akcije</th></tr></thead>
            <tbody>
            @forelse ($articles as $a)
                <tr>
                    <td>@unless ($a->trashed())<input type="checkbox" form="bulk-articles" name="ids[]" value="{{ $a->id }}" data-bulk-id class="accent-[var(--a-accent)]" aria-label="Izaberi članak" onchange="document.getElementById('bulk-articles').dispatchEvent(new Event('change'))">@endunless</td>
                    <td class="w-16">@if ($a->cover)<img src="{{ $a->cover->url(isset($a->cover->variants['thumb']) ? 'thumb' : null) }}" class="h-10 w-14 rounded object-cover" alt="">@endif</td>
                    <td class="max-w-md"><a href="{{ $a->trashed() ? '#' : route('admin.articles.edit', $a) }}" class="font-semibold hover:text-accent">{{ $a->t('title') }}</a> @if ($a->is_featured)<span class="badge badge-orange">izdvojen</span>@endif</td>
                    <td class="text-xs text-muted">{{ $a->categories->map(fn ($c) => $c->t('name'))->join(', ') ?: '—' }}</td>
                    <td>@include('admin.content.status-badge', ['item' => $a])</td>
                    <td><x-admin.tstatus-badges :model="$a" /></td>
                    <td>{{ number_format($a->views, 0, ',', '.') }}</td>
                    <td class="whitespace-nowrap text-xs text-muted">{{ $a->author?->name ?? '—' }}<br>{{ $a->updated_at->format('d.m.Y H:i') }}</td>
                    <td class="whitespace-nowrap text-right">
                        @if ($a->trashed())
                            <form method="POST" action="{{ route('admin.articles.untrash', $a->id) }}" class="inline">@csrf<button class="a-btn a-btn-ghost a-btn-sm">Vrati</button></form>
                            @can('articles.manage')<form method="POST" action="{{ route('admin.articles.destroy', $a) }}" class="inline" onsubmit="return confirm('Trajno obrisati članak?')">@csrf @method('DELETE')<input type="hidden" name="force" value="1"><button class="a-btn a-btn-danger a-btn-sm">Obriši trajno</button></form>@endcan
                        @else
                            <a href="{{ route('admin.articles.edit', $a) }}" class="a-btn a-btn-ghost a-btn-sm">Uredi</a>
                            <form method="POST" action="{{ route('admin.articles.destroy', $a) }}" class="inline" onsubmit="return confirm('Premestiti članak u korpu?')">@csrf @method('DELETE')<button class="a-btn a-btn-danger a-btn-sm">U korpu</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="py-10 text-center text-muted">Nema članaka. <a class="text-accent" href="{{ route('admin.articles.create') }}">Napišite prvi članak.</a></td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="p-3">{{ $articles->links('admin.partials.pagination') }}</div>
    </div>
</x-admin.layout>
