import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import Quill from 'quill';
import Sortable from 'sortablejs';

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;
const uid = () => Math.random().toString(16).slice(2, 14);
/* Sortable moves DOM nodes itself; put the node back so Alpine's x-for re-renders from the reordered array. */
const revertDom = (el, e, sel) => {
    e.item.remove();
    const ref = [...el.querySelectorAll(`:scope > ${sel}`)][e.oldIndex] || null;
    el.insertBefore(e.item, ref);
};

/* ---------------- Media library picker (global modal) ---------------- */
Alpine.store('media', {
    open: false, items: [], page: 1, last: 1, q: '', loading: false, uploading: false, multiple: false, selected: [], cb: null, error: null,
    show(cb, multiple = false) { this.cb = cb; this.multiple = multiple; this.selected = []; this.open = true; this.page = 1; this.load(); },
    async load() {
        this.loading = true;
        const r = await fetch(`${window.EXYU_ADMIN.mediaPicker}?q=${encodeURIComponent(this.q)}&page=${this.page}`, { headers: { Accept: 'application/json' } });
        const d = await r.json();
        this.items = d.data; this.last = d.last_page; this.loading = false;
    },
    toggle(item) {
        if (!this.multiple) { this.cb && this.cb([item]); this.open = false; return; }
        const i = this.selected.findIndex((s) => s.id === item.id);
        i >= 0 ? this.selected.splice(i, 1) : this.selected.push(item);
    },
    isSelected(item) { return this.selected.some((s) => s.id === item.id); },
    confirm() { this.cb && this.cb(this.selected); this.open = false; },
    async upload(files) {
        this.uploading = true; this.error = null;
        for (const f of files) {
            const fd = new FormData(); fd.append('file', f);
            const r = await fetch(window.EXYU_ADMIN.mediaStore, { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' } });
            if (!r.ok) { const e = await r.json().catch(() => ({})); this.error = e.message || 'Upload nije uspeo.'; }
        }
        this.uploading = false; this.page = 1; this.load();
    },
});

/* Single/multi media field bound to hidden input(s). */
Alpine.data('mediaField', (initial = null, multiple = false) => ({
    items: Array.isArray(initial) ? initial : (initial ? [initial] : []),
    multiple,
    pick() { Alpine.store('media').show((sel) => { this.items = this.multiple ? [...this.items, ...sel.filter((s) => !this.items.some((i) => i.id === s.id))] : sel.slice(0, 1); this.$dispatch('media-changed'); }, this.multiple); },
    remove(i) { this.items.splice(i, 1); this.$dispatch('media-changed'); },
    get ids() { return this.items.map((i) => i.id); },
    init() {
        if (this.multiple && this.$refs.list) {
            const el = this.$refs.list;
            Sortable.create(el, { animation: 150, draggable: '.m-item', onEnd: (e) => { if (e.oldIndex === e.newIndex) return; revertDom(el, e, '.m-item'); const m = this.items.splice(e.oldIndex, 1)[0]; this.items.splice(e.newIndex, 0, m); } });
        }
    },
}));

/* ---------------- Rich text editor (Quill) ---------------- */
Alpine.data('richEditor', (initial = '') => ({
    html: initial || '',
    quill: null,
    init() {
        this.quill = new Quill(this.$refs.editor, {
            theme: 'snow',
            modules: {
                toolbar: {
                    container: [[{ header: [2, 3, 4, false] }], ['bold', 'italic', 'underline', 'strike'], [{ list: 'ordered' }, { list: 'bullet' }], ['blockquote', 'code-block'], [{ align: [] }], ['link', 'image', 'video'], ['clean']],
                    handlers: {
                        image: () => Alpine.store('media').show((sel) => {
                            const range = this.quill.getSelection(true);
                            sel.forEach((m) => this.quill.insertEmbed(range.index, 'image', m.url, 'user'));
                        }),
                    },
                },
            },
        });
        this.quill.root.innerHTML = this.html;
        this.quill.on('text-change', () => { this.html = this.quill.root.innerHTML === '<p><br></p>' ? '' : this.quill.root.innerHTML; this.$dispatch('content-changed'); });
    },
}));

/* ---------------- Drag & drop page builder ---------------- */
Alpine.data('pageBuilder', (initial = {}, locales = ['sr']) => ({
    locales,
    locale: locales[0],
    blocks: Object.fromEntries(locales.map((l) => [l, (initial[l] || []).map((b) => ({ id: b.id || uid(), type: b.type, data: b.data || {} }))])),
    adding: false,
    init() {
        this.$nextTick(() => this.bindSortable());
        this.$watch('locale', () => this.$nextTick(() => this.bindSortable()));
    },
    bindSortable() {
        const el = this.$el.querySelector(`[data-list="${this.locale}"]`);
        if (!el || el._sortable) return;
        el._sortable = Sortable.create(el, {
            handle: '.drag-handle', draggable: '.pb-block', animation: 150,
            onEnd: (e) => {
                if (e.oldIndex === e.newIndex) return;
                revertDom(el, e, '.pb-block');
                const list = this.blocks[this.locale];
                const moved = list.splice(e.oldIndex, 1)[0];
                list.splice(e.newIndex, 0, moved);
                this.$dispatch('content-changed');
            },
        });
    },
    defaults(type) {
        return { heading: { text: '', level: 'h2' }, text: { html: '' }, columns: { left: '', right: '' }, image: { media_id: null, caption: '', alt: '', link: '' }, quote: { text: '', author: '' },
            button: { label: '', url: '', style: 'accent', align: 'left' }, embed: { url: '', title: '' }, gallery: { gallery_id: '' }, articles: { title: '', count: 3, category_id: '' },
            chart: { count: 10 }, ad: { placement: 'article' }, legal_document: { document: 'privacy' }, html: { html: '' } }[type] || {};
    },
    add(type) { this.blocks[this.locale].push({ id: uid(), type, data: this.defaults(type) }); this.adding = false; this.$dispatch('content-changed'); },
    remove(i) { if (confirm('Ukloniti blok?')) { this.blocks[this.locale].splice(i, 1); this.$dispatch('content-changed'); } },
    duplicate(i) { const b = JSON.parse(JSON.stringify(this.blocks[this.locale][i])); b.id = uid(); this.blocks[this.locale].splice(i + 1, 0, b); },
    move(i, d) { const l = this.blocks[this.locale]; const j = i + d; if (j < 0 || j >= l.length) return; [l[i], l[j]] = [l[j], l[i]]; this.blocks[this.locale] = [...l]; },
    copyFrom(src) { if (confirm(`Kopirati sve blokove iz jezika ${src.toUpperCase()} u ${this.locale.toUpperCase()}? Postojeći blokovi biće zamenjeni.`)) { this.blocks[this.locale] = JSON.parse(JSON.stringify(this.blocks[src])).map((b) => ({ ...b, id: uid() })); } },
    get json() { return JSON.stringify(this.blocks); },
}));

/* ---------------- Generic sortable list → hidden order inputs ---------------- */
Alpine.data('sortableList', (url = null) => ({
    init() {
        Sortable.create(this.$el.querySelector('[data-sortable]') || this.$el, {
            handle: '.drag-handle', animation: 150,
            onEnd: async () => {
                if (!url) return;
                const ids = [...this.$el.querySelectorAll('[data-id]')].map((n) => n.dataset.id);
                await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' }, body: JSON.stringify({ order: ids }) });
                window.dispatchEvent(new CustomEvent('toast', { detail: 'Redosled sačuvan.' }));
            },
        });
    },
}));

/* ---------------- Menu builder (nested, 2 levels) ---------------- */
Alpine.data('menuBuilder', (initial = [], locales = ['sr']) => ({
    items: initial.map((i) => ({ ...i, _key: uid(), children: (i.children || []).map((c) => ({ ...c, _key: uid(), children: [] })) })),
    locales,
    blank() { return { _key: uid(), id: null, label: Object.fromEntries(this.locales.map((l) => [l, ''])), url: Object.fromEntries(this.locales.map((l) => [l, ''])), type: 'route', target: 'home', new_tab: false, is_active: true, children: [] }; },
    add() { this.items.push(this.blank()); },
    addChild(i) { this.items[i].children.push(this.blank()); },
    remove(list, i) { if (confirm('Ukloniti stavku?')) list.splice(i, 1); },
    up(list, i) { if (i > 0) { [list[i - 1], list[i]] = [list[i], list[i - 1]]; } },
    down(list, i) { if (i < list.length - 1) { [list[i + 1], list[i]] = [list[i], list[i + 1]]; } },
    indent(i) { if (i === 0) return; const it = this.items.splice(i, 1)[0]; this.items[i - 1].children.push(...[{ ...it, children: [] }], ...it.children); },
    outdent(pi, ci) { const it = this.items[pi].children.splice(ci, 1)[0]; this.items.splice(pi + 1, 0, { ...it, children: [] }); },
    get json() { return JSON.stringify(this.items); },
}));

/* ---------------- Autosave for content editors ---------------- */
Alpine.data('autosave', (url, seconds = 30) => ({
    dirty: false, saveMsg: '', timer: null,
    init() {
        if (!url) return;
        this.$el.addEventListener('input', () => (this.dirty = true));
        this.$el.addEventListener('content-changed', () => (this.dirty = true));
        this.timer = setInterval(() => this.save(), Math.max(10, seconds) * 1000);
        window.addEventListener('beforeunload', (e) => { if (this.dirty && !this.submitting) { e.preventDefault(); e.returnValue = ''; } });
        this.$el.addEventListener('submit', () => (this.submitting = true));
    },
    async save() {
        if (!this.dirty) return;
        const fd = new FormData(this.$el);
        fd.delete('_method');
        this.saveMsg = 'Automatsko čuvanje…';
        try {
            const r = await fetch(url, { method: 'POST', body: fd, headers: { Accept: 'application/json' } });
            const d = await r.json();
            this.saveMsg = r.ok ? `Nacrt automatski sačuvan u ${d.time}` : 'Autosave nije uspeo';
            if (r.ok) this.dirty = false;
        } catch (e) { this.saveMsg = 'Autosave nije uspeo (veza)'; }
    },
    destroy() { clearInterval(this.timer); },
}));

/* ---------------- Slug helper ---------------- */
window.exyuSlug = (s) => (s || '').toLowerCase()
    .replace(/đ/g, 'dj').replace(/[čć]/g, 'c').replace(/š/g, 's').replace(/ž/g, 'z')
    .normalize('NFD').replace(/[̀-ͯ]/g, '')
    .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 180);

/* ---------------- SEO analyzer ---------------- */
// Texts come translated from the admin layout (window.exyuAdminT); the Serbian source is the fallback.
const tr = (k, n) => String((window.exyuAdminT || {})[k] || k).replace(':n', n);
Alpine.data('seoCheck', () => ({
    checks(title, desc, keyword, slug, body) {
        const kw = (keyword || '').toLowerCase().trim();
        const t = (title || ''), d = (desc || ''), b = (body || '').replace(/<[^>]+>/g, ' ').toLowerCase();
        const words = b.split(/\s+/).filter(Boolean).length;
        const out = [
            [t.length >= 30 && t.length <= 65, tr('Dužina SEO naslova: :n (preporuka 30–65)', t.length)],
            [d.length >= 70 && d.length <= 160, tr('Dužina meta opisa: :n (preporuka 70–160)', d.length)],
        ];
        if (kw) {
            out.push([t.toLowerCase().includes(kw), tr('Ključna reč u naslovu')]);
            out.push([d.toLowerCase().includes(kw), tr('Ključna reč u meta opisu')]);
            out.push([(slug || '').includes(window.exyuSlug(kw)), tr('Ključna reč u URL-u')]);
            out.push([b.slice(0, 600).includes(kw), tr('Ključna reč na početku teksta')]);
        } else out.push([false, tr('Fokus ključna reč nije zadata')]);
        if (body !== undefined) out.push([words >= 300, tr('Dužina teksta: :n reči (preporuka 300+)', words)]);
        return out;
    },
}));

/* ---------------- Notification sound for moderation ---------------- */
window.exyuBeep = () => {
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        [880, 1320].forEach((f, i) => {
            const o = ctx.createOscillator(); const g = ctx.createGain();
            o.frequency.value = f; o.type = 'sine'; g.gain.setValueAtTime(0.0001, ctx.currentTime + i * 0.15);
            g.gain.exponentialRampToValueAtTime(0.25, ctx.currentTime + i * 0.15 + 0.02);
            g.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + i * 0.15 + 0.14);
            o.connect(g); g.connect(ctx.destination); o.start(ctx.currentTime + i * 0.15); o.stop(ctx.currentTime + i * 0.15 + 0.15);
        });
    } catch (e) {}
};

Alpine.data('toasts', () => ({
    list: [],
    init() { window.addEventListener('toast', (e) => this.push(e.detail)); },
    push(text) { const id = uid(); this.list.push({ id, text }); setTimeout(() => (this.list = this.list.filter((t) => t.id !== id)), 3500); },
}));

/* ---------------- Control Center: preferences (theme, density, text size) ---------------- */
const postJson = (url, body, method = 'POST') => fetch(url, { method, headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' }, body: JSON.stringify(body) });
Alpine.store('adminPrefs', {
    theme: (window.EXYU_PREFS || {}).theme || 'dark',
    density: (window.EXYU_PREFS || {}).density || 'comfortable',
    scale: (window.EXYU_PREFS || {}).scale || 1,
    apply() {
        const h = document.documentElement;
        const light = this.theme === 'light' || (this.theme === 'system' && window.matchMedia('(prefers-color-scheme: light)').matches);
        h.classList.toggle('a-light', light);
        h.classList.toggle('a-compact', this.density === 'compact');
        h.style.setProperty('--a-scale', this.scale);
        h.dataset.themePref = this.theme;
    },
    toggleTheme() { this.set({ theme: document.documentElement.classList.contains('a-light') ? 'dark' : 'light' }); },
    async set(v) {
        Object.assign(this, v); this.apply();
        const r = await postJson(window.EXYU_ADMIN.prefs, { theme: this.theme, density: this.density, scale: this.scale });
        if (!r.ok) window.dispatchEvent(new CustomEvent('toast', { detail: 'Podešavanje prikaza nije sačuvano.' }));
    },
});

/* ---------------- Global search (Ctrl+K) ---------------- */
Alpine.data('globalSearch', () => ({
    open: false, q: '', loading: false, error: null, groups: [], active: 0, timer: null,
    get flat() { return this.groups.flatMap((g) => g.items); },
    show() { this.open = true; this.$nextTick(() => this.$refs.input?.focus()); if (!this.q) this.fetch(); },
    close() { this.open = false; },
    input() { clearTimeout(this.timer); this.timer = setTimeout(() => this.fetch(), 180); },
    async fetch() {
        this.loading = true; this.error = null;
        try {
            const r = await fetch(`${window.EXYU_ADMIN.search}?q=${encodeURIComponent(this.q)}`, { headers: { Accept: 'application/json' } });
            if (!r.ok) throw new Error();
            this.groups = (await r.json()).groups; this.active = 0;
        } catch (e) { this.error = 'Pretraga trenutno nije dostupna.'; this.groups = []; }
        this.loading = false;
    },
    move(d) { const n = this.flat.length; if (!n) return; this.active = (this.active + d + n) % n; this.$nextTick(() => this.$el.querySelector('[data-active="true"]')?.scrollIntoView({ block: 'nearest' })); },
    go() { const it = this.flat[this.active]; if (it) window.location.href = it.url; },
    indexOf(item) { return this.flat.indexOf(item); },
}));

/* ---------------- Dashboard customisation (order + visibility, drag & drop) ---------------- */
Alpine.data('dashboardLayout', (url, order = [], hidden = []) => ({
    editing: false, order, hidden, saving: false,
    init() {
        const el = this.$refs.grid; if (!el) return;
        this.sortable = Sortable.create(el, { handle: '.widget-handle', draggable: '[data-widget]', animation: 150, disabled: true,
            onEnd: () => { this.order = [...el.querySelectorAll('[data-widget]')].map((n) => n.dataset.widget); } });
        this.$watch('editing', (v) => this.sortable.option('disabled', !v));
    },
    isHidden(k) { return this.hidden.includes(k); },
    toggle(k) { this.hidden = this.isHidden(k) ? this.hidden.filter((x) => x !== k) : [...this.hidden, k]; },
    async save() {
        this.saving = true;
        const r = await postJson(url, { order: this.order.length ? this.order : [...this.$refs.grid.querySelectorAll('[data-widget]')].map((n) => n.dataset.widget), hidden: this.hidden });
        this.saving = false;
        if (r.ok) { window.location.reload(); } else { window.dispatchEvent(new CustomEvent('toast', { detail: 'Raspored nije sačuvan.' })); }
    },
}));

/* ---------------- Bulk selection for tables ---------------- */
Alpine.data('bulkSelect', () => ({
    ids: [],
    get count() { return this.ids.length; },
    all(e) { this.ids = e.target.checked ? [...this.$root.querySelectorAll('input[data-bulk-id]')].map((c) => c.value) : []; },
}));

/* Forms with data-confirm ask before submitting (destructive actions). */
document.addEventListener('submit', (e) => {
    const f = e.target;
    const msg = f.dataset?.confirm || e.submitter?.dataset?.confirm;
    if (msg && !window.confirm(msg)) { e.preventDefault(); e.stopImmediatePropagation(); }
}, true);

Livewire.start();
