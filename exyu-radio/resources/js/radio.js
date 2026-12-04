/**
 * ExYu Radio player store.
 *  - real stream playback (Icecast / SHOUTcast URL from the CMS),
 *  - automatic reconnect with exponential back-off + fallback stream,
 *  - real "now playing" from /api/v1/now-playing (never invented),
 *  - Media Session API for lock-screen / background controls,
 *  - Web Audio analyser for the equalizer / VU meter when the stream allows CORS.
 */
export function radioStore(cfg) {
    const isMobile = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);

    return {
        np: cfg.nowPlaying || { configured: false, live: false, current: null, next: null, history: [] },
        playing: false,
        loading: false,
        wantPlay: false,
        reconnecting: false,
        error: null,
        volume: parseFloat(localStorage.getItem('exyu_volume') ?? '0.8'),
        muted: localStorage.getItem('exyu_muted') === '1',
        levels: null,
        audio: null,
        ctx: null,
        analyser: null,
        corsOk: true,
        attempt: 0,
        useFallback: false,
        retryTimer: null,
        pollTimer: null,
        lastSongKey: null,

        init() {
            this.poll();
            const every = Math.max(5, parseInt(cfg.pollSeconds || 15, 10)) * 1000;
            this.pollTimer = setInterval(() => this.poll(), every);
            document.addEventListener('visibilitychange', () => { if (!document.hidden) this.poll(); });
            if ('mediaSession' in navigator) {
                navigator.mediaSession.setActionHandler('play', () => this.play());
                navigator.mediaSession.setActionHandler('pause', () => this.stop());
                navigator.mediaSession.setActionHandler('stop', () => this.stop());
            }
        },

        get configured() { return !!(this.np && this.np.configured && this.np.stream); },
        get onAir() { return this.playing || (this.np && this.np.live); },
        get statusText() {
            const en = document.documentElement.lang.startsWith('en');
            if (!this.configured) return cfg.offlineText || (en ? 'Stream not connected yet' : 'Stream još nije povezan');
            if (this.reconnecting) return en ? 'Reconnecting…' : 'Ponovno povezivanje…';
            if (this.loading) return en ? 'Connecting…' : 'Povezivanje…';
            if (this.error) return this.error;
            if (this.playing) return en ? 'Playing' : 'Slušate uživo';
            if (this.np.status === 'offline') return en ? 'Stream offline' : 'Stream trenutno nije dostupan';
            return en ? 'Press play' : 'Pritisnite play';
        },
        get quality() {
            const s = this.np && this.np.stream;
            if (!s) return null;
            const parts = [];
            if (s.bitrate) parts.push(s.bitrate + ' kbps');
            if (s.format) parts.push(String(s.format).toUpperCase());
            return parts.length ? parts.join(' · ') : null;
        },

        async poll() {
            try {
                const r = await fetch(cfg.nowPlayingUrl, { headers: { Accept: 'application/json' }, cache: 'no-store' });
                if (!r.ok) return;
                const data = await r.json();
                this.np = data;
                const key = data.current ? (data.current.artist || '') + '|' + (data.current.title || '') : null;
                if (key !== this.lastSongKey) {
                    this.lastSongKey = key;
                    this.updateMediaSession();
                    window.dispatchEvent(new CustomEvent('exyu:song-changed', { detail: data.current }));
                }
            } catch (e) { /* network hiccup – keep last known real data */ }
        },

        updateMediaSession() {
            if (!('mediaSession' in navigator)) return;
            const c = this.np.current;
            try {
                navigator.mediaSession.metadata = new MediaMetadata({
                    title: c?.title || cfg.siteName,
                    artist: c?.artist || cfg.tagline || '',
                    album: cfg.siteName,
                    artwork: [
                        { src: c?.cover || cfg.artwork192, sizes: '192x192', type: 'image/png' },
                        { src: c?.cover || cfg.artwork512, sizes: '512x512', type: 'image/png' },
                    ],
                });
            } catch (e) {}
        },

        streamUrl() {
            const s = this.np.stream;
            const base = this.useFallback && s.fallback ? s.fallback : s.url;
            const sep = base.includes('?') ? '&' : '?';
            return base + sep + '_=' + Date.now();
        },

        buildAudio() {
            if (this.audio) {
                this.audio.pause();
                this.audio.removeAttribute('src');
                this.audio.load();
            }
            const a = new Audio();
            a.preload = 'none';
            if (this.corsOk && !isMobile) a.crossOrigin = 'anonymous';
            a.volume = this.volume;
            a.muted = this.muted;
            a.addEventListener('playing', () => {
                this.playing = true; this.loading = false; this.reconnecting = false; this.error = null; this.attempt = 0;
                if ('mediaSession' in navigator) navigator.mediaSession.playbackState = 'playing';
            });
            a.addEventListener('waiting', () => { if (this.wantPlay) this.loading = true; });
            a.addEventListener('pause', () => { if (!this.wantPlay) this.playing = false; });
            const fail = () => this.handleFailure();
            a.addEventListener('error', fail);
            a.addEventListener('stalled', () => { if (this.wantPlay) setTimeout(() => { if (this.audio === a && a.readyState < 3 && this.wantPlay) fail(); }, 8000); });
            a.addEventListener('ended', fail);
            this.audio = a;
            return a;
        },

        setupAnalyser() {
            if (!this.corsOk || isMobile || this.analyser) return;
            try {
                const AC = window.AudioContext || window.webkitAudioContext;
                this.ctx = this.ctx || new AC();
                const src = this.ctx.createMediaElementSource(this.audio);
                this.analyser = this.ctx.createAnalyser();
                this.analyser.fftSize = 128;
                src.connect(this.analyser);
                this.analyser.connect(this.ctx.destination);
                const buf = new Uint8Array(this.analyser.frequencyBinCount);
                const tick = () => {
                    if (this.analyser) { this.analyser.getByteFrequencyData(buf); this.levels = buf; }
                    requestAnimationFrame(tick);
                };
                tick();
            } catch (e) { this.analyser = null; this.levels = null; }
        },

        async play() {
            if (!this.configured) return;
            this.wantPlay = true;
            this.loading = true;
            this.error = null;
            clearTimeout(this.retryTimer);
            const a = this.buildAudio();
            this.analyser = null; this.levels = null;
            a.src = this.streamUrl();
            try {
                if (a.crossOrigin) this.setupAnalyser();
                if (this.ctx && this.ctx.state === 'suspended') await this.ctx.resume();
                await a.play();
            } catch (e) {
                if (e && e.name === 'NotAllowedError') { this.loading = false; this.wantPlay = false; return; }
                this.handleFailure();
            }
        },

        stop() {
            this.wantPlay = false;
            this.playing = false;
            this.loading = false;
            this.reconnecting = false;
            clearTimeout(this.retryTimer);
            if (this.audio) { this.audio.pause(); this.audio.removeAttribute('src'); this.audio.load(); }
            this.analyser = null; this.levels = null;
            if ('mediaSession' in navigator) navigator.mediaSession.playbackState = 'paused';
        },

        toggle() { this.wantPlay ? this.stop() : this.play(); },

        handleFailure() {
            if (!this.wantPlay) return;
            this.playing = false;
            // First failure with crossOrigin: the server probably sends no CORS headers – retry without analyser.
            if (this.corsOk && this.audio && this.audio.crossOrigin && this.attempt === 0) {
                this.corsOk = false;
                this.attempt++;
                return this.play();
            }
            this.attempt++;
            if (this.np.stream && this.np.stream.fallback) this.useFallback = !this.useFallback;
            const delay = Math.min(30000, 2000 * Math.pow(2, Math.min(this.attempt, 4)));
            this.reconnecting = true;
            this.loading = false;
            const en = document.documentElement.lang.startsWith('en');
            this.error = en ? 'Connection lost – reconnecting…' : 'Veza prekinuta – ponovno povezivanje…';
            clearTimeout(this.retryTimer);
            this.retryTimer = setTimeout(() => { if (this.wantPlay) { this.poll(); this.play(); } }, delay);
        },

        setVolume(v) {
            this.volume = Math.max(0, Math.min(1, parseFloat(v)));
            localStorage.setItem('exyu_volume', String(this.volume));
            if (this.audio) this.audio.volume = this.volume;
            if (this.volume > 0 && this.muted) this.toggleMute();
        },

        toggleMute() {
            this.muted = !this.muted;
            localStorage.setItem('exyu_muted', this.muted ? '1' : '0');
            if (this.audio) this.audio.muted = this.muted;
        },
    };
}
