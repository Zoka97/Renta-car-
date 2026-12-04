<x-admin.layout :title="__('AI nacrt #:id: :title', ['id' => $draft->id, 'title' => $draft->title()])">
    @php
        $canReview = auth()->user()->hasPermission('ai.review');
        $open = in_array($draft->status, ['pending_approval', 'needs_sources'], true);
        $isArticle = $draft->type === 'article';
        $fields = $isArticle
            ? ['title' => [__('Naslov'), 'text'], 'subtitle' => [__('Podnaslov'), 'text'], 'excerpt' => [__('Uvod / sažetak'), 'textarea'], 'body_html' => [__('Tekst (HTML)'), 'html'], 'seo_title' => ['SEO naslov', 'text'], 'seo_description' => ['SEO opis', 'textarea'], 'social_post' => [__('Objava za društvene mreže (kopirajte ručno)'), 'textarea']]
            : ['title' => [__('Naslov'), 'text'], 'body' => [__('Tekst zanimljivosti'), 'textarea']];
    @endphp

    <div class="mb-5 flex flex-wrap items-center gap-3 text-sm">
        <span class="badge {{ ['published' => 'badge-green', 'approved' => 'badge-blue', 'rejected' => 'badge-gray', 'needs_sources' => 'badge-red'][$draft->status] ?? 'badge-orange' }}">{{ __((string) (\App\Models\AiDraft::STATUSES[$draft->status] ?? $draft->status)) }}</span>
        <span>{{ __((string) (\App\Models\AiDraft::TYPES[$draft->type] ?? $draft->type)) }}</span>
        <span>{{ __('Pouzdanost:') }} <strong class="{{ $draft->confidence >= 85 ? 'text-green-400' : ($draft->confidence >= 65 ? 'text-orange-300' : 'text-red-400') }}">{{ $draft->confidence }}% ({{ $draft->confidenceLabel() }})</strong></span>
        @if ($draft->topic)<span class="text-muted">{{ __('Tema:') }} {{ $draft->topic->title }}</span>@endif
        @if ($draft->run)<a href="{{ route('admin.ai.runs.show', $draft->run) }}" class="text-accent">{{ __('Istorija razgovora sa modelom →') }}</a>@endif
        @if ($draft->reviewer)<span class="text-muted">{{ __('Pregledao: :name,', ['name' => $draft->reviewer->name]) }} {{ $draft->reviewed_at?->format('d.m.Y H:i') }}</span>@endif
        @if ($draft->published_type && $draft->published && $isArticle)<a href="{{ route('admin.articles.edit', $draft->published_id) }}" class="text-accent">{{ __('Otvori članak u CMS-u →') }}</a>@endif
    </div>

    @if ($draft->status === 'needs_sources')
        <div class="a-card mb-5 border border-red-400/40 p-4 text-sm text-red-200">{{ __('Agent nije pronašao dovoljno nezavisnih izvora za ovaj sadržaj. Pre odobravanja ručno proverite svaku tvrdnju. Bez provere ne objavljujte.') }}</div>
    @endif
    @if ($draft->uncertain)
        <div class="a-card mb-5 border border-orange-400/40 p-4 text-sm"><h3 class="mb-1 font-bold text-orange-300">{{ __('Nepotvrđeno / za proveru') }}</h3><p class="whitespace-pre-line text-muted">{{ $draft->uncertain }}</p></div>
    @endif

    <div class="grid gap-5 xl:grid-cols-3">
        <form method="POST" action="{{ route('admin.ai.drafts.update', $draft) }}" class="a-card p-5 xl:col-span-2" x-data="{ l: 'sr' }">@csrf @method('PUT')
            <div class="mb-4 flex gap-1">@foreach (['sr', 'en'] as $loc)<button type="button" class="tab uppercase" :aria-selected="l === '{{ $loc }}'" @click="l = '{{ $loc }}'">{{ $loc }}</button>@endforeach</div>
            @foreach (['sr', 'en'] as $loc)
                <div x-show="l === '{{ $loc }}'" @if($loc !== 'sr') x-cloak @endif class="space-y-4">
                    @foreach ($fields as $f => [$label, $type])
                        @php $v = $draft->c($loc, $f); $id = "d_{$loc}_{$f}"; @endphp
                        <div>
                            <label class="a-label" for="{{ $id }}">{{ __((string) ($label)) }}</label>
                            @if ($type === 'text')
                                <input id="{{ $id }}" name="content[{{ $loc }}][{{ $f }}]" value="{{ $v }}" class="a-input" @disabled(! $open || ! $canReview)>
                            @elseif ($type === 'html')
                                <details class="mb-2"><summary class="cursor-pointer text-xs text-accent">{{ __('Pregled teksta') }}</summary><div class="prose-admin mt-2 max-w-none rounded bg-black/20 p-4 text-sm">{!! app(\App\Services\HtmlSanitizer::class)->clean($v) !!}</div></details>
                                <textarea id="{{ $id }}" name="content[{{ $loc }}][{{ $f }}]" rows="18" class="a-input font-mono text-xs" @disabled(! $open || ! $canReview)>{{ $v }}</textarea>
                            @else
                                <textarea id="{{ $id }}" name="content[{{ $loc }}][{{ $f }}]" rows="4" class="a-input" @disabled(! $open || ! $canReview)>{{ $v }}</textarea>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endforeach
            @if ($open && $canReview)<button class="a-btn a-btn-ghost mt-4">{{ __('Sačuvaj izmene teksta') }}</button>@endif
        </form>

        <div class="space-y-5">
            @if ($open && $canReview)
                <div class="a-card p-5">
                    <h2 class="mb-3 font-display text-lg text-cream">{{ __('Odluka urednika') }}</h2>
                    <form method="POST" action="{{ route('admin.ai.drafts.approve', $draft) }}" class="space-y-2">@csrf
                        @if ($draft->status === 'needs_sources')
                            <label class="flex items-start gap-2 text-xs"><input type="checkbox" name="confirm_sources" value="1" required class="mt-0.5"> {{ __('Ručno sam proverio/la sve tvrdnje u pouzdanim izvorima.') }}</label>
                        @endif
                        @if ($isArticle)
                            <button class="a-btn a-btn-primary w-full">{{ __('Odobri → napravi nacrt članka') }}</button>
                            @if (auth()->user()->hasPermission('articles.publish'))
                                <button name="publish" value="1" class="a-btn a-btn-ghost w-full" onclick="return window.confirm(@js(__('Odmah objaviti članak na sajtu?')))">{{ __('Odobri i odmah objavi') }}</button>
                            @endif
                        @else
                            <button name="publish" value="1" class="a-btn a-btn-primary w-full">{{ __('Odobri i objavi zanimljivost') }}</button>
                        @endif
                    </form>
                    <form method="POST" action="{{ route('admin.ai.drafts.reject', $draft) }}" class="mt-4 space-y-2">@csrf
                        <input name="note" class="a-input" placeholder="{{ __('Razlog odbijanja (opciono)') }}" maxlength="490">
                        <button class="a-btn a-btn-danger w-full">{{ __('Odbij') }}</button>
                    </form>
                </div>
            @elseif ($draft->review_note)
                <div class="a-card p-4 text-sm text-muted">{{ $draft->review_note }}</div>
            @endif

            <div class="a-card p-5">
                <h2 class="mb-2 font-display text-lg text-cream">{{ __('Izvori (:draft)', ['draft' => count($draft->sources ?? [])]) }}</h2>
                <p class="mb-2 text-xs text-muted">{{ __('Samo adrese koje je web pretraga stvarno vratila. Označeni su oni na koje se tvrdnje oslanjaju.') }}</p>
                <ul class="space-y-2 text-xs">
                    @forelse ($draft->sources ?? [] as $s)
                        <li class="{{ ! empty($s['used']) ? '' : 'opacity-60' }}">{{ ! empty($s['used']) ? '✔' : '○' }}
                            <a href="{{ $s['url'] }}" target="_blank" rel="noopener noreferrer nofollow" class="break-all text-accent">{{ $s['title'] ?: $s['url'] }}</a>
                            <br><span class="break-all text-muted">{{ $s['url'] }}</span></li>
                    @empty
                        <li class="text-red-300">{{ __('Nema izvora.') }}</li>
                    @endforelse
                </ul>
            </div>

            <div class="a-card p-5">
                <h2 class="mb-2 font-display text-lg text-cream">{{ __('Provera tvrdnji') }}</h2>
                <ul class="space-y-2 text-xs">
                    @forelse ($draft->claims ?? [] as $c)
                        <li><span class="{{ $c['verified'] ? 'text-green-400' : 'text-red-400' }}">{{ $c['verified'] ? __('✔ potvrđeno') : __('✘ bez izvora') }}</span> {{ $c['text'] }}
                            @foreach ($c['sources'] ?? [] as $u)<br><span class="break-all text-muted">↳ {{ $u }}</span>@endforeach</li>
                    @empty
                        <li class="text-muted">{{ __('Nema navedenih tvrdnji.') }}</li>
                    @endforelse
                </ul>
            </div>

            @if ($isArticle && $draft->related)
                <div class="a-card p-5 text-xs">
                    <h2 class="mb-2 font-display text-lg text-cream">{{ __('Povezano u arhivi') }}</h2>
                    @foreach (['artists' => __('Izvođači'), 'albums' => __('Albumi'), 'tracks' => __('Pesme')] as $k => $l)
                        @if (! empty($draft->related[$k]))
                            <p class="mt-2 font-bold">{{ __((string) ($l)) }}</p>
                            <ul>@foreach ($draft->related[$k] as $r)<li>{{ $r['name'] ?? (isset($r['artist']) ? $r['artist'].' – '.$r['title'] : ($r['title'] ?? '')) }} {!! $r['id'] ? '<span class="text-green-400">(u arhivi)</span>' : '<span class="text-muted">(nije u arhivi)</span>' !!}</li>@endforeach</ul>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-admin.layout>
