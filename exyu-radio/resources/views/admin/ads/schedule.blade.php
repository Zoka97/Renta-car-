@php $days = array_map('intval', (array) old('days', $item?->days ?? array_keys($weekdays))); @endphp
<div class="sm:col-span-2 rounded-lg border border-line p-3">
    <p class="a-label">{{ __('Termin prikazivanja') }}</p>
    <div class="flex flex-wrap gap-3 text-sm">
        @foreach ($weekdays as $n => $label)
            <label class="flex items-center gap-1.5"><input type="checkbox" name="days[]" value="{{ $n }}" @checked(in_array($n, $days, true))> {{ __($label) }}</label>
        @endforeach
    </div>
    <div class="mt-3 grid gap-3 sm:grid-cols-2">
        <div><label class="a-label" for="hour_from">{{ __('Od sata (0–23)') }}</label><input id="hour_from" type="number" min="0" max="23" name="hour_from" value="{{ old('hour_from', $item?->hour_from) }}" class="a-input">@error('hour_from')<p class="a-error">{{ $message }}</p>@enderror</div>
        <div><label class="a-label" for="hour_to">{{ __('Do sata (1–24, ne uključuje)') }}</label><input id="hour_to" type="number" min="1" max="24" name="hour_to" value="{{ old('hour_to', $item?->hour_to) }}" class="a-input">@error('hour_to')<p class="a-error">{{ $message }}</p>@enderror</div>
    </div>
    <p class="a-help">{{ __('Prazno = ceo dan. Npr. 22–6 prikazuje reklamu noću. Svi dani označeni = svaki dan. Vreme je vreme sajta.') }}</p>
</div>
