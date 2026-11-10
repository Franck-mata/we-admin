const CACHE_NAME = 'weadmin-v1.0';
const OFFLINE_URL = '/offline';

const PRECACHE_ASSETS = [
    OFFLINE_URL,
    '/images/logo.png',
    '/vendor/qrcode.min.js',
    '/vendor/chart.umd.min.js',
    '/vendor/html5-qrcode.min.js'
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(PRECACHE_ASSETS);
        })
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => {
            return Promise.all(
                keys.map((key) => {
                    if (key !== CACHE_NAME) {
                        return caches.delete(key);
                    }
                })
            );
        })
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    const url = new URL(event.request.url);

    // 1. NE JAMAIS METTRE EN CACHE les requêtes API ni les requêtes POST/PATCH/DELETE
    if (url.pathname.startsWith('/api/') || event.request.method !== 'GET') {
        return;
    }

    // 2. Fichiers statiques versionnés (build, vendor, images) : Cache-first
    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/vendor/') || url.pathname.startsWith('/images/')) {
        event.respondWith(
            caches.match(event.request).then((cachedResponse) => {
                if (cachedResponse) {
                    return cachedResponse;
                }
                return fetch(event.request).then((networkResponse) => {
                    if (networkResponse && networkResponse.status === 200) {
                        const responseToCache = networkResponse.clone();
                        caches.open(CACHE_NAME).then((cache) => {
                            cache.put(event.request, responseToCache);
                        });
                    }
                    return networkResponse;
                });
            })
        );
        return;
    }

    // 3. Pages HTML de navigation : Network-first avec repli /offline
    if (event.request.mode === 'navigate') {
        event.respondWith(
            fetch(event.request).catch(() => {
                return caches.match(OFFLINE_URL);
            })
        );
    }
});

