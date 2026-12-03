@props(['value' => []])
<div class="sm:col-span-2">
    <p class="a-label">{{ __('Status prevoda') }}</p>
    <div class="grid gap-3 sm:grid-cols-{{ count(locales()) }}">
        @foreach (locales() as $loc)
            <label class="flex items-center gap-2 text-sm"><span class="w-8 font-bold uppercase text-muted">{{ $loc }}</span>
                <select name="translation_status[{{ $loc }}]" class="a-input">
                    @foreach (config('exyu.translation_statuses') as $k => $l)<option value="{{ $k }}" @selected(old('translation_status.'.$loc, $value[$loc] ?? ($loc === config('exyu.default_locale') ? 'published' : 'missing')) === $k)>{{ __((string) ($l)) }}</option>@endforeach
                </select>
            </label>
        @endforeach
    </div>
    <p class="a-help">{{ __('Sadržaj na jeziku koji nije podrazumevani prikazuje se javno tek kada je status „Objavljeno“.') }}</p>
</div>
