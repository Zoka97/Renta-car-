<x-admin.layout :title="__('Nedeljni raspored')" :subtitle="__('Koji satni šablon važi u kom satu. Sati bez šablona se ne generišu (prijavljuju se u izveštaju).')">
    @if ($clocks->isEmpty())
        <div class="a-card a-card-pad text-sm text-muted">{{ __('Nema satnih šablona.') }} <a class="text-accent" href="{{ route('admin.rotation-clocks.create') }}">{{ __('Napravite šablon') }}</a>{{ __(', pa ga rasporedite po satima.') }}</div>
    @else
        @php $days = [1 => __('Pon'), 2 => __('Uto'), 3 => __('Sre'), 4 => __('Čet'), 5 => __('Pet'), 6 => __('Sub'), 7 => __('Ned')]; @endphp
        <form method="POST" action="{{ route('admin.automation.schedule.save') }}" x-data="{ brush: '{{ $clocks->first()->id }}', paint(e) { e.target.value = this.brush; e.target.dispatchEvent(new Event('change')) } }">
            @csrf @method('PUT')
            <div class="a-card a-card-pad mb-4 flex flex-wrap items-end gap-3 text-sm">
                <div><label class="a-label" for="brush">{{ __('Brzo popunjavanje: izaberite šablon pa kliknite') }} <em>{{ __('Popuni') }}</em> {{ __('na danu ili satu') }}</label>
                    <select id="brush" x-model="brush" class="a-input max-w-xs"><option value="">{{ __('— bez šablona —') }}</option>@foreach ($clocks as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                <button type="button" class="a-btn a-btn-ghost" @click="$root.querySelectorAll('select[data-cell]').forEach(s => s.value = brush)">{{ __('Popuni celu nedelju') }}</button>
                <button class="a-btn a-btn-primary ml-auto">{{ __('Sačuvaj raspored') }}</button>
            </div>
            <div class="a-card overflow-x-auto">
                <table class="w-full min-w-[900px] text-xs">
                    <thead><tr><th class="p-2 text-left text-muted">{{ __('Sat') }}</th>@foreach ($days as $d => $l)<th class="p-2 text-left">{{ __((string) ($l)) }} <button type="button" class="ml-1 text-accent" @click="$root.querySelectorAll('select[data-day=\'{{ $d }}\']').forEach(s => s.value = brush)">{{ __('Popuni') }}</button></th>@endforeach</tr></thead>
                    <tbody>
                        @for ($h = 0; $h < 24; $h++)
                            <tr class="border-t border-line">
                                <td class="whitespace-nowrap p-1.5 text-muted">{{ sprintf('%02d:00', $h) }} <button type="button" class="text-accent" @click="$root.querySelectorAll('select[data-hour=\'{{ $h }}\']').forEach(s => s.value = brush)" title="{{ __('Popuni ovaj sat u svim danima') }}">→</button></td>
                                @foreach ($days as $d => $l)
                                    <td class="p-1"><select name="grid[{{ $d }}][{{ $h }}]" data-cell data-day="{{ $d }}" data-hour="{{ $h }}" class="a-input !px-1.5 !py-1 !text-xs" aria-label="{{ __((string) ($l)) }} {{ $h }}:00">
                                        <option value="">—</option>@foreach ($clocks as $c)<option value="{{ $c->id }}" @selected(($grid[$d.'-'.$h] ?? null) == $c->id)>{{ $c->name }}</option>@endforeach
                                    </select></td>
                                @endforeach
                            </tr>
                        @endfor
                    </tbody>
                </table>
            </div>
        </form>
    @endif
</x-admin.layout>
