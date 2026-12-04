<x-admin.layout :title="'SEO: '.$title">
    <x-slot:actions><a href="{{ route('admin.seo.index') }}" class="a-btn a-btn-ghost">{{ __('← SEO pregled') }}</a></x-slot:actions>
    @if ($tools)
        @php
            $a = $tools['audit'];
            $band = \App\Models\SeoAudit::band($a['score']);
        @endphp
        <div class="mb-6 grid gap-5 xl:grid-cols-2">
            <div class="a-card p-5">
                <div class="mb-3 flex flex-wrap items-center gap-3">
                    <h2 class="font-display text-xl text-cream">{{ __('SEO analiza') }}</h2>
                    <span class="badge {{ ['good' => 'badge-green', 'fair' => 'badge-orange', 'poor' => 'badge-red'][$band] }} text-base">{{ $a['score'] }}/100</span>
                    <span class="text-xs text-muted">{{ $a['word_count'] }} {{ __('reči · :internal_links int. linkova', ['internal_links' => $a['internal_links']]) }}</span>
                    <div class="ml-auto flex gap-1">@foreach (locales() as $l)<a href="?locale={{ __((string) ($l)) }}" class="a-btn {{ $tools['locale'] === $l ? 'a-btn-primary' : 'a-btn-ghost' }} a-btn-sm uppercase">{{ __((string) ($l)) }}</a>@endforeach</div>
                </div>
                @unless ($tools['published'])<p class="mb-2 text-xs text-orange-300">{{ __('Sadržaj nije objavljen – ocena je informativna i ne ulazi u izveštaje.') }}</p>@endunless
                <ul class="space-y-1 text-sm">
                    @forelse ($a['issues'] as $i)
                        <li><span class="badge {{ ['error' => 'badge-red', 'warning' => 'badge-orange', 'info' => 'badge-gray'][$i['level']] }}">{{ __($i['level'] === 'error' ? __('greška') : ($i['level'] === 'warning' ? __('upozorenje') : __('savet'))) }}</span> {{ stored_text($i['message']) }}</li>
                    @empty
                        <li class="text-emerald-400">{{ __('Nema primedbi.') }}</li>
                    @endforelse
                </ul>
                <p class="mt-3 text-xs text-muted">{{ __('Ocena se računa iz trenutnih podataka; posle čuvanja se ponovo računa.') }}</p>
            </div>
            <div class="a-card p-5">
                <h2 class="mb-3 font-display text-xl text-cream">{{ __('Predlozi internih linkova') }}</h2>
                @forelse ($tools['links'] as $l)
                    <div class="mb-2 border-b border-line pb-2 text-sm last:border-0" x-data="{ copied: false }">
                        <span class="badge badge-gray">{{ $l['type'] }}</span> <strong class="text-cream">{{ __((string) ($l['label'])) }}</strong>
                        <button type="button" class="ml-1 text-xs text-accent" @click="navigator.clipboard.writeText(@js($l['url'])); copied = true"><span x-text="copied ? 'kopirano ✓' : 'kopiraj link'"></span></button>
                        <br><span class="break-all text-xs text-muted">{{ $l['url'] }}</span>
                        @if ($l['context'])<br><span class="text-xs italic text-silver">{{ $l['context'] }}</span>@endif
                    </div>
                @empty
                    <p class="text-sm text-muted">{{ __('Tekst ne pominje izvođače, albume ni teme drugih članaka koji već nisu povezani.') }}</p>
                @endforelse
                <p class="mt-2 text-xs text-muted">{{ __('Link dodajete sami u tekstu članka/stranice – ništa se ne menja automatski.') }}</p>
            </div>
        </div>

        @if (module_enabled('ai_seo'))
            <div class="a-card mb-6 p-5">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="font-display text-xl text-cream">{{ __('AI predlog SEO naslova i opisa (:tools)', ['tools' => strtoupper($tools['locale'])]) }}</h2>
                    @if ($tools['canRunAi'])
                        <form method="POST" action="{{ route('admin.seo.assistant.run') }}" class="ml-auto">@csrf
                            <input type="hidden" name="task" value="meta"><input type="hidden" name="type" value="{{ $type }}"><input type="hidden" name="id" value="{{ $item->id }}"><input type="hidden" name="locale" value="{{ $tools['locale'] }}">
                            <button class="a-btn a-btn-ghost a-btn-sm">{{ $tools['suggestion'] ? __('Novi AI predlog') : __('Zatraži AI predlog') }}</button>
                        </form>
                    @endif
                </div>
                @if ($s = $tools['suggestion'])
                    <form method="POST" action="{{ route('admin.seo.assistant.decide', $s) }}" class="mt-3">@csrf
                        <div class="grid gap-3 md:grid-cols-2">
                            <div><label class="a-label" for="ai_t">{{ __('SEO naslov') }}</label><input id="ai_t" name="seo_title" value="{{ $s->payload['seo_title'] }}" maxlength="120" class="a-input"></div>
                            <div><label class="a-label" for="ai_k">{{ __('Ključna reč') }}</label><input id="ai_k" name="focus_keyword" value="{{ $s->payload['focus_keyword'] }}" maxlength="100" class="a-input"></div>
                            <div class="md:col-span-2"><label class="a-label" for="ai_d">{{ __('Meta opis') }}</label><textarea id="ai_d" name="meta_description" rows="2" maxlength="300" class="a-input">{{ $s->payload['meta_description'] }}</textarea></div>
                        </div>
                        @if ($s->payload['recommendations'] ?? [])<ul class="mt-2 list-disc pl-5 text-sm text-silver">@foreach ($s->payload['recommendations'] as $r)<li>{{ $r }}</li>@endforeach</ul>@endif
                        <div class="mt-3 flex gap-2"><button name="action" value="apply" class="a-btn a-btn-primary a-btn-sm">{{ __('Primeni predlog') }}</button><button name="action" value="dismiss" class="a-btn a-btn-ghost a-btn-sm">{{ __('Odbaci') }}</button></div>
                    </form>
                @else
                    <p class="mt-2 text-sm text-muted">{{ $tools['canRunAi'] ? __('Nema predloga na čekanju. AI predlog koristi AI kredite i ide na vaše odobrenje.') : __('AI SEO agent nije dostupan.') }}</p>
                @endif
            </div>
        @endif
    @endif

    <form method="POST" action="{{ route('admin.seo.update', [$type, $item->id]) }}" class="max-w-2xl space-y-4">
        @csrf @method('PUT')
        @foreach (locales() as $loc)<input type="hidden" name="title[{{ $loc }}]" value="{{ $type === 'category' ? $item->t('name', $loc, false) : $item->t('title', $loc, false) }}"><input type="hidden" name="slug[{{ $loc }}]" value="{{ $item->t('slug', $loc, false) }}">@endforeach
        @include('admin.content.seo-panel', ['titleField' => 'title', 'bodyField' => null])
        <button class="a-btn a-btn-primary">{{ __('Sačuvaj SEO') }}</button>
    </form>
</x-admin.layout>
