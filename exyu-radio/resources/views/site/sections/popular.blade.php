@php
    $data = app(\App\Services\HomeData::class);
    $days = max(1, min(365, (int) $section->setting('days', 30)));
    $n = (int) $section->setting('count', 8);
    $artists = $section->setting('show_artists', true) ? $data->popularArtists($days, $n) : collect();
    $played = $section->setting('show_played', true) ? $data->mostPlayed($days, $n) : collect();
    $voted = $section->setting('show_voted', true) && module_enabled('chart') ? $data->mostVoted($days, $n) : collect();
@endphp
<section class="popular-section container-x py-14">
    <x-section-header :kicker="$section->t('subtitle') ?: __('Poslednjih :days dana', ['days' => $days])" :title="$section->t('title') ?: __('Najpopularniji izvođači i pesme')" />
    @if ($artists->isEmpty() && $played->isEmpty() && $voted->isEmpty())
        <x-empty-state :text="__('Lista se formira automatski iz stvarne istorije emitovanja i glasova slušalaca – još nema dovoljno podataka.')" />
    @else
        <div class="grid gap-6 lg:grid-cols-3">
            @foreach ([[__('Izvođači'), $artists, 'artist'], [__('Najviše emitovano'), $played, 'played'], [__('Najviše glasova'), $voted, 'voted']] as [$label, $rows, $kind])
                @continue($rows->isEmpty())
                <div class="pop-card card min-w-0 p-6">
                    <h3 class="pop-title font-display text-3xl text-cream">{{ $label }}</h3>
                    <ol class="mt-4 space-y-2">
                        @foreach ($rows as $i => $r)
                            <li class="pop-row flex items-center gap-3 text-sm">
                                <span class="pop-rank w-7 shrink-0 font-display text-2xl text-accent">{{ $i + 1 }}</span>
                                <span class="min-w-0 flex-1 truncate">
                                    @if ($kind === 'artist')
                                        @if (module_enabled('archive'))<a href="{{ lroute('artist', ['slug' => $r->artist->slug]) }}" class="text-cream hover:text-accent">{{ $r->artist->name }}</a>@else<span class="text-cream">{{ $r->artist->name }}</span>@endif
                                    @else
                                        <span class="text-cream">{{ $r->track->title }}</span><span class="text-silver"> – {{ $r->track->artist?->name }}</span>
                                    @endif
                                </span>
                                <span class="shrink-0 text-xs text-muted">{{ $kind === 'voted' ? trans_choice('{1} :c glas|[2,4] :c glasa|[5,*] :c glasova', $r->votes, ['c' => $r->votes]) : trans_choice('{1} :c put|[2,*] :c puta', $r->plays, ['c' => $r->plays]) }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endforeach
        </div>
    @endif
</section>
