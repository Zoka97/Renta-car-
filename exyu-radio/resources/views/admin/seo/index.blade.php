<x-admin.layout :title="__('SEO pregled')">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="stat"><p class="a-label">{{ __('Indeksiranje') }}</p><p class="stat-value {{ $indexing ? 'text-emerald-400' : 'text-red-400' }}">{{ $indexing ? __('Dozvoljeno') : 'ZABRANJENO' }}</p><a class="text-xs text-accent" href="{{ route('admin.settings.edit', 'seo') }}">{{ __('SEO podešavanja') }}</a></div>
        <a href="{{ route('admin.media.index') }}" class="stat hover:border-accent"><p class="a-label">{{ __('Slike bez alt teksta') }}</p><p class="stat-value {{ $missingAlt ? 'text-accent' : '' }}">{{ $missingAlt }}</p></a>
        @can('redirects.manage')<a href="{{ route('admin.not-found.index') }}" class="stat hover:border-accent"><p class="a-label">{{ __('404 adrese (nerešene)') }}</p><p class="stat-value">{{ $notFound }}</p></a>
        <a href="{{ route('admin.redirects.index') }}" class="stat hover:border-accent"><p class="a-label">{{ __('Aktivna preusmerenja') }}</p><p class="stat-value">{{ $redirects }}</p></a>@endcan
    </div>
    @if ($advanced)
        <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <a href="{{ route('admin.seo.audits') }}" class="stat hover:border-accent"><p class="a-label">{{ __('Prosečna SEO ocena') }}</p><p class="stat-value">{{ $advanced['avg'] !== null ? number_format($advanced['avg'], 1, ',', '') : '—' }}</p></a>
            <a href="{{ route('admin.seo.links', ['result' => 'broken']) }}" class="stat hover:border-accent"><p class="a-label">{{ __('Neispravni linkovi') }}</p><p class="stat-value {{ $advanced['broken'] ? 'text-red-400' : '' }}">{{ $advanced['broken'] }}</p></a>
            <a href="{{ route('admin.seo.gsc') }}" class="stat hover:border-accent"><p class="a-label">{{ __('Search Console') }}</p><p class="mt-1"><span class="badge {{ $advanced['gsc'] === 'connected' ? 'badge-green' : ($advanced['gsc'] === 'error' ? 'badge-red' : 'badge-gray') }}">{{ ['connected' => __('Povezano'), 'error' => __('Greška'), 'no_property' => __('Izaberite svojstvo')][$advanced['gsc']] ?? __('Not Connected') }}</span></p></a>
            @if ($advanced['pending'] !== null)<a href="{{ route('admin.seo.assistant') }}" class="stat hover:border-accent"><p class="a-label">{{ __('AI SEO predlozi na čekanju') }}</p><p class="stat-value">{{ $advanced['pending'] }}</p></a>@endif
        </div>
    @endif
    <div class="a-card mt-5 grid gap-2 p-5 text-sm sm:grid-cols-2">
        <p>{{ __('XML sitemap:') }} <a class="text-accent" target="_blank" href="{{ url('/sitemap.xml') }}">{{ url('/sitemap.xml') }}</a></p>
        <p>{{ __('robots.txt:') }} <a class="text-accent" target="_blank" href="{{ url('/robots.txt') }}">{{ url('/robots.txt') }}</a></p>
        <p>{{ __('Google Analytics 4:') }} {!! $ga ? '<span class="badge badge-green">'.e(__('podešen')).'</span>' : '<span class="badge badge-gray">'.e(__('nije podešen')).'</span>' !!}</p>
        <p>{{ __('Search Console verifikacija:') }} {!! $gsc ? '<span class="badge badge-green">'.e(__('podešena')).'</span>' : '<span class="badge badge-gray">'.e(__('nije podešena')).'</span>' !!}</p>
        <p class="text-xs text-muted sm:col-span-2">{{ __('Schema.org (RadioStation, Organization, Article, BreadcrumbList), hreflang i canonical generišu se automatski.') }}</p>
    </div>
    <div class="a-card mt-5">
        <div class="flex items-center border-b border-line p-4">
            <h2 class="font-display text-xl text-cream">{{ request('show') === 'all' ? __('Sav objavljeni sadržaj') : __('Sadržaj kome nedostaju SEO podaci') }}</h2>
            <a href="{{ request('show') === 'all' ? route('admin.seo.index') : route('admin.seo.index', ['show' => 'all']) }}" class="ml-auto text-xs text-accent">{{ request('show') === 'all' ? __('Samo sa nedostacima') : __('Prikaži sve') }}</a>
        </div>
        <table class="a-table">
            <thead><tr><th>{{ __('Tip') }}</th><th>{{ __('Naslov') }}</th><th>{{ __('Jezik') }}</th>@if ($advanced)<th>{{ __('Ocena') }}</th>@endif<th>{{ __('Nedostaje') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($items as $i)
                <tr>
                    <td class="text-xs text-muted">{{ ['page' => __('Stranica'), 'article' => __('Članak'), 'category' => __('Kategorija')][$i->type] }}</td>
                    <td>{{ $i->title }}</td><td class="uppercase">{{ $i->locale }}</td>
                    @if ($advanced)
                        @php
                            $sc = $scores[$i->model->getMorphClass().'-'.$i->model->id.'-'.$i->locale] ?? null;
                        @endphp
                        <td>@if ($sc !== null)<span class="badge {{ $sc >= 80 ? 'badge-green' : ($sc >= 50 ? 'badge-orange' : 'badge-red') }}">{{ $sc }}</span>@else<span class="text-xs text-muted">—</span>@endif</td>
                    @endif
                    <td>@forelse ($i->issues as $x)<span class="badge badge-orange mr-1">{{ __($x) }}</span>@empty<span class="badge badge-green">{{ __('OK') }}</span>@endforelse</td>
                    <td class="text-right"><a href="{{ route('admin.seo.edit', [$i->type, $i->model->id]) }}?locale={{ $i->locale }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Uredi SEO') }}</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-muted">{{ __('Sav objavljeni sadržaj ima popunjene SEO podatke. 👍') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-admin.layout>
