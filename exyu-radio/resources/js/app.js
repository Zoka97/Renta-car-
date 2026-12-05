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
    current: null,
    init() {
        const v = localStorage.getItem('exyu_consent');
        if (!v && cfg.cookieBanner) this.open = true;
        if (v === 'all') window.exyuLoadTracking && window.exyuLoadTracking();
    },
    /* 2.7.7: „Podešavanja kolačića“ in the footer – change or withdraw consent at any time (GDPR art. 7(3)). */
    reopen() { this.current = localStorage.getItem('exyu_consent'); this.open = true; },
    accept(all) {
        const before = localStorage.getItem('exyu_consent');
        localStorage.setItem('exyu_consent', all ? 'all' : 'essential');
        this.open = false;
        if (all) window.exyuLoadTracking && window.exyuLoadTracking();
        else if (before === 'all') {
            // Withdrawn: delete analytics/ad cookies and reload so the tracking scripts are gone.
            const host = location.hostname.split('.');
            const domains = ['', ...host.map((_, i) => '.' + host.slice(i).join('.')).filter((d) => d.split('.').length > 2)];
            document.cookie.split(';').map((c) => c.split('=')[0].trim()).filter((n) => /^(_ga|_gid|_gat|__gads|__gpi|__eoi|_gcl)/.test(n)).forEach((n) => {
                domains.forEach((d) => { document.cookie = `${n}=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/${d ? '; domain=' + d : ''}`; });
            });
            location.reload();
        }
    },
}));

/* 2.7.7: footer – reveal on scroll, back to top, PWA install button. */
let deferredInstall = null;
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredInstall = e;
    window.dispatchEvent(new CustomEvent('exyu-installable'));
});
Alpine.data('siteFooter', () => ({
    canInstall: !!deferredInstall,
    standalone: false,
    hint: null,
    init() {
        this.standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
        window.addEventListener('exyu-installable', () => { this.canInstall = true; });
        window.addEventListener('appinstalled', () => { this.canInstall = false; deferredInstall = null; this.standalone = true; });
        if (!('IntersectionObserver' in window)) { this.$el.classList.add('is-in'); return; }
        const io = new IntersectionObserver((entries) => {
            if (entries.some((e) => e.isIntersecting)) { this.$el.classList.add('is-in'); io.disconnect(); }
        }, { threshold: 0.08 });
        io.observe(this.$el);
    },
    /* 2.7.10: Android (and desktop Chrome/Edge) – the browser's own install dialog when it offers one, otherwise the menu steps. */
    async installAndroid() {
        if (deferredInstall) {
            this.hint = null;
            deferredInstall.prompt();
            await deferredInstall.userChoice.catch(() => null);
            deferredInstall = null;
            this.canInstall = false;
            return;
        }
        this.hint = this.hint === 'android' ? null : 'android';
    },
    /* iOS has no install dialog – Safari's „Podeli → Dodaj na početni ekran“ is the only way. */
    installApple() { this.hint = this.hint === 'ios' ? null : 'ios'; },
    top() {
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
    },
}));

/* 2.7.7: „Prijavi sadržaj“ dialog (EU Digital Services Act notice & action). */
Alpine.data('reportDialog', () => ({
    open: false, type: null, id: null, reason: '', details: '', email: '', website: '', busy: false, done: '', error: '',
    show(d) { Object.assign(this, { type: d.type, id: d.id, reason: '', details: '', email: '', done: '', error: '', open: true }); },
    async send() {
        this.busy = true; this.error = '';
        try {
            const f = this.$refs.form;
            const r = await fetch(f.action, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': f._token.value },
                body: JSON.stringify({ type: this.type, id: this.id, reason: this.reason, details: this.details, email: this.email || null, website: this.website }),
            });
            const data = await r.json().catch(() => ({}));
            if (r.ok) this.done = data.message;
            else this.error = data.message || (document.documentElement.lang.startsWith('en') ? 'Sending failed. Please try again.' : 'Slanje nije uspelo. Pokušajte ponovo.');
        } catch (e) {
            this.error = document.documentElement.lang.startsWith('en') ? 'No connection. Please try again.' : 'Nema veze. Pokušajte ponovo.';
        }
        this.busy = false;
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

/*
 * 2.7.5 – song and album panel. A click on a song or album (a[data-panel]) opens a panel with all details
 * without leaving the page (the radio keeps playing). Ctrl/⌘-click, middle click or no JavaScript → the normal page.
 */
(() => {
    let dialog = null;
    let last = null;
    const body = () => dialog.querySelector('[data-panel-body]');
    const close = () => { if (dialog?.open) dialog.close(); };
    async function open(url, href) {
        dialog = document.getElementById('exyu-panel'); // the page body is replaced on wire:navigate
        if (!dialog || typeof dialog.showModal !== 'function') { window.location.href = href; return; }
        last = document.activeElement;
        body().innerHTML = '<div class="flex h-40 items-center justify-center text-muted" role="status">…</div>';
        if (!dialog.open) dialog.showModal();
        try {
            const r = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' } });
            if (!r.ok) throw new Error(r.status);
            body().innerHTML = await r.text();
            if (window.Alpine) window.Alpine.initTree(body());
            body().scrollTop = 0;
            body().querySelector('h2')?.focus({ preventScroll: true });
        } catch (e) {
            close();
            window.location.href = href;
        }
    }
    document.addEventListener('click', (e) => {
        dialog = document.getElementById('exyu-panel');
        const a = e.target.closest('a[data-panel]');
        if (a && !(e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0)) {
            e.preventDefault();
            open(a.dataset.panel, a.href);
            return;
        }
        if (dialog?.open) {
            if (e.target.closest('[data-panel-close]') || e.target === dialog) { close(); return; }
            if (e.target.closest('a[href]')) close(); // a normal link inside the panel → go there
        }
    });
    document.addEventListener('livewire:navigating', close);
    document.addEventListener('close', (e) => { if (e.target?.id === 'exyu-panel' && last) last.focus?.(); }, true);
})();
