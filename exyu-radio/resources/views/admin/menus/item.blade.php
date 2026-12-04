<div class="grid gap-3 lg:grid-cols-[1fr_1fr_1.2fr_auto]">
    <div class="space-y-2">
        @foreach (locales() as $loc)
            <div class="flex items-center gap-2"><span class="w-6 text-[11px] font-bold uppercase text-muted">{{ $loc }}</span><input class="a-input !py-1.5" x-model="{{ $it }}.label.{{ $loc }}" placeholder="{{ __('Naziv u meniju') }}"></div>
        @endforeach
    </div>
    <div>
        <select class="a-input !py-1.5" x-model="{{ $it }}.type" @change="{{ $it }}.target = ''">
            @foreach ($types as $k => $l)<option value="{{ $k }}">{{ __((string) ($l)) }}</option>@endforeach
        </select>
        <label class="mt-2 flex items-center gap-2 text-xs text-muted"><input type="checkbox" x-model="{{ $it }}.new_tab"> {{ __('Otvori u novom tabu') }}</label>
        <label class="mt-1 flex items-center gap-2 text-xs text-muted"><input type="checkbox" x-model="{{ $it }}.is_active"> {{ __('Aktivna') }}</label>
    </div>
    <div>
        <select class="a-input !py-1.5" x-show="{{ $it }}.type === 'route'" x-model="{{ $it }}.target">@foreach ($routes as $k => $l)<option value="{{ $k }}">{{ __((string) ($l)) }}</option>@endforeach</select>
        <select class="a-input !py-1.5" x-show="{{ $it }}.type === 'page'" x-model="{{ $it }}.target"><option value="">{{ __('— stranica —') }}</option>@foreach ($pages as $k => $l)<option value="{{ $k }}">{{ __((string) ($l)) }}</option>@endforeach</select>
        <select class="a-input !py-1.5" x-show="{{ $it }}.type === 'category'" x-model="{{ $it }}.target"><option value="">{{ __('— kategorija —') }}</option>@foreach ($categories as $k => $l)<option value="{{ $k }}">{{ __((string) ($l)) }}</option>@endforeach</select>
        <select class="a-input !py-1.5" x-show="{{ $it }}.type === 'article'" x-model="{{ $it }}.target"><option value="">{{ __('— članak —') }}</option>@foreach ($articles as $k => $l)<option value="{{ $k }}">{{ __((string) ($l)) }}</option>@endforeach</select>
        <div x-show="{{ $it }}.type === 'url'" class="space-y-2">
            @foreach (locales() as $loc)
                <div class="flex items-center gap-2"><span class="w-6 text-[11px] font-bold uppercase text-muted">{{ $loc }}</span><input class="a-input !py-1.5" x-model="{{ $it }}.url.{{ $loc }}" placeholder="{{ __('https://… ili /:loc/…', ['loc' => $loc]) }}"></div>
            @endforeach
        </div>
    </div>
    <div class="flex flex-wrap items-start gap-1 lg:flex-col">
        <div class="flex gap-1">
            <button type="button" class="a-btn a-btn-ghost a-btn-sm" title="{{ __('Gore') }}" @click="up({{ $list }}, {{ $idx }})">↑</button>
            <button type="button" class="a-btn a-btn-ghost a-btn-sm" title="{{ __('Dole') }}" @click="down({{ $list }}, {{ $idx }})">↓</button>
            <button type="button" class="a-btn a-btn-danger a-btn-sm" title="{{ __('Ukloni') }}" @click="remove({{ $list }}, {{ $idx }})">✕</button>
        </div>
        @if (! $child)
            <div class="flex gap-1">
                <button type="button" class="a-btn a-btn-ghost a-btn-sm" title="{{ __('Dodaj podstavku') }}" @click="addChild({{ $idx }})">{{ __('+ pod') }}</button>
                <button type="button" class="a-btn a-btn-ghost a-btn-sm" title="{{ __('Uvuci pod prethodnu stavku') }}" x-show="{{ $idx }} > 0" @click="indent({{ $idx }})">→</button>
            </div>
        @else
            <button type="button" class="a-btn a-btn-ghost a-btn-sm" title="{{ __('Izvuci na prvi nivo') }}" @click="outdent(i, ci)">←</button>
        @endif
    </div>
</div>
