/**
 * Devioz Store — Service Worker PWA (v1)
 * Estrategia segura para aplicación PHP autenticada:
 * - Navegación HTML: Network-First con fallback a offline.html (nunca cachea sesiones/CSRF).
 * - Assets estáticos del mismo origen: Stale-While-Revalidate.
 * - APIs, SSE (/stream), autenticación y peticiones POST/PUT/DELETE: siempre directo a red.
 */

const CACHE_VERSION = 'devioz-store-static-v2';
const OFFLINE_URL = './offline.html';

const PRECACHE_ASSETS = [
    './offline.html',
    './manifest.webmanifest',
    './css/custom.css',
    './css/design-system.css',
    './js/app.js',
    './images/devioz-icon.png',
    './images/icons/icon-192.png',
    './images/icons/icon-512.png'
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_VERSION)
            .then((cache) => cache.addAll(PRECACHE_ASSETS))
            .catch(() => Promise.resolve())
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys
                    .filter((key) => (key.startsWith('devioz24-') || key.startsWith('devioz-store-')) && key !== CACHE_VERSION)
                    .map((key) => caches.delete(key))
            ))
            .then(() => self.clients.claim())
    );
});

function isStaticAsset(pathname) {
    return /\.(?:css|js|png|jpg|jpeg|webp|svg|ico|woff2?|ttf|webmanifest)$/i.test(pathname);
}

function isBypassedPath(pathname) {
    return /\/(api|login|logout|register|stream|preview-link)(\/|$)/i.test(pathname);
}

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;
    if (isBypassedPath(url.pathname)) return;

    // 1. Navegación HTML: Network-First con fallback a offline.html
    if (req.mode === 'navigate') {
        event.respondWith(
            fetch(req).catch(() => caches.match(OFFLINE_URL))
        );
        return;
    }

    // 2. Assets estáticos: Stale-While-Revalidate
    if (isStaticAsset(url.pathname)) {
        event.respondWith(
            caches.match(req).then((cached) => {
                const networkFetch = fetch(req)
                    .then((response) => {
                        if (response && response.status === 200 && response.type === 'basic') {
                            const clone = response.clone();
                            caches.open(CACHE_VERSION).then((cache) => cache.put(req, clone));
                        }
                        return response;
                    })
                    .catch(() => cached);

                return cached || networkFetch;
            })
        );
    }
});
