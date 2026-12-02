<x-admin.layout title="SEO pregled">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="stat"><p class="a-label">Indeksiranje</p><p class="stat-value {{ $indexing ? 'text-emerald-400' : 'text-red-400' }}">{{ $indexing ? 'Dozvoljeno' : 'ZABRANJENO' }}</p><a class="text-xs text-accent" href="{{ route('admin.settings.edit', 'seo') }}">SEO podešavanja</a></div>
        <a href="{{ route('admin.media.index') }}" class="stat hover:border-accent"><p class="a-label">Slike bez alt teksta</p><p class="stat-value {{ $missingAlt ? 'text-accent' : '' }}">{{ $missingAlt }}</p></a>
        @can('redirects.manage')<a href="{{ route('admin.not-found.index') }}" class="stat hover:border-accent"><p class="a-label">404 adrese (nerešene)</p><p class="stat-value">{{ $notFound }}</p></a>
        <a href="{{ route('admin.redirects.index') }}" class="stat hover:border-accent"><p class="a-label">Aktivna preusmerenja</p><p class="stat-value">{{ $redirects }}</p></a>@endcan
    </div>
    <div class="a-card mt-5 grid gap-2 p-5 text-sm sm:grid-cols-2">
        <p>XML sitemap: <a class="text-accent" target="_blank" href="{{ url('/sitemap.xml') }}">{{ url('/sitemap.xml') }}</a></p>
        <p>robots.txt: <a class="text-accent" target="_blank" href="{{ url('/robots.txt') }}">{{ url('/robots.txt') }}</a></p>
        <p>Google Analytics 4: {!! $ga ? '<span class="badge badge-green">podešen</span>' : '<span class="badge badge-gray">nije podešen</span>' !!}</p>
        <p>Search Console verifikacija: {!! $gsc ? '<span class="badge badge-green">podešena</span>' : '<span class="badge badge-gray">nije podešena</span>' !!}</p>
        <p class="text-xs text-muted sm:col-span-2">Schema.org (RadioStation, Organization, Article, BreadcrumbList), hreflang i canonical generišu se automatski.</p>
    </div>
    <div class="a-card mt-5">
        <div class="flex items-center border-b border-line p-4">
            <h2 class="font-display text-xl text-cream">{{ request('show') === 'all' ? 'Sav objavljeni sadržaj' : 'Sadržaj kome nedostaju SEO podaci' }}</h2>
            <a href="{{ request('show') === 'all' ? route('admin.seo.index') : route('admin.seo.index', ['show' => 'all']) }}" class="ml-auto text-xs text-accent">{{ request('show') === 'all' ? 'Samo sa nedostacima' : 'Prikaži sve' }}</a>
        </div>
        <table class="a-table">
            <thead><tr><th>Tip</th><th>Naslov</th><th>Jezik</th><th>Nedostaje</th><th></th></tr></thead>
            <tbody>
            @forelse ($items as $i)
                <tr>
                    <td class="text-xs text-muted">{{ ['page' => 'Stranica', 'article' => 'Članak', 'category' => 'Kategorija'][$i->type] }}</td>
                    <td>{{ $i->title }}</td><td class="uppercase">{{ $i->locale }}</td>
                    <td>@forelse ($i->issues as $x)<span class="badge badge-orange mr-1">{{ $x }}</span>@empty<span class="badge badge-green">OK</span>@endforelse</td>
                    <td class="text-right"><a href="{{ route('admin.seo.edit', [$i->type, $i->model->id]) }}" class="a-btn a-btn-ghost a-btn-sm">Uredi SEO</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-muted">Sav objavljeni sadržaj ima popunjene SEO podatke. 👍</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-admin.layout>
