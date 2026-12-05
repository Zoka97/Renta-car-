<x-admin.layout :title="__('Sekcija: ').$typeLabel">
    <x-slot:actions><a href="{{ route('admin.homepage.index') }}" class="a-btn a-btn-ghost">{{ __('← Sve sekcije') }}</a></x-slot:actions>
    <form method="POST" action="{{ route('admin.homepage.update', $section) }}" class="grid max-w-4xl gap-5">
        @csrf @method('PUT')
        <div class="a-card grid gap-4 p-5 sm:grid-cols-2">
            <x-admin.field :f="['name' => 'title', 'label' => __('Naslov sekcije'), 'translatable' => true]" :value="$section->title" />
            <x-admin.field :f="['name' => 'subtitle', 'label' => __('Podnaslov'), 'translatable' => true]" :value="$section->subtitle" />
            @php $boolLabels = ['live' => __('Prikaži LIVE indikator'), 'cover' => __('Prikaži omot albuma'), 'artist' => __('Prikaži naziv izvođača'), 'next' => __('Prikaži sledeću pesmu'), 'vu' => __('Prikaži VU metre'), 'eq' => __('Prikaži audio equalizer'),
                'show_current' => __('Prikaži trenutnu pesmu'), 'show_next' => __('Prikaži sledeću pesmu'), 'show_history' => __('Prikaži istoriju emitovanja'), 'skip_current' => __('Ne prikazuj trenutnu pesmu u istoriji (već je u playeru)'),
                'show_logo' => __('Veliki logo'), 'show_slogan' => __('Slogan'), 'show_live' => 'LIVE oznaka (samo kada server potvrdi da stream radi)', 'show_listeners' => __('Broj slušalaca (ako ga server šalje)'),
                'd1970' => __('Prikaži 70-e'), 'd1980' => __('Prikaži 80-e'), 'd1990' => __('Prikaži 90-e'), 'show_albums' => __('Prikaži albume decenije'),
                'show_artists' => __('Najpopularniji izvođači'), 'show_played' => __('Najviše emitovane pesme'), 'show_voted' => __('Pesme sa najviše glasova'), 'show_form' => __('Prikaži formu direktno u sekciji'),
                'show_deck' => __('Kasetofon (player) pored naslova'), 'show_like' => __('Dugme ♥ za pesmu koja svira (glas za Top listu)'), 'show_share' => __('Dugme „Podeli pesmu“'),
                'song_of_day' => __('Pesma dana'), 'on_this_day' => __('Na današnji dan')];
               $intLabels = ['count' => __('Broj stavki'), 'days' => __('Period (poslednjih N dana)'), 'facts_count' => __('Broj zanimljivosti'), 'history_count' => __('Broj prethodno emitovanih pesama')]; @endphp
            @if (array_search('bool', $options, true) !== false)<p class="a-label sm:col-span-2">{{ __('Elementi sekcije') }}</p>@endif
            @foreach ($options as $key => $kind)
                @php $v = $section->settings[$key] ?? ($kind === 'bool' ? $key !== 'skip_current' : null); @endphp
                @switch($kind)
                    @case('int')<x-admin.field :f="['name' => 'settings['.$key.']', 'label' => $intLabels[$key] ?? __('Broj stavki'), 'type' => 'number', 'span' => '']" :value="$v" />@break
                    @case('bool')<x-admin.field :f="['name' => 'settings['.$key.']', 'label' => $boolLabels[$key] ?? $key, 'type' => 'checkbox']" :value="$v" />@break
                    @case('category')<x-admin.field :f="['name' => 'settings['.$key.']', 'label' => __('Samo iz kategorije'), 'type' => 'select', 'options' => $categories, 'span' => '']" :value="$v" />@break
                    @case('gallery')<x-admin.field :f="['name' => 'settings['.$key.']', 'label' => __('Galerija'), 'type' => 'select', 'options' => $galleries]" :value="$v" />@break
                    @case('placement')<x-admin.field :f="['name' => 'settings['.$key.']', 'label' => __('Reklamna pozicija'), 'type' => 'select', 'options' => $placements, 'required' => true]" :value="$v" />@break
                @endswitch
            @endforeach
            @if ($contentType === 'html')
                <div class="sm:col-span-2" x-data="{ l: '{{ locales()[0] }}' }">
                    <p class="a-label">{{ __('Tekst') }}</p>
                    <div class="mb-1.5 flex gap-1">@foreach (locales() as $loc)<button type="button" class="tab !py-1 !text-[11px] uppercase" :aria-selected="l === '{{ $loc }}'" @click="l = '{{ $loc }}'">{{ $loc }}</button>@endforeach</div>
                    @foreach (locales() as $loc)
                        <div x-show="l === '{{ $loc }}'" @if (! $loop->first) x-cloak @endif x-data="richEditor(@js($section->content[$loc]['html'] ?? ''))"><div x-ref="editor"></div><textarea name="content[{{ $loc }}][html]" x-model="html" class="hidden"></textarea></div>
                    @endforeach
                </div>
            @elseif ($contentType === 'button')
                @foreach (locales() as $loc)
                    <div><label class="a-label">{{ __('Tekst dugmeta (:loc)', ['loc' => strtoupper($loc)]) }}</label><input name="content[{{ $loc }}][label]" value="{{ $section->content[$loc]['label'] ?? '' }}" class="a-input"></div>
                    <div><label class="a-label">{{ __('Link dugmeta (:loc)', ['loc' => strtoupper($loc)]) }}</label><input name="content[{{ $loc }}][url]" value="{{ $section->content[$loc]['url'] ?? '' }}" class="a-input" placeholder="/{{ $loc }}/…"></div>
                @endforeach
            @endif
            <x-admin.field :f="['name' => 'is_active', 'label' => __('Sekcija je uključena (vidljiva na početnoj)'), 'type' => 'checkbox']" :value="$section->is_active" />
        </div>
        @if ($section->type === 'player')<p class="text-sm text-muted">{{ __('Player prikazuje stvarne podatke iz streama (') }}<a class="text-accent" href="{{ route('admin.stream.edit') }}">{{ __('Streaming') }}</a>{{ __('). Tekst pored playera dolazi iz Podešavanja → Opšte (kratak opis).') }}</p>@endif
        @if ($section->type === 'contact')<p class="text-sm text-muted">{{ __('Kontakt podaci i društvene mreže:') }} <a class="text-accent" href="{{ route('admin.settings.edit', 'contact') }}">{{ __('Podešavanja → Kontakt') }}</a>.</p>@endif
        <div><button class="a-btn a-btn-primary">{{ __('Sačuvaj sekciju') }}</button></div>
    </form>
</x-admin.layout>
