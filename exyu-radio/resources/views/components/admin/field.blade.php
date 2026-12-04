{{--
  Generic admin form field.
  $f: ['name','label','type','options','translatable','help','placeholder','required','multiple','slugFrom','rows','span']
  $value: current value (array per locale for translatable fields)
--}}
@props(['f', 'value' => null])
@php
    $name = $f['name'];
    $type = $f['type'] ?? 'text';
    $label = __($f['label'] ?? $name);
    $tr = $f['translatable'] ?? false;
    $locales = locales();
    $old = old($name, $value);
    $id = 'f_'.str_replace(['.', '[', ']'], '_', $name);
@endphp
<div class="{{ $f['span'] ?? 'sm:col-span-2' }}">
    @if (! in_array($type, ['checkbox']))
        <label class="a-label" for="{{ $id }}{{ $tr ? '_'.$locales[0] : '' }}">{{ __((string) ($label)) }} @if(!empty($f['required']))<span class="text-accent">*</span>@endif</label>
    @endif

    @if ($tr)
        <div x-data="{ l: '{{ $locales[0] }}' }">
            <div class="mb-1.5 flex gap-1">
                @foreach ($locales as $loc)<button type="button" class="tab !py-1 !text-[11px] uppercase" :aria-selected="l === '{{ $loc }}'" @click="l = '{{ $loc }}'">{{ $loc }}</button>@endforeach
            </div>
            @foreach ($locales as $loc)
                @php $v = is_array($old) ? ($old[$loc] ?? '') : ($loc === $locales[0] ? $old : ''); @endphp
                <div x-show="l === '{{ $loc }}'" @if(!$loop->first) x-cloak @endif>
                    @if ($type === 'textarea')
                        <textarea id="{{ $id }}_{{ $loc }}" name="{{ $name }}[{{ $loc }}]" rows="{{ $f['rows'] ?? 3 }}" class="a-input">{{ $v }}</textarea>
                    @elseif ($type === 'richtext')
                        <div x-data="richEditor(@js($v))"><div x-ref="editor"></div><textarea name="{{ $name }}[{{ $loc }}]" x-model="html" class="hidden"></textarea></div>
                    @else
                        <input id="{{ $id }}_{{ $loc }}" type="text" name="{{ $name }}[{{ $loc }}]" value="{{ $v }}" class="a-input" placeholder="{{ __($f['placeholder'] ?? '') }}"
                            @if(!empty($f['slugFrom'])) data-slug-target="{{ $f['slugFrom'] }}" @endif
                            @if(!empty($f['slugSource'])) @input="const t = document.querySelector('[name=\'{{ $f['slugSource'] }}[{{ $loc }}]\']'); if (t && !t.dataset.touched) t.value = exyuSlug($event.target.value)" @endif
                            @if(!empty($f['isSlug'])) @input="$event.target.dataset.touched = 1" @endif>
                    @endif
                </div>
            @endforeach
        </div>
    @else
        @switch($type)
            @case('textarea')
                <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $f['rows'] ?? 4 }}" class="a-input {{ !empty($f['mono']) ? 'font-mono text-xs' : '' }}" placeholder="{{ __($f['placeholder'] ?? '') }}">{{ $old }}</textarea>
                @break
            @case('richtext')
                <div x-data="richEditor(@js($old))"><div x-ref="editor"></div><textarea name="{{ $name }}" x-model="html" class="hidden"></textarea></div>
                @break
            @case('select')
                <select id="{{ $id }}" name="{{ $name }}{{ !empty($f['multiple']) ? '[]' : '' }}" class="a-input" @if(!empty($f['multiple'])) multiple size="{{ min(10, max(4, count($f['options']))) }}" @endif>
                    @if (empty($f['multiple']) && ! array_key_exists('', $f['options'] ?? []) && empty($f['required']))<option value="">—</option>@endif
                    @foreach ($f['options'] ?? [] as $k => $optLabel)
                        <option value="{{ $k }}" @selected(! empty($f['multiple']) ? in_array((string) $k, array_map('strval', (array) $old), true) : (string) $old === (string) $k)>{{ __((string) $optLabel) }}</option>
                    @endforeach
                </select>
                @break
            @case('checkbox')
                <label class="flex items-center gap-3 pt-6 text-sm">
                    <input type="hidden" name="{{ $name }}" value="0">
                    <input id="{{ $id }}" type="checkbox" name="{{ $name }}" value="1" @checked((bool) $old) class="h-4 w-4 accent-[var(--a-accent)]">
                    {{ __((string) ($label)) }}
                </label>
                @break
            @case('media')
                @php $m = $old ? \App\Models\Media::find($old) : null; @endphp
                <div x-data="mediaField(@js($m?->toPickerArray()))" class="flex items-center gap-3">
                    <input type="hidden" name="{{ $name }}" :value="items[0]?.id || ''">
                    <div class="h-20 w-20 shrink-0 overflow-hidden rounded-lg border border-line bg-black/40">
                        <template x-if="items[0] && items[0].thumb"><img :src="items[0].thumb" class="h-full w-full object-cover" alt=""></template>
                        <template x-if="items[0] && !items[0].thumb"><span class="grid h-full place-items-center p-1 text-center text-[10px]" x-text="items[0].name"></span></template>
                    </div>
                    <div class="flex flex-col gap-2">
                        <button type="button" class="a-btn a-btn-ghost a-btn-sm" @click="pick()">{{ __('Izaberi iz Media Library') }}</button>
                        <button type="button" class="a-btn a-btn-danger a-btn-sm" x-show="items.length" @click="remove(0)">{{ __('Ukloni') }}</button>
                    </div>
                </div>
                @break
            @case('media_multiple')
                @php $ms = collect((array) $old)->map(fn ($mid) => \App\Models\Media::find($mid))->filter()->map->toPickerArray()->values(); @endphp
                <div x-data="mediaField(@js($ms), true)">
                    <template x-for="m in items" :key="'h'+m.id"><input type="hidden" name="{{ $name }}[]" :value="m.id"></template>
                    <div x-ref="list" class="grid grid-cols-4 gap-2 sm:grid-cols-6">
                        <template x-for="(m, i) in items" :key="m.id">
                            <div class="m-item group relative aspect-square cursor-move overflow-hidden rounded-lg border border-line bg-black/40">
                                <img :src="m.thumb || m.url" class="h-full w-full object-cover" alt="">
                                <button type="button" @click="remove(i)" class="absolute right-1 top-1 hidden h-6 w-6 rounded bg-black/80 text-xs group-hover:block">✕</button>
                            </div>
                        </template>
                    </div>
                    <button type="button" class="a-btn a-btn-ghost a-btn-sm mt-2" @click="pick()">{{ __('+ Dodaj slike') }}</button>
                </div>
                @break
            @case('color')
                <div class="flex items-center gap-2"><input type="color" value="{{ $old }}" oninput="this.nextElementSibling.value=this.value" class="h-10 w-12 rounded border border-line bg-transparent"><input id="{{ $id }}" type="text" name="{{ $name }}" value="{{ $old }}" class="a-input max-w-40 font-mono" pattern="#[0-9A-Fa-f]{6}"></div>
                @break
            @case('password')
                <input id="{{ $id }}" type="password" name="{{ $name }}" value="" autocomplete="new-password" class="a-input" placeholder="{{ $value ? __('•••••••• (ostavite prazno da zadržite)') : '' }}">
                @break
            @case('datetime')
                <input id="{{ $id }}" type="datetime-local" name="{{ $name }}" value="{{ $old ? \Illuminate\Support\Carbon::parse($old)->format('Y-m-d\TH:i') : '' }}" class="a-input">
                @break
            @case('date')
                <input id="{{ $id }}" type="date" name="{{ $name }}" value="{{ $old ? \Illuminate\Support\Carbon::parse($old)->format('Y-m-d') : '' }}" class="a-input">
                @break
            @default
                <input id="{{ $id }}" type="{{ in_array($type, ['number', 'email', 'url']) ? $type : 'text' }}" name="{{ $name }}" value="{{ $old }}" class="a-input" placeholder="{{ __($f['placeholder'] ?? '') }}" @if(isset($f['min'])) min="{{ $f['min'] }}" @endif @if(isset($f['max'])) max="{{ $f['max'] }}" @endif @if($type==='number') step="{{ $f['step'] ?? 1 }}" @endif>
        @endswitch
    @endif
    @if (!empty($f['help']))<p class="a-help">{{ __($f['help']) }}</p>@endif
    @error($name)<p class="a-error">{{ $message }}</p>@enderror
    @foreach ($locales as $loc)@error($name.'.'.$loc)<p class="a-error">{{ strtoupper($loc) }}: {{ $message }}</p>@enderror @endforeach
</div>
