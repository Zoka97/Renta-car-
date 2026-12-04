<div x-data="{ open: null, items: @js($items->map(fn ($m) => ['src' => $m->url(isset($m->variants['large']) ? 'large' : null), 'alt' => $m->altText(), 'caption' => $m->t('caption')])->values()) }" class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
    @foreach ($items as $i => $m)
        <button type="button" @click="open = {{ $i }}" class="group relative aspect-square overflow-hidden rounded-xl bg-surface-2">
            <img src="{{ $m->url(isset($m->variants['small']) ? 'small' : null) }}" alt="{{ $m->altText() }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
        </button>
    @endforeach
    <template x-teleport="body">
        <div x-cloak x-show="open !== null" @keydown.escape.window="open = null" @keydown.arrow-right.window="open !== null && (open = (open + 1) % items.length)" @keydown.arrow-left.window="open !== null && (open = (open - 1 + items.length) % items.length)" class="fixed inset-0 z-[80] flex items-center justify-center bg-black/90 p-4" @click.self="open = null" role="dialog" aria-modal="true">
            <figure class="max-h-full max-w-5xl" x-show="open !== null">
                <img :src="items[open]?.src" :alt="items[open]?.alt" class="max-h-[80vh] w-auto rounded-xl">
                <figcaption class="mt-3 text-center text-sm text-silver" x-text="items[open]?.caption || ''"></figcaption>
            </figure>
            <button type="button" @click="open = null" class="key absolute right-4 top-4 h-11 w-11" aria-label="{{ __('Zatvori') }}">✕</button>
        </div>
    </template>
</div>
