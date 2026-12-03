<div x-data x-cloak x-show="$store.media.open" class="fixed inset-0 z-[70] flex items-center justify-center bg-black/80 p-4" @keydown.escape.window="$store.media.open=false" role="dialog" aria-modal="true" aria-label="{{ __('Media Library') }}">
    <div class="a-card flex max-h-[90vh] w-full max-w-5xl flex-col" @click.outside="$store.media.open=false">
        <div class="flex flex-wrap items-center gap-3 border-b border-line p-4">
            <h2 class="font-display text-2xl text-cream">{{ __('Media Library') }}</h2>
            <input type="search" x-model="$store.media.q" @input.debounce.300ms="$store.media.page=1; $store.media.load()" class="a-input max-w-xs" placeholder="{{ __('Pretraga…') }}">
            <label class="a-btn a-btn-primary a-btn-sm ml-auto cursor-pointer">
                <span x-show="!$store.media.uploading">{{ __('+ Upload') }}</span><span x-show="$store.media.uploading">{{ __('Upload…') }}</span>
                <input type="file" class="hidden" multiple accept="image/jpeg,image/png,image/webp,image/gif,application/pdf" @change="$store.media.upload($event.target.files); $event.target.value=''">
            </label>
            <button type="button" class="a-btn a-btn-ghost a-btn-sm" @click="$store.media.open=false">{{ __('Zatvori') }}</button>
        </div>
        <p x-show="$store.media.error" class="px-4 pt-3 text-xs text-red-300" x-text="$store.media.error"></p>
        <div class="grid flex-1 grid-cols-3 gap-3 overflow-y-auto p-4 sm:grid-cols-5 lg:grid-cols-6">
            <template x-for="m in $store.media.items" :key="m.id">
                <button type="button" @click="$store.media.toggle(m)" class="group relative aspect-square overflow-hidden rounded-lg border-2 bg-black/40" :class="$store.media.isSelected(m) ? 'border-accent' : 'border-transparent hover:border-white/30'">
                    <template x-if="m.thumb"><img :src="m.thumb" :alt="m.name" class="h-full w-full object-cover" loading="lazy"></template>
                    <template x-if="!m.thumb"><span class="grid h-full place-items-center text-xs text-muted" x-text="m.name"></span></template>
                    <span class="absolute inset-x-0 bottom-0 truncate bg-black/70 px-1 py-0.5 text-[10px]" x-text="m.name"></span>
                </button>
            </template>
            <p x-show="!$store.media.loading && !$store.media.items.length" class="col-span-full py-10 text-center text-sm text-muted">{{ __('Nema fajlova. Uploadujte prvu sliku.') }}</p>
        </div>
        <div class="flex items-center gap-2 border-t border-line p-3">
            <button type="button" class="a-btn a-btn-ghost a-btn-sm" :disabled="$store.media.page<=1" @click="$store.media.page--; $store.media.load()">‹</button>
            <span class="text-xs text-muted" x-text="$store.media.page + ' / ' + $store.media.last"></span>
            <button type="button" class="a-btn a-btn-ghost a-btn-sm" :disabled="$store.media.page>=$store.media.last" @click="$store.media.page++; $store.media.load()">›</button>
            <button type="button" x-show="$store.media.multiple" class="a-btn a-btn-primary a-btn-sm ml-auto" @click="$store.media.confirm()">{{ __('Dodaj izabrane (') }}<span x-text="$store.media.selected.length"></span>)</button>
        </div>
    </div>
</div>
