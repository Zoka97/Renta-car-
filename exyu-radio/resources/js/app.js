import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import { radioStore } from './radio';
import musicMap from './music-map';

const cfg = window.EXYU || {};

Alpine.store('radio', radioStore(cfg));

/* Equalizer bars bound to the radio store analyser data. */
Alpine.data('musicMap', musicMap);

Alpine.data('equalizer', (bars = 24) => ({
    bars,
    heights: Array(bars).fill(4),
    raf: null,
    init() {
        const loop = () => {
            const r = Alpine.store('radio');
            const lv = r.levels;
            const next = [];
            for (let i = 0; i < this.bars; i++) {
                if (!r.playing) next.push(4);
                else if (lv && lv.length) {
                    const idx = Math.floor(Math.pow(i / this.bars, 1.6) * (lv.length * 0.7));
                    next.push(Math.max(4, Math.min(100, (lv[idx] / 255) * 100)));
                } else {
                    // Decorative motion when the stream does not allow audio analysis (no CORS) or on mobile.
                    const t = performance.now() / 1000;
                    next.push(18 + Math.abs(Math.sin(t * (1.3 + i * 0.17) + i)) * 55 * (1 - i / (this.bars * 1.6)));
                }
            }
            this.heights = next;
            this.raf = requestAnimationFrame(loop);
        };
        this.raf = requestAnimationFrame(loop);
    },
    destroy() { cancelAnimationFrame(this.raf); },
}));

/* Analog VU meter needle. */
Alpine.data('vuMeter', () => ({
    angle: -48,
    raf: null,
    init() {
        const loop = () => {
            const r = Alpine.store('radio');
            let target = -48;
            if (r.playing) {
                if (r.levels && r.levels.length) {
                    let sum = 0;
                    for (let i = 0; i < 32; i++) sum += r.levels[i];
                    target = -48 + Math.min(96, (sum / 32 / 255) * 130);
                } else {
                    const t = performance.now() / 1000;
                    target = -10 + Math.sin(t * 3.1) * 14 + Math.sin(t * 7.7) * 8;
                }
            }
            this.angle += (target - this.angle) * 0.25;
            this.raf = requestAnimationFrame(loop);
        };
        this.raf = requestAnimationFrame(loop);
    },
    destroy() { cancelAnimationFrame(this.raf); },
}));

/* Cookie consent (loads GA4 / AdSense only after consent). */
Alpine.data('consent', () => ({
    open: false,
    init() {
        const v = localStorage.getItem('exyu_consent');
        if (!v && cfg.cookieBanner) this.open = true;
        if (v === 'all') window.exyuLoadTracking && window.exyuLoadTracking();
    },
    accept(all) {
        localStorage.setItem('exyu_consent', all ? 'all' : 'essential');
        this.open = false;
        if (all) window.exyuLoadTracking && window.exyuLoadTracking();
    },
}));

/* Relative time helper used in feeds. */
Alpine.magic('ago', () => (iso) => {
    const s = Math.max(1, Math.floor((Date.now() - new Date(iso).getTime()) / 1000));
    const en = document.documentElement.lang.startsWith('en');
    if (s < 60) return en ? 'just now' : 'upravo';
    const m = Math.floor(s / 60);
    if (m < 60) return en ? `${m} min ago` : `pre ${m} min`;
    const h = Math.floor(m / 60);
    if (h < 24) return en ? `${h} h ago` : `pre ${h} h`;
    return new Date(iso).toLocaleDateString(document.documentElement.lang);
});

// PWA service worker
if ('serviceWorker' in navigator && cfg.pwa) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}

// Captcha widgets after SPA navigation
document.addEventListener('livewire:navigated', () => {
    if (window.turnstile) document.querySelectorAll('.cf-turnstile:empty').forEach((el) => window.turnstile.render(el));
    if (window.gtag && localStorage.getItem('exyu_consent') === 'all' && cfg.ga4) window.gtag('config', cfg.ga4, { page_path: location.pathname });
});

Livewire.start();
