<x-admin.layout :title="$pageTitle ?? __('Podešavanja teme: ').$theme->name">
    <div class="mb-4 flex flex-wrap items-center gap-3 text-sm">
        <a href="{{ route('admin.themes.index') }}" class="text-accent">{{ __('← Sve teme') }}</a>
        @if ($only !== null)<span class="text-muted">{{ __('Aktivna tema:') }} <strong class="text-cream">{{ $theme->name }}</strong>{{ __('. Prikazana su samo podešavanja ovog odeljka.') }}</span>@endif
    </div>
    @if ($only !== null && empty($schema))
        <p class="a-card empty-state">{{ __('Aktivna tema nema podešavanja u ovom odeljku.') }}</p>
    @endif

    @php
        $presets = $theme->presets();
        $activePreset = $theme->activePreset();
        $palette = $theme->palette();
        $groups = ['colors' => __('Boje'), 'fonts' => __('Fontovi'), 'images' => __('Logo i slike'), 'player' => __('Plejer'), 'effects' => __('Efekti (suptilni)'), 'other' => __('Ostalo')];
        $byGroup = collect($schema)->groupBy(fn ($d) => $d['group'] ?? 'other', true);
    @endphp

    @if ($presets && ($only === null || in_array('colors', $only, true)))
        <section class="mb-8 max-w-6xl" aria-labelledby="palettes">
            <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 id="palettes" class="font-display text-2xl text-cream">{{ __('Palete boja') }}</h2>
                    <p class="text-sm text-muted">{{ __('Promena palete jednim klikom. „Pregledaj“ prikazuje sajt sa paletom samo vama, bez čuvanja. Posle primene možete podesiti svaku boju pojedinačno.') }}</p>
                </div>
                <span class="text-sm text-muted">{{ __('Trenutno:') }} <strong class="text-cream">{{ $activePreset ? $presets[$activePreset]['name'] : __('prilagođena kombinacija') }}</strong></span>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                @foreach ($presets as $key => $p)
                    @php $v = fn ($k) => $p['values'][$k] ?? $theme->value($k); @endphp
                    <div class="a-card flex flex-col overflow-hidden {{ $activePreset === $key ? 'ring-2 ring-accent' : '' }}">
                        {{-- Miniature of the site with this palette (real colours, real contrast). --}}
                        <div class="p-3 text-[11px]" style="background: {{ $v('background') }}; color: {{ $v('text') }}" aria-hidden="true">
                            <div class="mb-2 flex items-center justify-between rounded px-2 py-1" style="background: {{ $v('navy') }}">
                                <span style="color: {{ $v('cream') }}; font-weight: 800">{{ __('EXYU') }}</span>
                                <span class="rounded-full px-2" style="background: {{ $v('accent') }}; color: {{ $v('on_accent') }}; font-weight: 700">{{ __('▶ Uživo') }}</span>
                            </div>
                            <div class="mb-2 h-1.5 rounded-sm" style="background: linear-gradient(180deg, {{ $v('gold') }} 0 25%, {{ $v('accent') }} 25% 50%, {{ $v('red') }} 50% 75%, {{ $v('accent2') }} 75%)"></div>
                            <p style="color: {{ $v('accent2') }}; letter-spacing: .2em; font-size: 9px; font-weight: 700">{{ __('MAGAZIN') }}</p>
                            <p style="color: {{ $v('cream') }}; font-size: 15px; font-weight: 800; line-height: 1.1">{{ __('Muzika generacija') }}</p>
                            <div class="mt-2 grid grid-cols-2 gap-1.5">
                                <div class="rounded p-1.5" style="background: {{ $v('surface') }}"><span style="color: {{ $v('text') }}">{{ __('Članak') }}</span><br><span style="color: {{ $v('muted') }}">12.03.1984</span></div>
                                <div class="rounded p-1.5" style="background: {{ $v('paper') }}; color: {{ $v('ink') }}"><span style="color: {{ $v('red') }}; font-weight: 700">{{ __('1980-e') }}</span><br>{{ __('Papir') }}</div>
                            </div>
                        </div>
                        <div class="flex h-3">@foreach (['background', 'surface', 'navy', 'accent', 'accent2', 'red', 'gold', 'cream'] as $c)<span class="flex-1" style="background: {{ $v($c) }}"></span>@endforeach</div>
                        <div class="flex flex-1 flex-col gap-2 p-4">
                            <h3 class="font-bold text-cream">{{ __($p['name']) }} @if ($activePreset === $key)<span class="badge badge-green ml-1">{{ __('U upotrebi') }}</span>@endif</h3>
                            <p class="text-xs text-muted">{{ __((string) ($p['description'] ?? '')) }}</p>
                            <div class="mt-auto flex flex-wrap gap-2 pt-2">
                                <form method="POST" action="{{ route('admin.themes.presets.preview', [$theme, $key]) }}" target="_blank">@csrf<button class="a-btn a-btn-ghost a-btn-sm">{{ __('Pregledaj') }}</button></form>
                                <form method="POST" action="{{ route('admin.themes.presets.apply', [$theme, $key]) }}">@csrf<button class="a-btn a-btn-primary a-btn-sm" @disabled($activePreset === $key)>{{ __('Primeni') }}</button></form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            @unless ($theme->is_active)
                <p class="mt-3 text-xs text-orange-300">{{ __('Ova tema trenutno nije aktivna: primenjena paleta biće vidljiva posetiocima kada aktivirate temu.') }}</p>
            @endunless
        </section>
    @endif

    <form method="POST" action="{{ route('admin.themes.settings.update', $theme) }}" class="max-w-6xl space-y-6">
        @csrf @method('PUT')
        @foreach ((array) $only as $g)<input type="hidden" name="only[]" value="{{ $g }}">@endforeach
        <p class="text-sm text-muted">{{ __('Podešavanja se čuvaju posebno za svaku temu. Promena ne utiče na posetioce dok tema nije aktivna. Dugme „Sačuvaj i pogledaj“ otvara pregled samo za vas.') }}</p>

        @if ($palette)
            <datalist id="theme-palette">@foreach ($palette as $name => $hex)<option value="{{ strtolower($hex) }}">{{ $name }}</option>@endforeach</datalist>
        @endif

        @foreach ($groups as $g => $gLabel)
            @continue(! $byGroup->has($g))
            <fieldset class="a-card p-5">
                <legend class="px-1 font-display text-xl text-cream">{{ $gLabel }}</legend>
                @if ($g === 'colors' && $palette)
                    <div class="mb-4" x-data="{ target: null }">
                        <p class="mb-2 text-xs text-muted">{{ __('Retro paleta: kliknite polje boje ispod, pa boju iz palete (ili unesite svoju).') }}</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($palette as $name => $hex)
                                <button type="button" class="flex items-center gap-2 rounded border border-white/10 px-2 py-1 text-xs hover:border-accent" title="{{ $name }} {{ $hex }}"
                                        @click="const el = document.querySelector('[data-color-field].is-target') || document.querySelector('[data-color-field]'); if (el) { el.value = '{{ strtolower($hex) }}'; el.dispatchEvent(new Event('input', { bubbles: true })); }">
                                    <span class="h-4 w-4 rounded-sm border border-black/40" style="background: {{ $hex }}"></span>{{ $name }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
                <div class="grid gap-4 {{ $g === 'colors' ? 'sm:grid-cols-2 lg:grid-cols-4' : 'sm:grid-cols-2' }}">
                    @foreach ($byGroup[$g] as $key => $def)
                        @if ($def['type'] === 'color')
                            @php $val = old("settings.$key", $theme->value($key)); @endphp
                            <div>
                                <label class="a-label" for="c_{{ $key }}">{{ __((string) ($def['label'] ?? $key)) }}</label>
                                <div class="flex items-center gap-2">
                                    <input id="c_{{ $key }}" type="color" name="settings[{{ $key }}]" value="{{ strtolower($val) }}" list="theme-palette" data-color-field
                                           class="h-10 w-14 cursor-pointer rounded border border-white/10 bg-transparent"
                                           @focus="document.querySelectorAll('[data-color-field]').forEach(e => e.classList.remove('is-target')); $el.classList.add('is-target')"
                                           @input="$el.nextElementSibling.textContent = $el.value.toUpperCase()">
                                    <code class="text-xs text-muted">{{ strtoupper($val) }}</code>
                                </div>
                            </div>
                        @else
                            @php
                                $type = match ($def['type']) { 'bool' => 'checkbox', default => $def['type'] };
                                $f = ['name' => "settings[$key]", 'label' => $def['label'] ?? $key, 'type' => $type, 'options' => $def['options'] ?? [],
                                      'span' => $def['type'] === 'media' ? '' : '', 'required' => $def['type'] === 'select'];
                            @endphp
                            <x-admin.field :f="$f" :value="$theme->value($key)" />
                        @endif
                    @endforeach
                </div>
            </fieldset>
        @endforeach

        <div class="flex flex-wrap gap-2">
            <button class="a-btn a-btn-primary">{{ __('Sačuvaj') }}</button>
            <button name="preview" value="1" class="a-btn a-btn-ghost" formtarget="_blank">{{ __('Sačuvaj i pogledaj') }}</button>
        </div>
    </form>

    @if ($contrast)
        <section class="a-card mt-8 max-w-6xl p-5" aria-labelledby="contrast">
            <h2 id="contrast" class="mb-1 font-display text-xl text-cream">{{ __('Provera kontrasta i čitljivosti') }}</h2>
            <p class="mb-4 text-xs text-muted">{{ __('Odnos kontrasta po WCAG 2 standardu za sačuvane boje. Minimum 4,5:1 za običan tekst, 7:1 za duži tekst na pozadini i 3:1 za velike elemente.') }}</p>
            <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($contrast as $c)
                    <div class="flex items-center gap-3 rounded border p-2 text-xs {{ $c['ok'] ? 'border-white/10' : 'border-red-400/60' }}">
                        <span class="grid h-9 w-14 shrink-0 place-items-center rounded font-bold" style="background: {{ $c['bg'] }}; color: {{ $c['fg'] }}">{{ __('Aa') }}</span>
                        <span class="flex-1">{{ __((string) ($c['label'])) }}<br><span class="text-muted">{{ number_format($c['ratio'], 2, ',', '') }}{{ __(':1 (min :c:1)', ['c' => rtrim(rtrim(number_format($c['min'], 1, ',', ''), '0'), ',')]) }}</span></span>
                        <span class="badge {{ $c['ok'] ? 'badge-green' : 'badge-red' }}">{{ $c['ok'] ? 'OK' : __('Slabo') }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if ($only === null)
    <form method="POST" action="{{ route('admin.themes.settings.reset', $theme) }}" class="mt-4" data-confirm="{{ __('Vratiti SVA podešavanja ove teme na podrazumevane vrednosti?') }}">@csrf
        <button class="a-btn a-btn-ghost a-btn-sm">{{ __('Vrati podrazumevane vrednosti') }}</button>
    </form>
    @endif
</x-admin.layout>
