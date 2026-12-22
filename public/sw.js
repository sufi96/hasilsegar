// Only shows a friendly page when there is no connection. Pages with private data are never stored.
const CACHE = 'hasilsegar-offline-v1';

self.addEventListener('install', (event) => event.waitUntil(caches.open(CACHE).then((c) => c.addAll(['/offline.html', '/logo.svg'])).then(() => self.skipWaiting())));
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));
self.addEventListener('fetch', (event) => {
    if (event.request.mode === 'navigate') {
        event.respondWith(fetch(event.request).catch(() => caches.match('/offline.html')));
    }
});
