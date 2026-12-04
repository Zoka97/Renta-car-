<x-admin.layout :title="__('Kontrolna tabla')" :subtitle="__('Dobro došli, ').auth()->user()->name.__('. Svi podaci su stvarni – kada sistem nije povezan, to piše na kartici.')">
    <div x-data="dashboardLayout(@js(route('admin.dashboard.layout')), @js(array_keys($widgets)), @js($hidden))">
        <div class="mb-4 flex flex-wrap items-center gap-2">
            <div class="retro-rule w-24"></div>
            <span class="text-xs text-muted">{{ now()->translatedFormat('l, j. F Y.') }}</span>
            <div class="ml-auto flex gap-2">
                <button type="button" class="a-btn a-btn-ghost a-btn-sm" x-show="!editing" @click="editing = true">{{ __('Prilagodi kontrolnu tablu') }}</button>
                <template x-if="editing">
                    <div class="flex gap-2">
                        <button type="button" class="a-btn a-btn-ghost a-btn-sm" @click="window.location.reload()">{{ __('Otkaži') }}</button>
                        <button type="button" class="a-btn a-btn-primary a-btn-sm" @click="save()" :disabled="saving" x-text="saving ? 'Čuvanje…' : 'Sačuvaj raspored'"></button>
                    </div>
                </template>
            </div>
        </div>
        <p x-cloak x-show="editing" class="mb-4 rounded-xl border border-line bg-panel p-3 text-sm text-muted">{{ __('Prevucite kartice za ⠿ da promenite redosled. Isključite kartice koje ne želite da vidite. Raspored se čuva samo za vaš nalog.') }}</p>

        <div x-ref="grid" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4 [grid-auto-flow:dense]">
            @foreach ($widgets as $key => $w)
                <section data-widget="{{ $key }}" class="a-card flex min-w-0 flex-col {{ $w['width'] >= 2 ? 'md:col-span-2' : '' }}"
                         x-show="editing || !isHidden('{{ $key }}')" :class="editing && isHidden('{{ $key }}') ? 'opacity-40' : ''" aria-labelledby="w-{{ $key }}">
                    <header class="flex items-center gap-2 px-4 pt-4">
                        <span x-cloak x-show="editing" class="widget-handle cursor-grab text-muted" aria-hidden="true">⠿</span>
                        <h2 id="w-{{ $key }}" class="stat-label flex-1">{{ $w['title'] }}</h2>
                        <label x-cloak x-show="editing" class="flex items-center gap-1 text-[11px] text-muted"><input type="checkbox" :checked="!isHidden('{{ $key }}')" @change="toggle('{{ $key }}')" class="accent-[var(--a-accent)]"> {{ __('prikaži') }}</label>
                    </header>
                    <div class="flex-1 px-4 pb-4 pt-2">
                        @if (in_array($key, $hidden, true))
                            <p class="text-xs text-muted" x-show="editing">{{ __('Skrivena kartica.') }}</p>
                        @else
                            @include('admin.dashboard.widget', ['key' => $key, 'd' => $dashboard->data($key)])
                        @endif
                    </div>
                </section>
            @endforeach
        </div>
    </div>
</x-admin.layout>
