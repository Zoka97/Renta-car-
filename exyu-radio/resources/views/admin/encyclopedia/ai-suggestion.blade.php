<x-admin.layout :title="__('Predlog za enciklopediju: :name', ['name' => $s->name])">
    @php
        $open = $s->status === 'pending';
        $host = fn ($u) => preg_replace('#^www\.#', '', (string) parse_url($u, PHP_URL_HOST));
        $relBadge = fn ($r) => $r >= 80 ? 'badge-green' : ($r >= 50 ? 'badge-orange' : 'badge-red');
        $show = fn ($v) => is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : (string) $v;
        $entityUrl = $entity ? match ($s->entity_type) { 'artist' => route('admin.artists.edit', $entity), 'album' => route('admin.albums.edit', $entity), 'label' => route('admin.labels.edit', $entity), 'festival' => route('admin.festivals.edit', $entity), default => null } : null;
    @endphp

    <div class="mb-5 flex flex-wrap items-center gap-3 text-sm">
        <a href="{{ route('admin.encyclopedia-ai.index') }}" class="text-accent">{{ __('← AI urednik enciklopedije') }}</a>
        <span class="badge {{ ['pending' => 'badge-orange', 'applied' => 'badge-green'][$s->status] ?? 'badge-gray' }}">{{ __(\App\Models\EncyclopediaSuggestion::STATUSES[$s->status] ?? $s->status) }}</span>
        <span>{{ __(\App\Models\EncyclopediaSuggestion::KINDS[$s->kind] ?? $s->kind) }} · {{ __(\App\Models\EncyclopediaSuggestion::ENTITY_TYPES[$s->entity_type] ?? $s->entity_type) }}</span>
        <span>{{ __('Potvrđenost:') }} <strong>{{ $s->confidence }}%</strong></span>
        @if ($entityUrl)<a href="{{ $entityUrl }}" class="text-accent">{{ __('Otvori odrednicu →') }}</a>@endif
        @if ($s->draft)<a href="{{ route('admin.ai.trivia.show', $s->draft) }}" class="text-accent">{{ __('Iz priče: :t', ['t' => \Illuminate\Support\Str::limit($s->draft->title(), 60)]) }}</a>@endif
        @if ($s->reviewer)<span class="text-muted">{{ __('Pregledao: :name,', ['name' => $s->reviewer->name]) }} {{ $s->reviewed_at?->format('d.m.Y H:i') }}</span>@endif
        @if ($s->review_note)<span class="text-muted">{{ $s->review_note }}</span>@endif
    </div>

    <p class="mb-5 max-w-4xl text-sm text-muted">{{ __('Primenjuje se samo ono što označite. Prazna polja se popunjavaju; postojeći podatak se menja samo ako ga izričito označite u odeljku „Razlike“. Podatak sa manje nezavisnih izvora od zadatog je označen kao nepotvrđen i podrazumevano nije označen.') }}</p>

    @if ($s->kind === 'duplicate')
        <div class="a-card overflow-x-auto">
            <h2 class="p-4 font-display text-2xl text-cream">{{ __('Odrednice sa istim imenom') }}</h2>
            <table class="a-table"><thead><tr><th>ID</th><th>{{ __('Ime') }}</th><th>{{ __('Vrsta') }}</th><th>{{ __('Pesama') }}</th><th>{{ __('Albuma') }}</th><th></th></tr></thead>
                <tbody>@foreach ($related as $a)<tr><td>{{ $a->id }}</td><td class="text-cream">{{ $a->name }}</td><td>{{ $a->kind }}</td><td>{{ $a->tracks_count }}</td><td>{{ $a->albums_count }}</td><td><a href="{{ route('admin.artists.edit', $a) }}" class="a-btn a-btn-ghost a-btn-sm">{{ __('Uredi') }}</a></td></tr>@endforeach</tbody>
            </table>
            <p class="p-4 text-xs text-muted">{{ __('Spajanje se radi ručno (premeštanje pesama i albuma na jednu odrednicu), da se ništa ne izgubi. Kada završite, označite predlog kao pregledan.') }}</p>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.encyclopedia-ai.apply', $s) }}" id="apply-form">@csrf
    @if ($s->kind === 'new_entity')
        <div class="a-card mb-5 p-5">
            <h2 class="font-display text-2xl text-cream">{{ __('Nova odrednica') }}</h2>
            <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                <div><dt class="text-xs text-muted">{{ __('Naziv') }}</dt><dd class="text-cream">{{ $s->name }}</dd></div>
                @if (data_get($s->payload, 'artist'))<div><dt class="text-xs text-muted">{{ __('Izvođač') }}</dt><dd>{{ data_get($s->payload, 'artist') }} @unless (data_get($s->payload, 'artist_id'))<span class="text-orange-300">{{ __('(nije u enciklopediji)') }}</span>@endunless</dd></div>@endif
                @foreach ((array) data_get($s->payload, 'facts', []) as $k => $v)
                    <div><dt class="text-xs text-muted">{{ $k }}</dt><dd>{{ $show($v) }}</dd></div>
                @endforeach
            </dl>
            <p class="mt-3 text-sm">{!! data_get($s->payload, 'verified') ? '<span class="badge badge-green">'.e(__('potvrđeno iz više izvora')).'</span>' : '<span class="badge badge-orange">'.e(__('samo jedan izvor – proverite')).'</span>' !!}</p>
        </div>
    @elseif ($s->kind === 'fill_fields')
        <div class="a-card mb-5 overflow-x-auto">
            <h2 class="p-4 font-display text-2xl text-cream">{{ __('Podaci koji nedostaju') }}</h2>
            <table class="a-table">
                <thead><tr><th class="w-8"></th><th>{{ __('Polje') }}</th><th>{{ __('Predlog') }}</th><th>{{ __('Izvori') }}</th><th>{{ __('Status') }}</th></tr></thead>
                <tbody>
                @forelse ((array) data_get($s->payload, 'facts', []) as $f => $item)
                    <tr>
                        <td><input type="checkbox" name="accept[]" value="fact:{{ $f }}" @checked(in_array('fact:'.$f, $defaultAccept, true)) @disabled(! $open)></td>
                        <td class="text-xs">{{ __($facts[$f][0] ?? $f) }}</td>
                        <td class="max-w-lg whitespace-pre-line text-sm text-cream">{{ $show($item['value']) }}</td>
                        <td class="text-xs">@foreach ((array) $item['sources'] as $u)<a href="{{ $u }}" target="_blank" rel="noopener nofollow" class="block text-accent">{{ $host($u) }}</a>@endforeach</td>
                        <td class="text-xs">@if ($item['verified'])<span class="badge badge-green">{{ __('potvrđeno') }}</span>@else<span class="badge badge-orange">{{ __('nepotvrđeno') }}</span>@endif <span class="badge {{ $relBadge($item['reliability'] ?? 0) }}">{{ $item['reliability'] ?? 0 }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted">{{ __('Nema novih podataka za prazna polja.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($s->conflicts)
            <div class="a-card mb-5 overflow-x-auto border border-orange-400/30">
                <h2 class="p-4 font-display text-2xl text-cream">{{ __('Razlike u odnosu na postojeće podatke') }}</h2>
                <p class="px-4 text-xs text-muted">{{ __('Postojeći podatak ostaje dok ga izričito ne označite. Polja koja je urednik ranije potvrdio ovde se ne nude.') }}</p>
                <table class="a-table">
                    <thead><tr><th class="w-8"></th><th>{{ __('Polje') }}</th><th>{{ __('Sada') }}</th><th>{{ __('Predlog') }}</th><th>{{ __('Izvori') }}</th></tr></thead>
                    <tbody>
                    @foreach ((array) $s->conflicts as $f => $item)
                        <tr>
                            <td><input type="checkbox" name="accept[]" value="conflict:{{ $f }}" @disabled(! $open)></td>
                            <td class="text-xs">{{ __($facts[$f][0] ?? $f) }}</td>
                            <td class="max-w-xs text-sm text-muted">{{ $show($item['current'] ?? '') }}</td>
                            <td class="max-w-xs text-sm text-cream">{{ $show($item['value']) }} @unless ($item['verified'])<span class="badge badge-orange">{{ __('nepotvrđeno') }}</span>@endunless</td>
                            <td class="text-xs">@foreach ((array) $item['sources'] as $u)<a href="{{ $u }}" target="_blank" rel="noopener nofollow" class="block text-accent">{{ $host($u) }}</a>@endforeach</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @foreach (['members' => [__('Članovi (i bivši)'), 'name'], 'albums' => [__('Diskografija'), 'title'], 'top_songs' => [__('Najpoznatije pesme'), 'title'], 'credits' => [__('Autori pesama (kompozitor, tekst, aranžman)'), 'title']] as $list => [$heading, $key])
            @if ($rows = (array) data_get($s->payload, $list, []))
                <div class="a-card mb-5 overflow-x-auto">
                    <h2 class="p-4 font-display text-2xl text-cream">{{ $heading }}</h2>
                    <table class="a-table">
                        <tbody>
                        @foreach ($rows as $i => $row)
                            <tr>
                                <td class="w-8"><input type="checkbox" name="accept[]" value="{{ $list }}:{{ $i }}" @checked(in_array($list.':'.$i, $defaultAccept, true)) @disabled(! $open)></td>
                                <td class="text-sm text-cream">{{ $row[$key] }}</td>
                                <td class="text-xs text-muted">{{ collect([$row['role'] ?? null, isset($row['from_year']) || isset($row['to_year']) ? trim(($row['from_year'] ?? '?').'–'.($row['to_year'] ?? ''), '–') : null, $row['year'] ?? null, $row['label'] ?? null, $row['format'] ?? null,
                                    isset($row['composer']) ? __('muzika: :n', ['n' => $row['composer']]) : null, isset($row['lyricist']) ? __('tekst: :n', ['n' => $row['lyricist']]) : null, isset($row['arranger']) ? __('aranžman: :n', ['n' => $row['arranger']]) : null])->filter()->implode(' · ') }}</td>
                                <td class="text-xs">@foreach ((array) $row['sources'] as $u)<a href="{{ $u }}" target="_blank" rel="noopener nofollow" class="block text-accent">{{ $host($u) }}</a>@endforeach</td>
                                <td class="text-xs">@if ($row['verified'])<span class="badge badge-green">{{ __('potvrđeno') }}</span>@else<span class="badge badge-orange">{{ __('nepotvrđeno') }}</span>@endif</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endforeach

        @if ($u = (array) data_get($s->payload, 'uncertain', []))
            <div class="a-card mb-5 p-5 text-sm"><h3 class="mb-1 font-bold text-orange-300">{{ __('Nepotvrđeno / za proveru') }}</h3><ul class="list-disc pl-5 text-muted">@foreach ($u as $x)<li>{{ $x }}</li>@endforeach</ul></div>
        @endif
    @endif
    </form>

    <div class="grid gap-5 lg:grid-cols-3">
        <div class="a-card p-5 lg:col-span-2">
            <h2 class="font-display text-xl text-cream">{{ __('Svi izvori') }}</h2>
            <ul class="mt-2 space-y-1 text-xs">@forelse ((array) $s->sources as $src)<li><span class="badge {{ $relBadge($src['reliability'] ?? 0) }}">{{ $src['reliability'] ?? 0 }}</span> <a href="{{ $src['url'] }}" target="_blank" rel="noopener nofollow" class="text-accent">{{ ($src['title'] ?? '') ?: $host($src['url']) }}</a> <span class="text-muted">{{ $host($src['url']) }}</span></li>@empty<li class="text-muted">—</li>@endforelse</ul>
            @if ($s->applied)
                <h3 class="stat-label mt-4">{{ __('Upisano u enciklopediju') }}</h3>
                <pre class="mt-1 whitespace-pre-wrap text-xs text-muted">{{ json_encode($s->applied, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>
            @endif
        </div>
        <div class="a-card space-y-3 p-5">
            <h2 class="font-display text-xl text-cream">{{ __('Odluka') }}</h2>
            @if (! $open)
                <p class="text-sm text-muted">{{ __('Predlog je već obrađen.') }}</p>
            @else
                <button form="apply-form" class="a-btn a-btn-primary w-full" onclick="return window.confirm(@js(__('Upisati označeno u enciklopediju?')))">{{ $s->kind === 'duplicate' ? __('Označi kao pregledano') : ($s->kind === 'new_entity' ? __('Dodaj u enciklopediju') : __('Primeni označeno')) }}</button>
                <form method="POST" action="{{ route('admin.encyclopedia-ai.reject', $s) }}" class="space-y-2 border-t border-line pt-3">@csrf
                    <input name="note" class="a-input" placeholder="{{ __('Razlog (opciono)') }}">
                    <button class="a-btn a-btn-danger w-full">{{ __('Odbij') }}</button>
                </form>
            @endif
        </div>
    </div>
</x-admin.layout>
