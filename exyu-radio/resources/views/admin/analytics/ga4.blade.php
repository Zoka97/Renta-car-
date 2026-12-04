<x-admin.layout :title="__('Google Analytics 4')" :subtitle="__('Izveštaji iz vašeg GA4 svojstva (samo čitanje). Brojevi dolaze isključivo iz Google Analytics-a.')">
    @php
        $state = ['connected' => 'active', 'error' => 'error'][$status] ?? 'not_connected';
        $why = [
            'not_configured' => __('Google OAuth klijent nije unet. Unosi se jednom za Search Console i GA4 (SEO menadžer › Search Console).'),
            'not_connected' => __('Google nalog nije povezan (SEO menadžer › Search Console › Poveži).'),
            'no_scope' => __('Google nalog je povezan pre verzije 2.4 samo za Search Console. Povežite ga ponovo da biste dodali dozvolu za čitanje Google Analytics podataka.'),
            'no_property' => __('Izaberite GA4 svojstvo.'),
        ][$status] ?? null;
    @endphp
    <section class="a-card p-5" data-ga4-status="{{ $status }}">
        <div class="flex flex-wrap items-center gap-3">
            <h2 class="font-display text-xl text-cream">{{ __('Veza sa GA4') }}</h2>
            <x-admin.status :state="$state" />
            @if ($property)<span class="text-xs text-muted">{{ __('Svojstvo: :p', ['p' => $property]) }}</span>@endif
            @if ($status === 'connected')
                <form method="POST" action="{{ route('admin.analytics.ga4.refresh') }}" class="ml-auto">@csrf<button class="a-btn a-btn-ghost a-btn-sm">{{ __('Osveži podatke') }}</button></form>
            @endif
        </div>
        @if ($why)<p class="mt-2 text-sm">{{ $why }} @if ($canConnect && in_array($status, ['not_configured', 'not_connected', 'no_scope'], true))<a class="text-accent" href="{{ route('admin.seo.gsc') }}">{{ __('Otvori Search Console podešavanja →') }}</a>@endif</p>@endif
        @if ($error)<p class="mt-2 text-sm text-red-300">{{ $error }}</p>@endif
        <p class="mt-2 text-xs text-muted">{{ __('Merni kod na sajtu:') }} {{ $measurementId ?: __('nije podešen (Podešavanja › Analitika)') }}. {{ __('Interna statistika poseta radi i bez GA4.') }}</p>

        @if ($properties !== null || ($status === 'connected' && auth()->user()->hasPermission('seo.manage')))
            <form method="POST" action="{{ route('admin.analytics.ga4.property') }}" class="mt-4 flex flex-wrap items-end gap-2">@csrf @method('PUT')
                <div><label class="a-label" for="property">{{ __('GA4 svojstvo (ID)') }}</label>
                    @if ($properties)
                        <select id="property" name="property" class="a-input">@foreach ($properties as $p)<option value="{{ $p['id'] }}" @selected($p['id'] === $property)>{{ $p['name'] }} – {{ $p['id'] }}</option>@endforeach</select>
                    @else
                        <input id="property" name="property" value="{{ old('property', $property) }}" class="a-input" placeholder="123456789">
                    @endif
                    @error('property')<p class="a-error">{{ $message }}</p>@enderror
                </div>
                <button class="a-btn a-btn-primary">{{ __('Sačuvaj') }}</button>
            </form>
            @if ($properties === [])<p class="mt-2 text-xs text-gold">{{ __('Povezani Google nalog nema pristup nijednom GA4 svojstvu.') }}</p>@endif
        @endif
    </section>

    @if ($report)
        <div class="mt-6 flex gap-1">@foreach ([7, 28, 90] as $d)<a href="{{ route('admin.analytics.ga4', ['days' => $d]) }}" class="tab" aria-selected="{{ $days === $d ? 'true' : 'false' }}">{{ __(':d dana', ['d' => $d]) }}</a>@endforeach</div>
        <div class="mt-4 grid gap-3 sm:grid-cols-4">
            <div class="stat"><p class="stat-label">{{ __('Korisnici') }}</p><p class="stat-value mt-1">{{ number_format($report['totals']['users'], 0, ',', '.') }}</p></div>
            <div class="stat"><p class="stat-label">{{ __('Sesije') }}</p><p class="stat-value mt-1">{{ number_format($report['totals']['sessions'], 0, ',', '.') }}</p></div>
            <div class="stat"><p class="stat-label">{{ __('Pregledi stranica') }}</p><p class="stat-value mt-1">{{ number_format($report['totals']['views'], 0, ',', '.') }}</p></div>
            <div class="stat"><p class="stat-label">{{ __('Prosečno trajanje sesije') }}</p><p class="stat-value mt-1">{{ gmdate('i:s', $report['totals']['duration']) }}</p></div>
        </div>
        @php $max = max(1, collect($report['daily'])->max('users')); @endphp
        <section class="a-card mt-4 p-5">
            <h3 class="stat-label">{{ __('Korisnici po danu') }}</h3>
            @if (empty($report['daily']))<p class="mt-2 text-sm text-muted">{{ __('GA4 nema podataka za ovaj period.') }}</p>@else
            <div class="mt-3 flex h-32 items-end gap-[2px]" role="img" aria-label="{{ __('Korisnici po danu') }}">
                @foreach ($report['daily'] as $p)<div class="flex-1 rounded-t bg-accent/80" style="height: {{ max(2, round($p['users'] / $max * 100)) }}%" title="{{ \Illuminate\Support\Carbon::createFromFormat('Ymd', $p['date'])->format('d.m.') }}: {{ $p['users'] }}"></div>@endforeach
            </div>@endif
        </section>
        <div class="mt-4 grid gap-4 lg:grid-cols-3">
            <section class="a-card p-5 lg:col-span-2"><h3 class="stat-label">{{ __('Najposećenije stranice') }}</h3>
                <table class="a-table mt-2 w-full text-sm"><thead><tr><th>{{ __('Stranica') }}</th><th class="text-right">{{ __('Pregledi') }}</th><th class="text-right">{{ __('Korisnici') }}</th></tr></thead>
                    <tbody>@forelse ($report['pages'] as $r)<tr><td class="max-w-md truncate">{{ $r['path'] }}</td><td class="text-right">{{ $r['views'] }}</td><td class="text-right">{{ $r['users'] }}</td></tr>@empty<tr><td colspan="3" class="text-muted">—</td></tr>@endforelse</tbody></table></section>
            <div class="space-y-4">
                <section class="a-card p-5"><h3 class="stat-label">{{ __('Države') }}</h3><ul class="mt-2 text-sm">@forelse ($report['countries'] as $r)<li class="flex justify-between"><span>{{ $r['country'] }}</span><span>{{ $r['users'] }}</span></li>@empty<li class="text-muted">—</li>@endforelse</ul></section>
                <section class="a-card p-5"><h3 class="stat-label">{{ __('Izvori saobraćaja') }}</h3><ul class="mt-2 text-sm">@forelse ($report['channels'] as $r)<li class="flex justify-between"><span>{{ $r['channel'] }}</span><span>{{ $r['sessions'] }}</span></li>@empty<li class="text-muted">—</li>@endforelse</ul></section>
            </div>
        </div>
        <p class="mt-3 text-xs text-muted">{{ __('Učitano :t iz GA4 (keš 3 sata). Period: poslednjih :d dana do juče.', ['t' => \Illuminate\Support\Carbon::parse($report['fetched_at'])->format('d.m.Y H:i'), 'd' => $report['days']]) }}</p>
    @endif
</x-admin.layout>
