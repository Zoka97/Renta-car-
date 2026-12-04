<x-admin.layout :title="__('Prevodi interfejsa')">
    <p class="mb-4 max-w-4xl text-sm text-muted">{{ __('Ovde menjate tekstove interfejsa (dugmad, natpise, poruke formi) na svim jezicima. Izvorni tekst je srpski. Prazno polje = koristi se podrazumevani prevod. Sadržaj (stranice, članci, kategorije, SEO) prevodi se direktno u njihovim formama.') }}</p>
    <form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Pretraga teksta…') }}" class="a-input max-w-sm">
        <select name="filter" class="a-input max-w-52" onchange="this.form.submit()"><option value="">{{ __('Svi tekstovi') }}</option><option value="overridden" @selected(request('filter') === 'overridden')>{{ __('Samo izmenjeni') }}</option></select>
        <button class="a-btn a-btn-ghost a-btn-sm">{{ __('Traži') }}</button>
        <span class="ml-auto text-xs text-muted">{{ $keys->total() }} {{ __('tekstova') }}</span>
    </form>
    <form method="POST" action="{{ route('admin.translations.update') }}" class="a-card">
        @csrf @method('PUT')
        <div class="overflow-x-auto"><table class="a-table">
            <thead><tr><th class="w-1/4">{{ __('Izvorni tekst') }}</th>@foreach (locales() as $l)<th>{{ strtoupper($l) }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse ($keys as $i => $key)
                <tr>
                    <td class="align-top text-xs text-muted">{{ $key }}<input type="hidden" name="k[{{ $i }}]" value="{{ $key }}"></td>
                    @foreach (locales() as $l)
                        @php $default = $files[$l][$key] ?? ($l === config('exyu.default_locale') ? $key : ''); $val = $db[$l][$key] ?? ''; @endphp
                        <td class="align-top">
                            <textarea name="t[{{ $i }}][{{ __((string) ($l)) }}]" rows="{{ mb_strlen($key) > 70 ? 3 : 1 }}" class="a-input !py-1.5 text-sm {{ $val !== '' ? 'border-accent/60' : '' }}" placeholder="{{ $default }}">{{ $val }}</textarea>
                            @if (! $default && $val === '')<span class="badge badge-red mt-1">{{ __('nema prevoda') }}</span>@endif
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count(locales()) + 1 }}" class="py-8 text-center text-muted">{{ __('Nema rezultata.') }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="flex flex-wrap items-center gap-3 border-t border-line p-3">
            <button class="a-btn a-btn-primary">{{ __('Sačuvaj ovu stranu') }}</button>
            <div class="ml-auto">{{ $keys->links('admin.partials.pagination') }}</div>
        </div>
    </form>
</x-admin.layout>
