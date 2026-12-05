<div wire:poll.15s.visible>
    @if ($items->isEmpty())
        <x-empty-state :text="__('Još nema objavljenih poruka. Budite prvi koji će pozdraviti slušaoce!')" />
    @else
        <ul class="grid gap-3" aria-live="polite">
            @foreach ($items as $item)
                <li wire:key="{{ $item['id'] }}" class="card fade-up p-4">
                    <div class="flex items-start gap-3">
                        <div class="grid h-10 w-10 shrink-0 place-items-center rounded-full font-display text-xl {{ $item['kind'] === 'request' ? 'bg-teal text-black' : 'bg-accent text-black' }}">{{ mb_strtoupper(mb_substr($item['name'], 0, 1)) }}</div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-baseline gap-x-2">
                                <p class="font-semibold text-cream">{{ $item['name'] }}</p>
                                @if ($item['place'])<p class="text-xs text-muted">{{ $item['place'] }}</p>@endif
                                <p class="ml-auto text-[11px] text-muted" title="{{ $item['at']->format('d.m.Y H:i') }}">{{ $item['at']->diffForHumans() }}</p>
                            </div>
                            <p class="panel-label mt-1 !text-[9px] {{ $item['kind'] === 'request' ? '!text-teal' : '!text-accent' }}">
                                {{ match($item['kind']) { 'request' => __('Muzička želja'), 'dedication' => __('Posveta'), 'message' => __('Poruka'), default => __('Pozdrav') } }}
                                @if ($item['to']) · {{ __('za') }} {{ $item['to'] }}@endif
                            </p>
                            @if ($item['song'])<p class="mt-2 text-sm text-cream">♪ {{ $item['song'] }} @if(!empty($item['fulfilled']))<span class="chip ml-1 !py-0 text-[10px] text-teal" data-played>✓ {{ __('Emitovano') }}</span>@endif</p>@endif
                            @if ($item['text'])<p class="mt-2 text-sm leading-6 break-words text-silver">{{ $item['text'] }}</p>@endif
                            <div class="mt-1 flex"><x-report-button :type="str_starts_with($item['id'], 'r') ? 'request' : 'message'" :id="(int) substr($item['id'], 1)" class="ml-auto" /></div>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
        @if ($moreUrl)
            <a href="{{ $moreUrl }}" wire:navigate class="btn btn-ghost mt-4 w-full justify-center">{{ __('Još poruka') }} →</a>
        @elseif ($items->count() >= $limit && $limit < 100)
            <div class="mt-4 text-center"><button type="button" wire:click="loadMore" class="btn btn-ghost px-4 py-2 text-xs">{{ __('Učitaj još') }}</button></div>
        @endif
    @endif
</div>
