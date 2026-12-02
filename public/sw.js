// Nunca guarda HTML, respuestas de la API ni nada con sesión: las páginas siempre van a la red.
// Al cambiar este archivo, sube VERSION para que se borren las cachés viejas.

const VERSION = 'v2';
const SHELL_CACHE = `apacheta-shell-${VERSION}`;
const ASSETS_CACHE = 'apacheta-assets';
const MAX_ASSETS = 80; // tope de archivos en ASSETS_CACHE: cada deploy agrega JS/CSS con hash nuevo
const OFFLINE_URL = '/offline.html';
const SHELL = [
    OFFLINE_URL,
    '/images/base/logo.svg',
    '/images/base/encuentra.webp',
    '/images/base/favicon/favicon.svg',
    '/fonts/lato-latin-400.woff2',
    '/fonts/lato-latin-700.woff2',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(SHELL_CACHE)
            .then((cache) => cache.addAll(SHELL.map((url) => new Request(url, { cache: 'reload' }))))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const keep = [SHELL_CACHE, ASSETS_CACHE];
        const names = await caches.keys();
        await Promise.all(names.filter((name) => name.startsWith('apacheta-') && !keep.includes(name))
            .map((name) => caches.delete(name)));
        if (self.registration.navigationPreload) await self.registration.navigationPreload.enable();
        await self.clients.claim();
    })());
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    // Google Fonts: se pide con CORS (la hoja llega por @import o <link> sin CORS, y una respuesta opaca no se guarda)
    if (url.origin === 'https://fonts.gstatic.com' || url.origin === 'https://fonts.googleapis.com') {
        const corsRequest = new Request(request.url, { mode: 'cors', credentials: 'omit' });
        event.respondWith(url.origin === 'https://fonts.gstatic.com'
            ? cacheFirst(corsRequest)
            : staleWhileRevalidate(event, corsRequest));
        return;
    }
    if (url.origin !== self.location.origin) return;

    if (request.mode === 'navigate') {
        event.respondWith(networkOrOffline(event));
    } else if (url.pathname.startsWith('/build/assets/')) {
        event.respondWith(cacheFirst(request));
    } else if (url.pathname.startsWith('/images/')) {
        event.respondWith(staleWhileRevalidate(event, request));
    }
});

async function networkOrOffline(event) {
    try {
        return (await event.preloadResponse) || (await fetch(event.request));
    } catch {
        return (await caches.match(OFFLINE_URL, { cacheName: SHELL_CACHE })) || Response.error();
    }
}

async function cacheFirst(request) {
    const cached = await caches.match(request, { cacheName: ASSETS_CACHE });
    if (cached) return cached;
    const response = await fetch(request);
    await store(request, response);
    return response;
}

async function staleWhileRevalidate(event, request) {
    const cached = await caches.match(request);
    const network = fetch(request)
        .then(async (response) => {
            await store(request, response);
            return response;
        })
        .catch(() => cached || Response.error());
    if (cached) {
        event.waitUntil(network);
        return cached;
    }
    return network;
}

// Nunca respuestas opacas: no se sabe qué traen ni si son un error
async function store(request, response) {
    if (!response.ok || !['basic', 'cors'].includes(response.type) || response.headers.has('Set-Cookie')) return;
    const cache = await caches.open(ASSETS_CACHE);
    await cache.put(request, response.clone());
    const keys = await cache.keys();
    for (const key of keys.slice(0, Math.max(0, keys.length - MAX_ASSETS))) await cache.delete(key);
}
