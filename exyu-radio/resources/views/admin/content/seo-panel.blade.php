{{-- $seo: [locale => values], $titleField, $bodyField (input names used by the analyzer) --}}
<div class="a-card p-5" x-data="{ l: '{{ locales()[0] }}' }">
    <div class="mb-4 flex items-center gap-2">
        <h2 class="font-display text-xl text-cream">{{ __('SEO') }}</h2>
        <div class="ml-auto flex gap-1">@foreach (locales() as $loc)<button type="button" class="tab !py-1 !text-[11px] uppercase" :aria-selected="l === '{{ $loc }}'" @click="l = '{{ $loc }}'">{{ $loc }}</button>@endforeach</div>
    </div>
    @foreach (locales() as $loc)
        @php $s = $seo[$loc] ?? []; @endphp
        <div x-show="l === '{{ $loc }}'" @if (! $loop->first) x-cloak @endif class="space-y-3"
             x-data="{ t: @js(old("seo.$loc.title", $s['title'] ?? '')), d: @js(old("seo.$loc.description", $s['description'] ?? '')), k: @js(old("seo.$loc.focus_keyword", $s['focus_keyword'] ?? '')), tick: 0 }"
             @input.window.debounce.400ms="tick++">
            <div><label class="a-label">{{ __('SEO naslov (prazno = naslov sadržaja)') }}</label><input name="seo[{{ $loc }}][title]" x-model="t" maxlength="255" class="a-input"><p class="a-help" x-text="t.length + ' / 65'"></p></div>
            <div><label class="a-label">{{ __('Meta opis') }}</label><textarea name="seo[{{ $loc }}][description]" x-model="d" rows="3" maxlength="500" class="a-input"></textarea><p class="a-help" x-text="d.length + ' / 160'"></p></div>
            <div><label class="a-label">{{ __('Fokus ključna reč') }}</label><input name="seo[{{ $loc }}][focus_keyword]" x-model="k" maxlength="120" class="a-input"></div>

            {{-- Google preview --}}
            <div class="rounded-lg bg-[#fff] p-3 text-left" x-data>
                <p class="truncate text-[13px] text-[#1a0dab]" x-text="t || (document.querySelector('[name=\'{{ $titleField }}[{{ $loc }}]\']')?.value || '') + ' | {{ setting('site.name', 'EXYU RADIO') }}'"></p>
                <p class="truncate text-[11px] text-[#006621]">{{ url('/'.$loc) }}/…/<span x-text="document.querySelector('[name=\'slug[{{ $loc }}]\']')?.value || ''"></span></p>
                <p class="line-clamp-2 text-[12px] text-[#545454]" x-text="d || @js(__('Opis nije zadat – biće korišćen početak teksta.'))"></p>
            </div>

            <div x-data="seoCheck()" class="space-y-1 text-xs">
                <template x-for="c in (tick, checks(t || document.querySelector('[name=\'{{ $titleField }}[{{ $loc }}]\']')?.value, d, k, document.querySelector('[name=\'slug[{{ $loc }}]\']')?.value, {{ $bodyField ? "document.querySelector('[name=\\'".$bodyField."[".$loc."]\\']')?.value || ''" : 'undefined' }}))">
                    <p class="flex items-start gap-2"><span :class="c[0] ? 'text-emerald-400' : 'text-amber-400'" x-text="c[0] ? '●' : '○'"></span><span x-text="c[1]"></span></p>
                </template>
            </div>

            <details class="rounded-lg border border-line p-3">
                <summary class="cursor-pointer text-xs font-semibold uppercase tracking-wide text-muted">{{ __('Napredno: društvene mreže, canonical, robots') }}</summary>
                <div class="mt-3 space-y-3">
                    <div><label class="a-label">{{ __('Naslov za društvene mreže (Open Graph)') }}</label><input name="seo[{{ $loc }}][og_title]" value="{{ old("seo.$loc.og_title", $s['og_title'] ?? '') }}" class="a-input"></div>
                    <div><label class="a-label">{{ __('Opis za društvene mreže') }}</label><textarea name="seo[{{ $loc }}][og_description]" rows="2" class="a-input">{{ old("seo.$loc.og_description", $s['og_description'] ?? '') }}</textarea></div>
                    <x-admin.field :f="['name' => 'seo['.$loc.'][og_image_media_id]', 'label' => __('Slika za deljenje (1200×630 preporuka)'), 'type' => 'media']" :value="$s['og_image_media_id'] ?? null" />
                    <div><label class="a-label">{{ __('Canonical URL (samo ako je sadržaj preuzet s drugog mesta)') }}</label><input name="seo[{{ $loc }}][canonical_url]" value="{{ old("seo.$loc.canonical_url", $s['canonical_url'] ?? '') }}" class="a-input" placeholder="{{ __('https://') }}"></div>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="seo[{{ $loc }}][robots_index]" value="1" @checked(old("seo.$loc.robots_index", $s['robots_index'] ?? true))> {{ __('Dozvoli indeksiranje (index)') }}</label>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="seo[{{ $loc }}][robots_follow]" value="1" @checked(old("seo.$loc.robots_follow", $s['robots_follow'] ?? true))> {{ __('Prati linkove (follow)') }}</label>
                </div>
            </details>
        </div>
    @endforeach
</div>
