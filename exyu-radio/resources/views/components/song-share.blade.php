{{-- 2.8.0: share the song that is playing now (system share sheet on phones, otherwise Viber / WhatsApp / Facebook / copy link). --}}
<div x-data="songShare(@js(setting('site.name', 'EXYU RADIO')), @js(lroute('home')))" class="relative inline-flex" data-song-share @keydown.escape="open = false" @click.outside="open = false">
    <button type="button" class="song-act" @click="share()" :aria-expanded="open.toString()">
        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/></svg>
        <span>{{ __('Podeli pesmu') }}</span>
    </button>
    <div x-show="open" x-cloak x-transition.opacity class="share-pop" role="menu">
        <a :href="'viber://forward?text=' + encodeURIComponent(text + ' ' + url)" role="menuitem">Viber</a>
        <a :href="'https://wa.me/?text=' + encodeURIComponent(text + ' ' + url)" target="_blank" rel="noopener" role="menuitem">WhatsApp</a>
        <a :href="'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(url)" target="_blank" rel="noopener" role="menuitem">Facebook</a>
        <button type="button" @click="copy()" role="menuitem" x-text="copied ? @js(__('Link je kopiran ✓')) : @js(__('Kopiraj link'))"></button>
    </div>
</div>
