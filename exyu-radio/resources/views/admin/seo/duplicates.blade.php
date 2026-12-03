<x-admin.layout title="Duplikati" subtitle="Članci sa vrlo sličnim naslovom ili velikim preklapanjem teksta, i ponovljeni SEO naslovi/opisi. Takve strane se međusobno takmiče u pretrazi.">
    @if ($canRunAi && $pairs->isNotEmpty())
        <x-slot:actions><form method="POST" action="{{ route('admin.seo.assistant.run') }}">@csrf<input type="hidden" name="task" value="duplicates"><button class="a-btn a-btn-ghost">AI procena (do 5 parova)</button></form></x-slot:actions>
    @endif
    <div class="a-card overflow-x-auto">
        <div class="border-b border-line p-4"><h2 class="font-display text-xl text-cream">Slični članci ({{ $pairs->count() }})</h2>
            <p class="text-xs text-muted">Sličnost naslova (normalizovane reči) i preklapanje teksta (nizovi od tri reči). Odluka je uvek urednička: spajanje, preusmerenje ili različit ugao.</p></div>
        <table class="a-table">
            <thead><tr><th>Članak A</th><th>Članak B</th><th class="text-right">Naslov</th><th class="text-right">Tekst</th><th>AI procena</th></tr></thead>
            <tbody>
            @forelse ($pairs as $p)
                @php
                    $s = $ai[$p['a']->id.'-'.$p['b']->id] ?? null;
                @endphp
                <tr>
                    <td><a class="hover:text-accent" href="{{ route('admin.articles.edit', $p['a']) }}">{{ $p['a']->t('title') }}</a><br><span class="text-xs text-muted">{{ $p['a']->published_at?->format('d.m.Y') }}</span></td>
                    <td><a class="hover:text-accent" href="{{ route('admin.articles.edit', $p['b']) }}">{{ $p['b']->t('title') }}</a><br><span class="text-xs text-muted">{{ $p['b']->published_at?->format('d.m.Y') }}</span></td>
                    <td class="text-right">{{ $p['title'] }}%</td><td class="text-right">{{ $p['text'] }}%</td>
                    <td class="max-w-sm text-sm">@if ($s)<span class="badge {{ $s->payload['same_topic'] ? 'badge-orange' : 'badge-green' }}">{{ ['keep_both' => 'Zadržati oba', 'differentiate' => 'Različit ugao', 'merge' => 'Spojiti', 'redirect' => 'Preusmeriti'][$s->payload['recommendation']] }}</span>
                        <span class="text-xs text-muted">{{ $s->payload['explanation'] }}</span>@if ($s->status !== 'pending')<span class="badge badge-gray ml-1">{{ \App\Models\SeoSuggestion::STATUSES[$s->status] }}</span>@endif
                        @else<span class="text-xs text-muted">—</span>@endif</td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-8 text-center text-muted">Nisu pronađeni slični članci.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="a-card mt-5 overflow-x-auto">
        <div class="border-b border-line p-4"><h2 class="font-display text-xl text-cream">Ponovljeni SEO naslovi i opisi ({{ count($meta) }})</h2></div>
        <table class="a-table">
            <thead><tr><th>Polje</th><th>Jezik</th><th>Vrednost</th><th>Koristi</th></tr></thead>
            <tbody>
            @forelse ($meta as $d)
                <tr><td>{{ $d['field'] }}</td><td class="uppercase">{{ $d['locale'] }}</td><td class="max-w-md">{{ $d['value'] }}</td>
                    <td class="text-sm">
                        @foreach ($d['items'] as $it)
                            @php
                                $t = $it instanceof \App\Models\Category ? 'category' : ($it instanceof \App\Models\Article ? 'article' : 'page');
                            @endphp
                            <a class="block hover:text-accent" href="{{ route('admin.seo.edit', [$t, $it->id]) }}?locale={{ $d['locale'] }}">{{ $t === 'category' ? $it->t('name') : $it->t('title') }}</a>
                        @endforeach
                    </td></tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center text-muted">Nema ponovljenih SEO naslova ni opisa.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-admin.layout>
