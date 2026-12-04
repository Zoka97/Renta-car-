<div>
    @if ($flash)
        <div class="mb-4 rounded-xl border px-4 py-3 text-sm {{ $flashOk ? 'border-teal/40 bg-teal/10 text-teal' : 'border-red-400/30 bg-red-500/10 text-red-300' }}" role="status">{{ $flash }}</div>
    @endif
    <div class="hidden" aria-hidden="true"><input type="text" wire:model="website" tabindex="-1" autocomplete="off"></div>

    @if (! $compact)
        <div class="mb-4 flex gap-2" role="tablist">
            <button type="button" wire:click="$set('period', 'weekly')" class="chip {{ $period === 'weekly' ? 'border-accent bg-accent text-black' : '' }}" role="tab" aria-selected="{{ $period === 'weekly' ? 'true' : 'false' }}">{{ __('Nedeljna lista') }}</button>
            <button type="button" wire:click="$set('period', 'monthly')" class="chip {{ $period === 'monthly' ? 'border-accent bg-accent text-black' : '' }}" role="tab" aria-selected="{{ $period === 'monthly' ? 'true' : 'false' }}">{{ __('Mesečna lista') }}</button>
            <span class="ml-auto flex gap-2" role="group" aria-label="{{ __('Broj mesta') }}">
                @foreach ([20, 50] as $n)<button type="button" wire:click="setSize({{ $n }})" class="chip {{ $limit === $n ? 'border-accent text-accent' : '' }}" aria-pressed="{{ $limit === $n ? 'true' : 'false' }}">Top {{ $n }}</button>@endforeach
            </span>
        </div>
        @if (module_enabled('community'))
            @php $me = auth('listener')->user(); @endphp
            @if (! $me || ! $me->hasVerifiedEmail())
                <p class="mb-4 text-xs text-muted">@if (setting('community.votes_require_account', false)){{ __('Glasanje je dostupno prijavljenim slušaocima sa potvrđenim emailom.') }}@else{{ __('Prijavljeni slušaoci glasaju preko naloga – glasovi ne zavise od deljene IP adrese.') }}@endif
                    <a class="text-accent" href="{{ $me ? lroute('account') : lroute('account.login') }}">{{ $me ? __('Moj nalog') : __('Prijava') }}</a></p>
            @endif
        @endif
    @endif

    @if ($ranking->isEmpty())
        <x-empty-state :text="__('Lista se formira na osnovu vaših glasova. Još nema glasova u ovom periodu.')" />
    @else
        <ol class="grid gap-2">
            @foreach ($ranking as $row)
                <li wire:key="rank-{{ $row->track->id }}" class="card flex items-center gap-4 p-3">
                    <span class="w-10 shrink-0 text-center font-display text-3xl {{ $row->position <= 3 ? 'text-accent' : 'text-silver' }}">{{ $row->position }}</span>
                    <div class="h-12 w-12 shrink-0 overflow-hidden rounded-lg bg-surface-2">
                        @if ($row->track->coverUrl())<img src="{{ $row->track->coverUrl() }}" alt="" loading="lazy" class="h-full w-full object-cover">@endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold text-cream"><x-song-link :track="$row->track" /></p>
                        <p class="truncate text-sm text-muted">{{ $row->track->artist?->name }}</p>
                    </div>
                    <span class="hidden text-xs sm:inline {{ $row->previous === null ? 'text-teal' : ($row->previous > $row->position ? 'text-teal' : ($row->previous < $row->position ? 'text-red-400' : 'text-muted')) }}">
                        @if ($row->previous === null) {{ __('NOVO') }} @elseif ($row->previous > $row->position) ▲ {{ $row->previous - $row->position }} @elseif ($row->previous < $row->position) ▼ {{ $row->position - $row->previous }} @else = @endif
                    </span>
                    @if (setting('chart.show_votes', true))<span class="chip text-xs">{{ $row->votes }} {{ __('gl.') }}</span>@endif
                    <button type="button" wire:click="vote({{ $row->track->id }})" class="key key-accent h-9 px-3 text-xs font-bold" wire:loading.attr="disabled">{{ __('Glasaj') }}</button>
                </li>
            @endforeach
        </ol>
    @endif

    @if (! $compact)
        <div class="mt-10">
            <h3 class="font-display text-3xl text-cream">{{ __('Sve pesme u glasanju') }}</h3>
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Pretraži pesme…') }}" class="form-input mt-4 max-w-md" aria-label="{{ __('Pretraži pesme') }}">
            @if ($candidates->isEmpty())
                <p class="mt-4 text-sm text-muted">{{ __('Trenutno nema pesama u glasanju.') }}</p>
            @else
                <ul class="mt-4 grid gap-2 sm:grid-cols-2">
                    @foreach ($candidates as $t)
                        <li wire:key="cand-{{ $t->id }}" class="flex items-center gap-3 rounded-xl border border-line bg-surface/60 p-3">
                            <div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold text-cream"><x-song-link :track="$t" /></p><p class="truncate text-xs text-muted">{{ $t->artist?->name }}@if($t->release_year) · {{ $t->release_year }}@endif</p></div>
                            <button type="button" wire:click="vote({{ $t->id }})" class="btn btn-ghost px-3 py-1.5 text-xs" wire:loading.attr="disabled">{{ __('Glasaj') }}</button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif
</div>
