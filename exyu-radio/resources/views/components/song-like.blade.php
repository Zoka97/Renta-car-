{{-- 2.8.0: ♥ for the song that is playing now – counts as a Top lista vote (same weekly limits as the chart page). --}}
<div x-data="songLike(@js(route('np.like')))" class="inline-flex items-center gap-2" data-song-like>
    <button type="button" class="song-act" :class="liked && 'is-on'" @click="like()" :disabled="busy || !$store.radio.np.current || !$store.radio.np.current.track_id"
            :title="$store.radio.np.current && !$store.radio.np.current.track_id ? @js(__('Pesma nije u muzičkoj arhivi – glasanje nije moguće.')) : @js(__('Sviđa mi se – glas za Top listu'))">
        <svg viewBox="0 0 24 24" class="h-4 w-4" :fill="liked ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s-7.5-4.6-9.6-9.2C1 8.6 3 5 6.6 5c2.1 0 3.5 1.1 4.4 2.4C11.9 6.1 13.3 5 15.4 5 19 5 21 8.6 19.6 11.8 17.5 16.4 12 21 12 21Z"/></svg>
        <span>{{ __('Sviđa mi se') }}</span>
    </button>
    <span class="text-xs" :class="ok ? 'text-teal' : 'text-muted'" x-show="msg" x-text="msg" x-transition.opacity role="status"></span>
</div>
