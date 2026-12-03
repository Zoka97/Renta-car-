<x-admin.layout :title="__('SEO izveštaj ').$report->period_start->format('d.m.').' – '.$report->period_end->format('d.m.Y')" :subtitle="__('Napravljen :report iz stvarnih podataka u tom trenutku.', ['report' => $report->created_at->format('d.m.Y H:i')])">
    <x-slot:actions>
        <a href="{{ route('admin.seo.reports') }}" class="a-btn a-btn-ghost">{{ __('← Izveštaji') }}</a>
        <button type="button" onclick="window.print()" class="a-btn a-btn-ghost">{{ __('Štampa / PDF') }}</button>
    </x-slot:actions>
    @php
        $d = $report->data;
        $fmt = fn ($n, $dec = 0) => $n === null ? '—' : number_format((float) $n, $dec, ',', '.');
        $delta = function ($cur, $prev, $lowerBetter = false) {
            if ($cur === null || $prev === null || (float) $prev == 0.0) {
                return '';
            }
            $p = ($cur - $prev) / $prev * 100;
            $good = $lowerBetter ? $p < 0 : $p > 0;

            return '<span class="text-xs '.($good ? 'text-emerald-400' : 'text-red-400').'">'.($p > 0 ? '+' : '').number_format($p, 1, ',', '').'%</span>';
        };
    @endphp

    <div class="a-card mb-5 p-5">
        <h2 class="mb-2 font-display text-xl text-cream">{{ __('AI rezime i prioriteti') }}</h2>
        @if ($report->ai_summary)
            <div class="whitespace-pre-line text-sm leading-relaxed">{{ $report->ai_summary }}</div>
            <p class="mt-2 text-xs text-muted">{{ __('Napisao AI SEO agent iz podataka ovog izveštaja') }} @if ($report->ai_run_id) · <a class="text-accent" href="{{ route('admin.ai.runs.show', $report->ai_run_id) }}">{{ __('zapis poziva') }}</a>@endif{{ __('. Proverite pre nego što delujete.') }}</p>
        @else
            <p class="text-sm text-muted">{{ __('Nema AI rezimea.') }} @if ($canRunAi){{ __('Može se zatražiti od AI SEO agenta (koristi AI kredite).') }}@else {{ __('AI SEO agent nije dostupan (modul ili dozvole).') }}@endif</p>
            @if ($canRunAi)<form method="POST" action="{{ route('admin.seo.reports.ai', $report) }}" class="mt-2">@csrf<button class="a-btn a-btn-ghost a-btn-sm">{{ __('Napiši AI rezime') }}</button></form>@endif
        @endif
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="stat"><p class="a-label">{{ __('Prosečna SEO ocena') }}</p><p class="stat-value">{{ $d['audits']['avg'] ?? '—' }}</p><p class="text-xs text-muted">{{ $d['audits']['count'] }} {{ __('stavki · slabo :poor · srednje :fair · dobro', ['poor' => $d['audits']['bands']['poor'], 'fair' => $d['audits']['bands']['fair']]) }} {{ $d['audits']['bands']['good'] }}</p></div>
        <div class="stat"><p class="a-label">{{ __('Neispravni linkovi') }}</p><p class="stat-value {{ $d['links']['broken'] ? 'text-red-400' : '' }}">{{ $d['links']['broken'] }}</p><p class="text-xs text-muted">{{ __('od :total · neprovereno', ['total' => $d['links']['total']]) }} {{ $d['links']['unchecked'] }}</p></div>
        <div class="stat"><p class="a-label">{{ __('Mogući duplikati') }}</p><p class="stat-value">{{ $d['duplicates']['articles'] }}</p><p class="text-xs text-muted">{{ __('ponovljenih SEO naslova/opisa:') }} {{ $d['duplicates']['meta'] }}</p></div>
        <div class="stat"><p class="a-label">{{ __('Objavljeno u periodu') }}</p><p class="stat-value">{{ $d['content']['published'] }}</p><p class="text-xs text-muted">{{ __('AI predloga na čekanju:') }} {{ $d['content']['suggestions_pending'] }}</p></div>
    </div>

    <div class="a-card mt-5 p-5">
        <h2 class="mb-3 font-display text-xl text-cream">{{ __('Google Search Console') }}</h2>
        @if ($g = $d['gsc'])
            <p class="mb-3 text-xs text-muted">{{ \Illuminate\Support\Carbon::parse($g['from'])->format('d.m.') }} – {{ \Illuminate\Support\Carbon::parse($g['to'])->format('d.m.Y') }} ({{ $g['current']['days'] }} {{ __('dana sa podacima), poređenje sa prethodnih 7 dana.') }}</p>
            <div class="grid gap-4 sm:grid-cols-4">
                <div><p class="a-label">{{ __('Klikovi') }}</p><p class="text-2xl text-cream">{{ $fmt($g['current']['clicks']) }} {!! $delta($g['current']['clicks'], $g['previous']['clicks']) !!}</p></div>
                <div><p class="a-label">{{ __('Prikazi') }}</p><p class="text-2xl text-cream">{{ $fmt($g['current']['impressions']) }} {!! $delta($g['current']['impressions'], $g['previous']['impressions']) !!}</p></div>
                <div><p class="a-label">{{ __('CTR') }}</p><p class="text-2xl text-cream">{{ $g['current']['ctr'] === null ? '—' : $fmt($g['current']['ctr'], 2).'%' }}</p></div>
                <div><p class="a-label">{{ __('Prosečna pozicija') }}</p><p class="text-2xl text-cream">{{ $fmt($g['current']['position'], 1) }} {!! $delta($g['current']['position'], $g['previous']['position'], true) !!}</p></div>
            </div>
            <div class="mt-4 grid gap-5 lg:grid-cols-2">
                <div><h3 class="a-label mb-1">{{ __('Najčešći upiti') }}</h3>
                    <table class="a-table text-sm"><tbody>@forelse (array_slice($g['current']['queries'], 0, 10) as $q)<tr><td>{{ $q['query'] }}</td><td class="text-right">{{ $q['c'] }} {{ __('kl.') }}</td><td class="text-right text-muted">{{ $q['i'] }} {{ __('pr.') }}</td></tr>@empty<tr><td class="text-muted">{{ __('Nema podataka.') }}</td></tr>@endforelse</tbody></table></div>
                <div><h3 class="a-label mb-1">{{ __('Prilike (mnogo prikaza, malo klikova, pozicija 4–20)') }}</h3>
                    <table class="a-table text-sm"><tbody>@forelse (array_slice($g['current']['opportunities'], 0, 10) as $q)<tr><td>{{ $q['query'] }}<br><span class="text-xs text-muted break-all">{{ \Illuminate\Support\Str::limit($q['page'], 70) }}</span></td><td class="text-right">{{ $q['i'] }} {{ __('pr.') }}</td><td class="text-right">{{ __('poz.') }} {{ $fmt($q['p'], 1) }}</td></tr>@empty<tr><td class="text-muted">{{ __('Nema izraženih prilika.') }}</td></tr>@endforelse</tbody></table></div>
            </div>
        @else
            <p class="text-sm"><span class="badge badge-gray">{{ __('Not Connected') }}</span> {{ __('Search Console nije povezan – podaci o pretrazi nisu deo izveštaja.') }} <a class="text-accent" href="{{ route('admin.seo.gsc') }}">{{ __('Povežite') }}</a></p>
        @endif
    </div>

    <div class="mt-5 grid gap-5 lg:grid-cols-2">
        <div class="a-card p-5">
            <h2 class="mb-3 font-display text-xl text-cream">{{ __('Najčešće SEO primedbe') }}</h2>
            <table class="a-table text-sm"><tbody>@forelse ($d['audits']['issues'] as $i)<tr><td><span class="badge {{ ['error' => 'badge-red', 'warning' => 'badge-orange', 'info' => 'badge-gray'][$i['level']] }}">{{ __($i['level'] === 'error' ? __('greška') : ($i['level'] === 'warning' ? __('upozorenje') : __('savet'))) }}</span></td><td>{{ stored_text($i['message']) }}</td><td class="text-right">{{ $i['count'] }}</td></tr>@empty<tr><td class="text-muted">{{ __('Nema primedbi.') }}</td></tr>@endforelse</tbody></table>
        </div>
        <div class="a-card p-5">
            <h2 class="mb-3 font-display text-xl text-cream">{{ __('Najslabije ocenjeno') }}</h2>
            <table class="a-table text-sm"><tbody>@forelse ($d['audits']['worst'] as $w)<tr><td><span class="badge {{ $w['score'] < 50 ? 'badge-red' : ($w['score'] < 80 ? 'badge-orange' : 'badge-green') }}">{{ $w['score'] }}</span></td>
                <td><a class="hover:text-accent" href="{{ route('admin.seo.edit', [$w['type'], $w['id']]) }}?locale={{ $w['locale'] }}">{{ $w['title'] }}</a> <span class="text-xs uppercase text-muted">{{ $w['locale'] }}</span><br><span class="text-xs text-muted">{{ implode(' · ', array_map(fn ($x) => stored_text($x), $w['issues'])) }}</span></td></tr>@empty<tr><td class="text-muted">{{ __('Analiza još nije rađena.') }}</td></tr>@endforelse</tbody></table>
        </div>
        <div class="a-card p-5">
            <h2 class="mb-3 font-display text-xl text-cream">{{ __('Neispravni linkovi') }}</h2>
            <table class="a-table text-sm"><tbody>@forelse ($d['links']['list'] as $l)<tr><td class="break-all">{{ \Illuminate\Support\Str::limit($l['url'], 80) }}<br><span class="text-xs text-muted">{{ $l['error'] }} · {{ collect($l['sources'])->pluck('title')->implode(', ') }}</span></td></tr>@empty<tr><td class="text-muted">{{ __('Nema neispravnih linkova.') }}</td></tr>@endforelse</tbody></table>
        </div>
        <div class="a-card p-5">
            <h2 class="mb-3 font-display text-xl text-cream">{{ __('404 adrese u periodu') }}</h2>
            <table class="a-table text-sm"><tbody>@forelse ($d['not_found'] as $n)<tr><td class="break-all">{{ $n['path'] }}</td><td class="text-right">{{ $n['hits'] }}</td></tr>@empty<tr><td class="text-muted">{{ __('Nema nerešenih 404 adresa.') }}</td></tr>@endforelse</tbody></table>
            @can('redirects.manage')<a class="mt-2 inline-block text-xs text-accent" href="{{ route('admin.not-found.index') }}">{{ __('404 nadzor i preusmerenja →') }}</a>@endcan
        </div>
        @if ($d['duplicates']['list'])
            <div class="a-card p-5 lg:col-span-2">
                <h2 class="mb-3 font-display text-xl text-cream">{{ __('Mogući duplikati') }}</h2>
                <table class="a-table text-sm"><tbody>@foreach ($d['duplicates']['list'] as $p)<tr><td>{{ $p['a_title'] }}</td><td>{{ $p['b_title'] }}</td><td class="text-right">{{ __('naslov :title% · tekst :text%', ['title' => $p['title'], 'text' => $p['text']]) }}</td></tr>@endforeach</tbody></table>
            </div>
        @endif
    </div>
</x-admin.layout>
