<x-admin.layout :title="__('Zanimljivost: :title', ['title' => $draft->title()])">
    @php
        $open = in_array($draft->status, ['pending_approval', 'needs_sources'], true);
        $canReview = auth()->user()->hasPermission('ai.review');
        $canPublish = auth()->user()->hasPermission('articles.publish');
        $q = $draft->qualityState();
        $badge = ['pass' => 'badge-green', 'warn' => 'badge-orange', 'fail' => 'badge-red'];
        $label = ['pass' => __('Prošlo'), 'warn' => __('Upozorenje'), 'fail' => __('Nije prošlo')];
        $fc = (array) data_get($draft->quality, 'fact_check', []);
        $fcByText = collect((array) ($fc['claims'] ?? []))->keyBy('text');
        $seo = (array) $draft->seo;
    @endphp

    <div class="mb-5 flex flex-wrap items-center gap-3 text-sm">
        <a href="{{ route('admin.ai.trivia.index') }}" class="text-accent">{{ __('← Ex-Yu Muzičke Zanimljivosti') }}</a>
        <span class="badge {{ ['published' => 'badge-green', 'rejected' => 'badge-gray', 'needs_sources' => 'badge-red'][$draft->status] ?? 'badge-orange' }}">{{ __((string) (\App\Models\AiDraft::STATUSES[$draft->status] ?? $draft->status)) }}</span>
        <span>{{ __(config('exyu_ai.trivia_topics')[$draft->category] ?? (string) $draft->category) }}</span>
        <span>{{ __('Pouzdanost:') }} <strong class="{{ $draft->confidence >= 85 ? 'text-green-400' : ($draft->confidence >= 65 ? 'text-orange-300' : 'text-red-400') }}">{{ $draft->confidence }}%</strong></span>
        @if ($draft->run)<a href="{{ route('admin.ai.runs.show', $draft->run) }}" class="text-accent">{{ __('Istorija razgovora sa modelom →') }}</a>@endif
        @if ($draft->reviewer)<span class="text-muted">{{ __('Pregledao: :name,', ['name' => $draft->reviewer->name]) }} {{ $draft->reviewed_at?->format('d.m.Y H:i') }}</span>@endif
        @if ($draft->review_note)<span class="text-muted">{{ stored_text($draft->review_note) }}</span>@endif
    </div>

    @if (! $article)
        <div class="a-card mb-5 border border-red-400/40 p-4 text-sm text-red-200">{{ __('Članak u CMS-u ne postoji (obrisan je).') }}</div>
    @endif

    <div class="grid gap-5 xl:grid-cols-3">
        <div class="space-y-5 xl:col-span-2">
            <div class="a-card p-5" data-quality="{{ $q ?? 'none' }}">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="font-display text-2xl text-cream">{{ __('Kontrola kvaliteta') }}</h2>
                    @if ($q)<span class="badge {{ $badge[$q] }}">{{ $label[$q] }}</span>@endif
                    @if ($draft->checked_at)<span class="text-xs text-muted">{{ __('Provereno :t', ['t' => $draft->checked_at->format('d.m.Y H:i')]) }}</span>@endif
                    @if ($open && $canReview && $article)
                        <form method="POST" action="{{ route('admin.ai.trivia.check', $draft) }}" class="ml-auto">@csrf<button class="a-btn a-btn-ghost a-btn-sm">{{ __('Proveri ponovo') }}</button></form>
                    @endif
                </div>
                <p class="mt-1 text-xs text-muted">{{ __('Provera se radi na članku kakav je sada u CMS-u, pa obuhvata i izmene urednika.') }}</p>
                <ul class="mt-4 divide-y divide-line">
                    @foreach ((array) data_get($draft->quality, 'checks', []) as $chk)
                        <li class="flex gap-3 py-2.5 text-sm">
                            <span class="badge {{ $badge[$chk['state']] ?? 'badge-gray' }} h-fit w-28 justify-center">{{ $label[$chk['state']] ?? $chk['state'] }}</span>
                            <div><p class="text-cream">{{ __($checks[$chk['key']] ?? $chk['key']) }}</p>
                                @foreach ((array) $chk['details'] as $d)<p class="text-xs text-muted">{{ __($d['t'] ?? '', (array) ($d['p'] ?? [])) }}</p>@endforeach
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="a-card p-5" x-data="{ l: 'sr' }">
                <div class="mb-4 flex flex-wrap items-center gap-2">
                    <h2 class="mr-auto font-display text-2xl text-cream">{{ __('Tekst') }}</h2>
                    @foreach (['sr', 'en'] as $loc)<button type="button" class="tab uppercase" :aria-selected="l === '{{ $loc }}'" @click="l = '{{ $loc }}'">{{ $loc }}</button>@endforeach
                    @if ($article && ! $article->trashed())<a href="{{ route('admin.articles.edit', $article) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Izmeni u CMS-u') }}</a>@endif
                </div>
                @foreach (['sr', 'en'] as $loc)
                    <div x-show="l === '{{ $loc }}'" @if ($loc !== 'sr') x-cloak @endif>
                        @if ($article)
                            <h3 class="text-xl text-cream">{{ $article->t('title', $loc, false) }}</h3>
                            <p class="mb-3 text-sm text-muted">{{ $article->t('excerpt', $loc, false) }}</p>
                            <div class="prose-admin max-w-none rounded bg-black/20 p-4 text-sm">{!! app(\App\Services\HtmlSanitizer::class)->clean((string) $article->t('body', $loc, false)) !!}</div>
                        @else
                            <div class="prose-admin max-w-none rounded bg-black/20 p-4 text-sm">{!! app(\App\Services\HtmlSanitizer::class)->clean($draft->c($loc, 'body_html')) !!}</div>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="a-card overflow-x-auto">
                <h2 class="p-4 font-display text-2xl text-cream">{{ __('Činjenice i izvori') }}</h2>
                <table class="a-table">
                    <thead><tr><th>{{ __('Tvrdnja') }}</th><th>{{ __('Izvor') }}</th><th>{{ __('Druga provera') }}</th></tr></thead>
                    <tbody>
                    @foreach ((array) $draft->claims as $cl)
                        @php $chk = $fcByText[$cl['text']] ?? null; @endphp
                        <tr>
                            <td class="max-w-md text-sm">{{ $cl['text'] }}</td>
                            <td class="text-xs">@forelse ($cl['sources'] as $u)<a href="{{ $u }}" target="_blank" rel="noopener nofollow" class="block text-accent">{{ parse_url($u, PHP_URL_HOST) }}</a>@empty<span class="text-red-300">{{ __('nema potvrđenog izvora') }}</span>@endforelse</td>
                            <td class="text-xs">@if ($chk)<span class="badge {{ ['confirmed' => 'badge-green', 'contradicted' => 'badge-red'][$chk['status']] ?? 'badge-orange' }}">{{ ['confirmed' => __('potvrđeno'), 'contradicted' => __('osporeno'), 'unclear' => __('nejasno')][$chk['status']] ?? $chk['status'] }}</span>@if ($chk['note'])<p class="mt-1 text-muted">{{ $chk['note'] }}</p>@endif @else<span class="text-muted">—</span>@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                @if ($draft->uncertain)
                    <div class="border-t border-line p-4 text-sm"><h3 class="mb-1 font-bold text-orange-300">{{ __('Nepotvrđeno / za proveru') }}</h3><p class="whitespace-pre-line text-muted">{{ $draft->uncertain }}</p></div>
                @endif
                <div class="border-t border-line p-4">
                    <h3 class="mb-2 text-sm font-bold text-cream">{{ __('Svi izvori koje je vratila pretraga') }}</h3>
                    <ul class="space-y-1 text-xs">@foreach ((array) $draft->sources as $s)<li><span class="badge {{ ! empty($s['used']) ? 'badge-green' : 'badge-gray' }}">{{ ! empty($s['used']) ? __('korišćen') : __('nije korišćen') }}</span> <a href="{{ $s['url'] }}" target="_blank" rel="noopener nofollow" class="text-accent">{{ $s['title'] ?: $s['url'] }}</a> <span class="text-muted">{{ parse_url($s['url'], PHP_URL_HOST) }}</span></li>@endforeach</ul>
                </div>
            </div>
        </div>

        <div class="space-y-5">
            <div class="a-card space-y-3 p-5">
                <h2 class="font-display text-2xl text-cream">{{ __('Odluka') }}</h2>
                @if (! $open)
                    <p class="text-sm text-muted">{{ __('Članak je već obrađen.') }} @if ($article && $article->status === 'published')<a href="{{ $article->url('sr') }}" target="_blank" class="text-accent">{{ __('Otvori na sajtu →') }}</a>@endif</p>
                @elseif (! $canReview)
                    <p class="text-sm text-muted">{{ __('Potrebna je dozvola za pregled AI sadržaja.') }}</p>
                @else
                    @if ($canPublish && $article)
                        <form method="POST" action="{{ route('admin.ai.trivia.approve', $draft) }}" class="space-y-2" onsubmit="return window.confirm(@js(__('Objaviti članak na sajtu?')))">@csrf
                            @if ($q === 'fail')<label class="flex items-start gap-2 text-sm text-orange-300"><input type="checkbox" name="override" value="1" class="mt-1" required> {{ __('Proverio/la sam nedostatke i objavljujem uprkos kontroli kvaliteta.') }}</label>@endif
                            <button class="a-btn a-btn-primary w-full">{{ __('Odobri i objavi') }}</button>
                        </form>
                    @elseif (! $canPublish)
                        <p class="text-sm text-muted">{{ __('Za objavljivanje je potrebna dozvola za objavu članaka. Članak ostaje nacrt.') }}</p>
                    @endif
                    <form method="POST" action="{{ route('admin.ai.trivia.reject', $draft) }}" class="space-y-2 border-t border-line pt-3" onsubmit="return window.confirm(@js(__('Odbiti članak? Nacrt se premešta u otpad (može se vratiti).')))">@csrf
                        <input name="note" class="a-input" placeholder="{{ __('Razlog (opciono)') }}">
                        <button class="a-btn a-btn-danger w-full">{{ __('Odbij') }}</button>
                    </form>
                @endif
            </div>

            <div class="a-card space-y-2 p-5 text-sm">
                <h2 class="font-display text-2xl text-cream">{{ __('SEO') }}</h2>
                @foreach (['sr', 'en'] as $loc)
                    @php $s = $article?->seo->firstWhere('locale', $loc); @endphp
                    <div class="rounded-lg border border-line p-3">
                        <p class="text-xs font-bold uppercase text-muted">{{ $loc }}</p>
                        <p class="text-cream">{{ $s?->title ?: $draft->c($loc, 'seo_title') }}</p>
                        <p class="text-xs text-muted">{{ $s?->description ?: $draft->c($loc, 'seo_description') }}</p>
                        <p class="mt-1 text-xs">{{ __('Slug:') }} <code>{{ $article?->t('slug', $loc, false) ?: ($seo[$loc]['slug'] ?? '') }}</code></p>
                        <p class="text-xs">{{ __('Ključne reči:') }} {{ implode(', ', (array) ($seo[$loc]['keywords'] ?? [])) ?: '—' }}</p>
                        <p class="text-xs">{{ __('Alt tekst fotografije:') }} {{ ($seo[$loc]['image_alt'] ?? '') ?: '—' }}</p>
                    </div>
                @endforeach
                <p>{{ __('Kategorija:') }} {{ $article?->categories->map(fn ($c) => $c->t('name'))->implode(', ') ?: (($seo['category_name'] ?? '') ?: '—') }}</p>
                <p>{{ __('Interni linkovi:') }}
                    @forelse (\App\Models\Article::whereIn('id', (array) ($seo['internal_links'] ?? []))->get() as $l)<a href="{{ route('admin.articles.edit', $l) }}" class="block text-accent">{{ $l->t('title') }}</a>@empty — @endforelse
                </p>
            </div>

            @include('admin.ai._photos', ['seo' => $seo])

            <div class="a-card space-y-2 p-5 text-sm" data-videos="{{ $videos->count() }}">
                <h2 class="font-display text-2xl text-cream">{{ __('Video') }}</h2>
                @forelse ($videos as $v)
                    <div class="rounded-lg border border-line p-3">
                        <a href="{{ $v->url }}" target="_blank" rel="noopener nofollow" class="text-accent">{{ $v->title }}</a>
                        <p class="text-xs text-muted">{{ $v->channel }} · {{ $v->is_official ? __('zvanični kanal – ugrađen u tekst') : __('nije zvanični kanal – nije ugrađen') }} · {{ __('provereno :t', ['t' => $v->checked_at?->format('d.m.Y H:i')]) }}</p>
                    </div>
                @empty
                    <p class="text-muted">{{ __('Bez video snimka (nije pronađen zvaničan snimak koji se sme ugraditi).') }}</p>
                @endforelse
                @foreach ((array) ($seo['videos'] ?? []) as $pv)
                    @unless ($pv['available'] && ($pv['relevant'] ?? true))<p class="text-xs text-muted">{{ __('Odbačen predlog:') }} {{ $pv['url'] }} – {{ ! $pv['available'] ? __('ne postoji ili ne dozvoljava ugrađivanje') : __('naslov ne pominje izvođača') }}</p>@endunless
                @endforeach
            </div>

            <div class="a-card space-y-2 p-5 text-sm">
                <h2 class="font-display text-2xl text-cream">{{ __('Fotografije samo kao link') }}</h2>
                <p class="text-xs text-muted">{{ __('Prava korišćenja nisu jasna ili licenca ne dozvoljava objavu – fajl NIJE preuzet. Za korišćenje zatražite dozvolu od autora.') }}</p>
                @forelse ($references as $r)
                    <div class="rounded-lg border border-line p-3">
                        <a href="{{ $r->page_url }}" target="_blank" rel="noopener nofollow" class="text-accent">{{ $r->title ?: $r->page_url }}</a>
                        <p class="text-xs text-muted">{{ $r->source }} · {{ $r->author ?: __('autor nepoznat') }} · {{ $r->license ?: __('licenca nije navedena') }} · {{ __(\App\Models\MediaReference::RIGHTS[$r->rights] ?? $r->rights) }}</p>
                        @if ($r->subject)<p class="text-xs text-muted">{{ __('Za:') }} {{ $r->subject }}</p>@endif
                    </div>
                @empty
                    <p class="text-muted">—</p>
                @endforelse
            </div>

            <div class="a-card space-y-2 p-5 text-sm">
                <h2 class="font-display text-2xl text-cream">{{ __('Enciklopedija') }}</h2>
                <p class="text-xs font-bold uppercase text-muted">{{ __('Povezani profili') }}</p>
                @forelse ($linkedArtists->concat($linkedAlbums) as $e)
                    <a href="{{ $e instanceof \App\Models\Artist ? route('admin.artists.edit', $e) : route('admin.albums.edit', $e) }}" class="block text-accent">{{ $e->name ?? $e->title }}</a>
                @empty
                    <p class="text-muted">—</p>
                @endforelse
                <p class="mt-2 text-xs font-bold uppercase text-muted">{{ __('Predlozi novih odrednica') }}</p>
                @forelse ($suggestions as $sg)
                    <a href="{{ route('admin.encyclopedia-ai.show', $sg) }}" class="block text-accent">{{ $sg->name }} <span class="text-xs text-muted">({{ __(\App\Models\EncyclopediaSuggestion::STATUSES[$sg->status] ?? $sg->status) }})</span></a>
                @empty
                    <p class="text-muted">—</p>
                @endforelse
            </div>
        </div>
    </div>
</x-admin.layout>
