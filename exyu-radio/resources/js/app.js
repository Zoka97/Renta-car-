import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import { radioStore } from './radio';
import musicMap from './music-map';

const cfg = window.EXYU || {};

Alpine.store('radio', radioStore(cfg));

/* 2.8.0: animation loops stop while their element is off-screen (saves battery on phones). */
function watchScreen(c) {
    c.onScreen = true;
    if (!('IntersectionObserver' in window)) return;
    c.io = new IntersectionObserver(([e]) => {
        const was = c.onScreen;
        c.onScreen = e.isIntersecting;
        if (c.onScreen && !was && !c.raf) c.raf = requestAnimationFrame(c.loop);
    });
    c.io.observe(c.$el);
}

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
            this.raf = this.onScreen ? requestAnimationFrame(loop) : null;
        };
        this.loop = loop;
        watchScreen(this);
        this.raf = requestAnimationFrame(loop);
    },
    destroy() { cancelAnimationFrame(this.raf); this.io?.disconnect(); },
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
            this.raf = this.onScreen ? requestAnimationFrame(loop) : null;
        };
        this.loop = loop;
        watchScreen(this);
        this.raf = requestAnimationFrame(loop);
    },
    destroy() { cancelAnimationFrame(this.raf); this.io?.disconnect(); },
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

/* ---------- 2.8.0: homepage extras ---------- */
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
const consentAll = () => localStorage.getItem('exyu_consent') === 'all';
const track = (name, params) => { if (window.gtag && consentAll() && cfg.ga4) window.gtag('event', name, params); };

/* ♥ on the song that is playing → a Top lista vote. */
Alpine.data('songLike', (url) => ({
    liked: false, busy: false, msg: '', ok: false, lastId: null,
    init() {
        this.$watch('$store.radio.np.current', (c) => { if ((c?.track_id || null) !== this.lastId) { this.liked = false; this.msg = ''; } });
    },
    async like() {
        const c = Alpine.store('radio').np.current;
        if (!c?.track_id || this.busy) return;
        this.busy = true; this.lastId = c.track_id;
        try {
            const r = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify({ track_id: c.track_id }) });
            const d = await r.json().catch(() => ({}));
            this.ok = r.ok && d.ok !== false;
            this.liked = this.ok;
            this.msg = d.message || '';
            if (this.ok) track('song_like', { song: `${c.artist} – ${c.title}` });
        } catch (e) { this.ok = false; this.msg = '…'; }
        this.busy = false;
        setTimeout(() => { this.msg = ''; }, 6000);
    },
}));

/* Share the song that is playing. */
Alpine.data('songShare', (siteName, homeUrl) => ({
    open: false, copied: false,
    get cur() { return Alpine.store('radio').np.current; },
    get url() { return this.cur?.song_url || homeUrl; },
    get text() { const c = this.cur; return c?.title ? `♪ ${c.artist ? c.artist + ' – ' : ''}${c.title} · ${siteName}` : `♪ ${siteName} – ${cfg.listenText || ''}`.replace(/ – $/, ''); },
    async share() {
        if (navigator.share && window.matchMedia('(pointer: coarse)').matches) {
            try { await navigator.share({ title: siteName, text: this.text, url: this.url }); track('song_share', { method: 'native' }); return; } catch (e) { if (e?.name === 'AbortError') return; }
        }
        this.open = !this.open;
    },
    async copy() {
        try { await navigator.clipboard.writeText(`${this.text} ${this.url}`); this.copied = true; track('song_share', { method: 'copy' }); setTimeout(() => { this.copied = false; this.open = false; }, 1800); } catch (e) { /* clipboard blocked */ }
    },
}));

/* Request status notices: the browser remembers the listener's own requests and tells them when one is approved / on air. */
Alpine.store('notices', {
    items: [],
    push(text, live = false) {
        const id = Date.now() + Math.random();
        this.items.push({ id, text, live });
        setTimeout(() => { this.items = this.items.filter((i) => i.id !== id); }, live ? 15000 : 9000);
    },
});
(() => {
    const KEY = 'exyu_my_requests';
    const T = cfg.requestTexts || {};
    const load = () => { try { return JSON.parse(localStorage.getItem(KEY) || '[]').filter((r) => Date.now() - r.at < 3 * 864e5); } catch (e) { return []; } };
    const save = (list) => localStorage.setItem(KEY, JSON.stringify(list.slice(-5)));
    window.addEventListener('exyu-request-sent', (e) => {
        const d = Array.isArray(e.detail) ? e.detail[0] : e.detail;
        if (!d?.token) return;
        save([...load().filter((r) => r.token !== d.token), { token: d.token, song: d.song, stage: 'received', at: Date.now() }]);
        track('request_sent', {});
    });
    async function poll() {
        const list = load();
        const open = list.filter((r) => !['played', 'rejected', 'error'].includes(r.stage));
        for (const r of open) {
            try {
                const res = await fetch(`/request-status/${r.token}.json`, { headers: { Accept: 'application/json' } });
                if (!res.ok) { if (res.status === 404) r.stage = 'error'; continue; }
                const d = await res.json();
                if (d.track_id) r.track_id = d.track_id;
                if (d.stage !== r.stage) {
                    r.stage = d.stage;
                    if (['approved', 'queued'].includes(d.stage)) Alpine.store('notices').push(`${T.approved || '✓'} ${r.song}`);
                    if (d.stage === 'rejected') Alpine.store('notices').push(`${T.rejected || '✕'} ${r.song}`);
                }
            } catch (e) { /* offline */ }
        }
        save(list);
    }
    // „Vaša želja ide sada!“ when the song that starts playing is one of the listener's requests.
    document.addEventListener('alpine:initialized', () => {
        Alpine.effect(() => {
            const c = Alpine.store('radio').np.current;
            const id = c?.track_id;
            if (!id) return;
            const list = load();
            const hit = list.find((r) => r.track_id === id && r.stage !== 'played' && r.stage !== 'rejected');
            if (hit) { hit.stage = 'played'; save(list); Alpine.store('notices').push(`${T.live || '♪'} ${hit.song}`, true); }
        });
    });
    if (load().length) setTimeout(poll, 4000);
    setInterval(() => { if (!document.hidden && load().length) poll(); }, 45000);
})();

/* Mobile quick actions: shown after the visitor scrolls past the hero. On the homepage they open the form tab in place. */
Alpine.data('quickBar', () => ({
    show: false,
    init() { const f = () => { this.show = window.scrollY > 420; }; f(); window.addEventListener('scroll', f, { passive: true }); },
    go(tab, href) {
        if (document.querySelector('[data-community]')) { window.dispatchEvent(new CustomEvent('exyu-open-form', { detail: { tab } })); track('quick_action', { tab }); return; }
        window.location.href = href;
    },
}));

/* Homepage: reveal on scroll + GA4 section views/clicks (GA only with full consent). */
function homepageInit() {
    const secs = document.querySelectorAll('[data-home-section]');
    if (!secs.length || secs[0].dataset.watched) return;
    secs[0].dataset.watched = '1';
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const animate = cfg.homeAnimations && !reduce && 'IntersectionObserver' in window;
    if (animate) document.documentElement.classList.add('js-reveal');
    if (!('IntersectionObserver' in window)) return;
    const seen = new Set();
    const io = new IntersectionObserver((entries) => entries.forEach((e) => {
        if (!e.isIntersecting) return;
        e.target.classList.add('is-in');
        const t = e.target.dataset.homeSection;
        if (!seen.has(t)) { seen.add(t); track('home_section_view', { section: t }); }
    }), { rootMargin: '0px 0px -10% 0px', threshold: 0.05 });
    secs.forEach((s, i) => { if (i === 0) s.classList.add('is-in'); io.observe(s); });
}
document.addEventListener('click', (e) => {
    const a = e.target.closest('[data-home-section] a, [data-home-section] button');
    if (!a) return;
    const sec = a.closest('[data-home-section]').dataset.homeSection;
    track('home_section_click', { section: sec, label: (a.textContent || '').trim().slice(0, 60) });
});
document.addEventListener('DOMContentLoaded', homepageInit);
document.addEventListener('livewire:navigated', homepageInit);

/* ---------- 2.9.0: instant site search (header magnifier, Ctrl+K or /) ---------- */
const fold = (s) => String(s || '').replace(/[đĐ]/g, 'd').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const CYR = { 'љ': 'lj', 'њ': 'nj', 'џ': 'dž', 'а': 'a', 'б': 'b', 'в': 'v', 'г': 'g', 'д': 'd', 'ђ': 'đ', 'е': 'e', 'ж': 'ž', 'з': 'z', 'и': 'i', 'ј': 'j', 'к': 'k', 'л': 'l', 'м': 'm', 'н': 'n', 'о': 'o', 'п': 'p', 'р': 'r', 'с': 's', 'т': 't', 'ћ': 'ć', 'у': 'u', 'ф': 'f', 'х': 'h', 'ц': 'c', 'ч': 'č', 'ш': 'š' };
const latin = (s) => String(s || '').replace(/[Ѐ-ӿ]/g, (c) => { const l = CYR[c.toLowerCase()]; return l === undefined ? c : (c === c.toLowerCase() ? l : l.charAt(0).toUpperCase() + l.slice(1)); });
Alpine.data('siteSearch', (conf) => ({
    cfg: conf, open: false, q: '', results: null, loading: false, active: -1, recent: [], popular: [], popularLoaded: false, ctrl: null, cache: {},
    init() { try { this.recent = JSON.parse(localStorage.getItem('exyu_recent_search') || '[]'); } catch (e) { this.recent = []; } },
    get flat() { return this.results ? this.results.groups.flatMap((g) => g.items) : []; },
    show() {
        this.open = true;
        document.documentElement.classList.add('search-open');
        this.$nextTick(() => { this.$refs.input.focus(); this.$refs.input.select(); });
        if (!this.popularLoaded) this.loadPopular();
    },
    close() { this.open = false; document.documentElement.classList.remove('search-open'); },
    hotkey(e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); this.open ? this.close() : this.show(); return; }
        if (e.key === '/' && !this.open && !e.target.closest('input, textarea, select, [contenteditable="true"]')) { e.preventDefault(); this.show(); }
    },
    async get(q) {
        const k = fold(q.trim());
        if (this.cache[k]) return this.cache[k];
        this.ctrl?.abort();
        this.ctrl = new AbortController();
        try {
            const r = await fetch(`${this.cfg.url}?q=${encodeURIComponent(q.trim())}`, { headers: { Accept: 'application/json' }, signal: this.ctrl.signal });
            if (!r.ok) return null;
            const d = await r.json();
            let i = 0;
            (d.groups || []).forEach((g) => g.items.forEach((it) => { it._i = i++; }));
            this.cache[k] = d;
            return d;
        } catch (e) { return null; }
    },
    async loadPopular() { this.popularLoaded = true; const d = await this.get(''); if (d) this.popular = d.popular || []; },
    async fetchResults() {
        const typed = this.q.trim();
        if (typed.length < 2) { this.results = null; this.active = -1; this.loading = false; return; }
        this.loading = true;
        const d = await this.get(latin(typed));
        if (typed !== this.q.trim()) return; // the visitor kept typing – a newer request is on its way
        this.loading = false;
        if (!d) return;
        this.results = d;
        this.active = d.total ? 0 : -1;
    },
    move(step) {
        const n = this.flat.length;
        if (!n) return;
        this.active = (this.active + step + n) % n;
        this.$nextTick(() => document.getElementById('sr-' + this.active)?.scrollIntoView({ block: 'nearest' }));
    },
    submit() {
        const it = this.flat[this.active];
        if (it) this.go(it);
        else if (this.q.trim().length >= 2) this.go({ url: `${this.cfg.page}?q=${encodeURIComponent(latin(this.q.trim()))}` });
    },
    remember() {
        const q = this.q.trim();
        if (q.length < 2) return;
        this.recent = [q, ...this.recent.filter((r) => fold(r) !== fold(q))].slice(0, 6);
        localStorage.setItem('exyu_recent_search', JSON.stringify(this.recent));
        track('search', { search_term: q });
    },
    clearRecent() { this.recent = []; localStorage.removeItem('exyu_recent_search'); },
    go(it) {
        this.remember();
        this.close();
        if (it.panel && window.exyuOpenPanel) { window.exyuOpenPanel(it.panel, it.url); return; }
        if (window.Livewire?.navigate) window.Livewire.navigate(it.url); else window.location.href = it.url;
    },
    icon(t) { return { section: '→', artist: '★', track: '♪', album: '◉', article: '✎', festival: '♫', event: '⌛', quiz: '?', fact: '!', page: '▤' }[t] || '•'; },
    kind(t) { return (cfg.searchKinds || {})[t] || ''; },
    /* Highlights the typed words in a result (without diacritics, like the search itself). */
    mark(text) {
        const src = String(text || '');
        const f = fold(src);
        const words = fold(latin(this.q)).replace(/dj/g, 'd').split(/\s+/).filter((w) => w.length > 0);
        const on = new Array(src.length).fill(false);
        if (f.length === src.length) {
            words.forEach((w) => { let i = f.indexOf(w); while (i !== -1) { for (let k = i; k < i + w.length; k++) on[k] = true; i = f.indexOf(w, i + w.length); } });
        }
        let out = '', open = false;
        for (let i = 0; i < src.length; i++) {
            if (on[i] && !open) { out += '<mark>'; open = true; }
            if (!on[i] && open) { out += '</mark>'; open = false; }
            out += esc(src[i]);
        }
        return out + (open ? '</mark>' : '');
    },
}));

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
    window.exyuOpenPanel = (url, href) => open(url, href);
    document.addEventListener('livewire:navigating', close);
    document.addEventListener('close', (e) => { if (e.target?.id === 'exyu-panel' && last) last.focus?.(); }, true);
})();
