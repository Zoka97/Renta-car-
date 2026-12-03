<x-admin.layout :title="__('Meni: ').$menu->name">
    <x-slot:actions><a href="{{ route('admin.menus.index') }}" class="a-btn a-btn-ghost">{{ __('← Svi meniji') }}</a></x-slot:actions>
    <form method="POST" action="{{ route('admin.menus.update', $menu) }}" x-data="menuBuilder(@js($tree), @js(locales()))" class="space-y-4">
        @csrf @method('PUT')
        <input type="hidden" name="items" :value="json">
        <div class="a-card flex flex-wrap items-end gap-4 p-5">
            <div class="flex-1"><label class="a-label">{{ __('Naziv menija (interni)') }}</label><input name="name" value="{{ old('name', $menu->name) }}" class="a-input" required></div>
            <p class="text-xs text-muted">{{ __('Lokacija: :location. Do 2 nivoa (podmeni = padajući meni).', ['location' => $locations[$menu->location] ?? $menu->location]) }}</p>
        </div>

        <template x-for="(it, i) in items" :key="it._key">
            <div class="a-card p-4">
                @include('admin.menus.item', ['list' => 'items', 'idx' => 'i', 'it' => 'it', 'child' => false])
                <div class="ml-6 mt-3 space-y-3 border-l border-line pl-4" x-show="it.children.length">
                    <template x-for="(c, ci) in it.children" :key="c._key">
                        <div class="rounded-lg border border-line bg-black/20 p-3">
                            @include('admin.menus.item', ['list' => 'it.children', 'idx' => 'ci', 'it' => 'c', 'child' => true])
                        </div>
                    </template>
                </div>
            </div>
        </template>
        <div class="flex flex-wrap gap-3">
            <button type="button" class="a-btn a-btn-ghost" @click="add()">{{ __('+ Dodaj stavku') }}</button>
            <button class="a-btn a-btn-primary">{{ __('Sačuvaj meni') }}</button>
        </div>
    </form>
</x-admin.layout>
