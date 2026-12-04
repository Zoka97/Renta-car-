<x-admin.layout :title="__('SEO analiza')" :subtitle="__('Automatska ocena objavljenog sadržaja po jeziku (0–100). Svaka primedba je merljiva provera – bez procena.')">
    <x-slot:actions>
        <form method="POST" action="{{ route('admin.seo.audits.run') }}">@csrf<button class="a-btn a-btn-primary">{{ __('Pokreni analizu sada') }}</button></form>
    </x-slot:actions>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <div class="stat"><p class="a-label">{{ __('Prosečna ocena') }}</p><p class="stat-value">{{ $stats['count'] ? number_format($stats['avg'], 1, ',', '') : '—' }}</p><p class="text-xs text-muted">{{ $stats['count'] }} {{ __('stavki ·') }} {{ $stats['last'] ? 'analiza '.\Illuminate\Support\Carbon::parse($stats['last'])->format('d.m.Y H:i') : __('još nije rađena') }}</p></div>
        <a href="{{ route('admin.seo.audits', ['band' => 'poor']) }}" class="stat hover:border-accent"><p class="a-label">{{ __('Slabo (< 50)') }}</p><p class="stat-value text-red-400">{{ $stats['poor'] }}</p></a>
        <a href="{{ route('admin.seo.audits', ['band' => 'fair']) }}" class="stat hover:border-accent"><p class="a-label">{{ __('Srednje (50–79)') }}</p><p class="stat-value text-orange-300">{{ $stats['fair'] }}</p></a>
        <a href="{{ route('admin.seo.audits', ['band' => 'good']) }}" class="stat hover:border-accent"><p class="a-label">{{ __('Dobro (80+)') }}</p><p class="stat-value text-emerald-400">{{ $stats['good'] }}</p></a>
        <div class="stat"><p class="a-label">{{ __('Automatski') }}</p><p class="text-sm">{{ __('Svake noći u 03:20 (cron), i posle primene SEO predloga.') }}</p></div>
    </div>
    <form method="GET" class="mt-5 flex flex-wrap gap-2">
        <select name="band" class="a-input max-w-44"><option value="">{{ __('Sve ocene') }}</option>@foreach (['poor' => __('Slabo'), 'fair' => __('Srednje'), 'good' => __('Dobro')] as $k => $l)<option value="{{ $k }}" @selected(request('band') === $k)>{{ __((string) ($l)) }}</option>@endforeach</select>
        <select name="type" class="a-input max-w-44"><option value="">{{ __('Članci i stranice') }}</option><option value="article" @selected(request('type') === 'article')>{{ __('Članci') }}</option><option value="page" @selected(request('type') === 'page')>{{ __('Stranice') }}</option></select>
        <select name="locale" class="a-input max-w-32"><option value="">{{ __('Svi jezici') }}</option>@foreach (locales() as $l)<option value="{{ __((string) ($l)) }}" @selected(request('locale') === $l)>{{ strtoupper($l) }}</option>@endforeach</select>
        @if (request('issue'))<input type="hidden" name="issue" value="{{ request('issue') }}"><a href="{{ route('admin.seo.audits', request()->except('issue', 'page')) }}" class="a-btn a-btn-ghost a-btn-sm self-center">{{ __('Primedba: :value ✕', ['value' => request('issue')]) }}</a>@endif
        <button class="a-btn a-btn-ghost">{{ __('Filtriraj') }}</button>
    </form>
    <div class="a-card mt-4 overflow-x-auto">
        <table class="a-table">
            <thead><tr><th>{{ __('Ocena') }}</th><th>{{ __('Naslov') }}</th><th>{{ __('Jezik') }}</th><th class="text-right">{{ __('Reči') }}</th><th class="text-right">{{ __('Int. linkovi') }}</th><th>{{ __('Primedbe') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($audits as $a)
                @continue(! $a->auditable)
                @php
                    $type = \App\Services\Seo\ContentSource::typeOf($a->auditable);
                @endphp
                <tr>
                    <td><span class="badge {{ $a->badgeClass() }}">{{ $a->score }}</span></td>
                    <td><span class="text-xs text-muted">{{ $type === 'article' ? __('Članak') : __('Stranica') }}</span><br>{{ \App\Services\Seo\ContentSource::title($a->auditable, $a->locale) }}</td>
                    <td class="uppercase">{{ $a->locale }}</td>
                    <td class="text-right">{{ $a->word_count }}</td><td class="text-right">{{ $a->internal_links }}</td>
                    <td class="max-w-md">@forelse ($a->issues as $i)<a href="{{ route('admin.seo.audits', array_merge(request()->except('page'), ['issue' => $i['code']])) }}" title="{{ stored_text($i['message']) }}" class="badge {{ ['error' => 'badge-red', 'warning' => 'badge-orange', 'info' => 'badge-gray'][$i['level']] }} mb-1 mr-1">{{ \Illuminate\Support\Str::limit(stored_text($i['message']), 48) }}</a>@empty<span class="badge badge-green">{{ __('Bez primedbi') }}</span>@endforelse</td>
                    <td class="whitespace-nowrap text-right"><a href="{{ route('admin.seo.edit', [$type, $a->auditable_id]) }}?locale={{ $a->locale }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Detalji i SEO') }}</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-muted">{{ __('Nema rezultata. Kliknite „Pokreni analizu sada“ ako analiza još nije rađena.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $audits->links() }}</div>
</x-admin.layout>
