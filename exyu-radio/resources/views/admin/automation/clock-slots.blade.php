@php $current = old('slots', $item?->slots ?? []); @endphp
<div class="sm:col-span-2" x-data="{ mode: @js(old('mode', $item?->mode ?? 'slots')), slots: @js(array_map('intval', (array) $current)), cats: @js($categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'color' => $c->color])->values()), add: '' ,
        name(id) { return (this.cats.find(c => c.id === id) || {}).name || '?' }, color(id) { return (this.cats.find(c => c.id === id) || {}).color || '#888' },
        move(i, d) { const j = i + d; if (j < 0 || j >= this.slots.length) return; [this.slots[i], this.slots[j]] = [this.slots[j], this.slots[i]] } }">
    <div x-init="const sel = document.getElementById('mode'); if (sel) { sel.addEventListener('change', e => mode = e.target.value) }"></div>
    <div x-show="mode === 'percent'" x-cloak class="rounded-lg border border-line p-3 text-sm">
        <p>{{ __('Sat se slaže automatski prema udelu kategorija:') }}</p>
        <ul class="mt-1 text-xs">@foreach ($categories->where('is_enabled', true)->where('share_percent', '>', 0) as $c)<li><span class="mr-1 inline-block h-2.5 w-2.5 rounded-full" style="background: {{ $c->color }}"></span>{{ $c->name }} – {{ $c->share_percent }} %</li>@endforeach</ul>
        <p class="mt-2"><span class="badge {{ $shareTotal === 100 ? 'badge-green' : 'badge-orange' }}">{{ __('Zbir: :n %', ['n' => $shareTotal]) }}</span>
            @if ($shareTotal !== 100)<span class="text-xs text-gold">{{ __('Zbir nije 100 % – odnos se računa iz unetih udela, ali proverite') }} <a class="text-accent" href="{{ route('admin.rotation-categories.index') }}">{{ __('kategorije rotacije') }}</a>.</span>@endif</p>
    </div>
    <div x-show="mode !== 'percent'">
    <label class="a-label">{{ __('Redosled kategorija u satu') }} <span class="text-accent">*</span></label>
    @if ($categories->isEmpty())
        <p class="text-sm text-gold">{{ __('Prvo napravite bar jednu') }} <a class="text-accent" href="{{ route('admin.rotation-categories.create') }}">{{ __('kategoriju rotacije') }}</a>.</p>
    @else
        <ol class="space-y-1.5">
            <template x-for="(s, i) in slots" :key="i">
                <li class="flex items-center gap-2 rounded-lg border border-line px-3 py-2 text-sm">
                    <input type="hidden" name="slots[]" :value="s">
                    <span class="w-6 text-muted" x-text="i + 1"></span>
                    <span class="h-3 w-3 rounded-full" :style="'background:' + color(s)"></span>
                    <span class="flex-1" x-text="name(s)"></span>
                    <button type="button" class="a-btn a-btn-ghost a-btn-sm" @click="move(i, -1)" aria-label="{{ __('Gore') }}">↑</button>
                    <button type="button" class="a-btn a-btn-ghost a-btn-sm" @click="move(i, 1)" aria-label="{{ __('Dole') }}">↓</button>
                    <button type="button" class="a-btn a-btn-danger a-btn-sm" @click="slots.splice(i, 1)" aria-label="{{ __('Ukloni') }}">✕</button>
                </li>
            </template>
        </ol>
        <p x-show="!slots.length" class="text-sm text-muted">{{ __('Šablon je prazan – dodajte kategorije redom kojim se smenjuju u satu.') }}</p>
        <div class="mt-2 flex gap-2">
            <select x-model.number="add" class="a-input max-w-xs"><option value="">{{ __('— izaberite kategoriju —') }}</option>@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}{{ $c->is_enabled ? '' : ' (neaktivna)' }}</option>@endforeach</select>
            <button type="button" class="a-btn a-btn-ghost" @click="if (add) { slots.push(add) }">{{ __('+ Dodaj poziciju') }}</button>
        </div>
        <p class="a-help">{{ __('Generator ide redom kroz pozicije i ponavlja niz dok se sat ne popuni (prema trajanju pesama). Npr. „Hit 80-ih, Rok 90-ih, Hit 80-ih, Balade“.') }}</p>
    @endif
    </div>
    @error('slots')<p class="a-error">{{ $message }}</p>@enderror
</div>
