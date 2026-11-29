/*
 * Service worker KARAKSA WASTE.
 * Sengaja sangat terbatas: hanya menyimpan berkas statis (aset build dan ikon) agar aplikasi
 * cepat dimuat, serta halaman "offline". Halaman dan data aplikasi TIDAK pernah disimpan,
 * jadi tidak ada data sensitif di cache perangkat dan tidak ada transaksi offline.
 */
const VERSION = 'kw-v2';
const STATIC_CACHE = VERSION + '-static';
const OFFLINE_URL = '/offline.html';
const PRECACHE = [OFFLINE_URL, '/icons/icon-192.png', '/icons/icon-512.png', '/images/logo-karaksa.png'];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(STATIC_CACHE).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k.indexOf('kw-') === 0 && k !== STATIC_CACHE).map((k) => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    if (url.origin !== self.location.origin) {
        return;
    }

    // Pindah halaman: selalu ke jaringan; bila putus, tampilkan halaman offline (bukan isi halaman lama).
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match(OFFLINE_URL)));
        return;
    }

    // Berkas statis publik saja.
    if (url.pathname.indexOf('/build/') === 0 || url.pathname.indexOf('/icons/') === 0 || url.pathname.indexOf('/images/') === 0) {
        event.respondWith(
            caches.match(request).then((cached) => {
                if (cached) {
                    return cached;
                }

                return fetch(request).then((response) => {
                    if (response && response.ok) {
                        const copy = response.clone();
                        caches.open(STATIC_CACHE).then((cache) => cache.put(request, copy));
                    }

                    return response;
                });
            })
        );
    }
});
