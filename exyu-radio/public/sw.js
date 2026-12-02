/* ExYu Radio service worker – caches the app shell and static assets, never the audio stream or API. */
const VERSION = 'exyu-v1';
const SHELL = ['/offline', '/brand/logo-square-dark.svg', '/brand/favicon.svg', '/brand/app-icon-192.png'];

self.addEventListener('install', (e) => {
    e.waitUntil(caches.open(VERSION).then((c) => c.addAll(SHELL)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
    e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== VERSION).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});

self.addEventListener('fetch', (e) => {
    const req = e.request;
    const url = new URL(req.url);
    if (req.method !== 'GET' || url.origin !== location.origin) return; // streams live on another host
    if (url.pathname.startsWith('/admin') || url.pathname.startsWith('/api/') || url.pathname.startsWith('/livewire') || url.pathname.startsWith('/install')) return;
    if (req.headers.get('accept')?.includes('audio')) return;

    // Static assets: cache-first
    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/brand/') || url.pathname.startsWith('/uploads/')) {
        e.respondWith(caches.match(req).then((hit) => hit || fetch(req).then((res) => {
            if (res.ok) { const copy = res.clone(); caches.open(VERSION).then((c) => c.put(req, copy)); }
            return res;
        })));
        return;
    }
    // Pages: network-first with offline fallback
    if (req.mode === 'navigate') {
        e.respondWith(fetch(req).catch(() => caches.match('/offline')));
    }
});
