// Service worker de Apacheta. Hace la app instalable y muestra una página propia sin conexión.
//
// Qué guarda en el equipo (y nada más):
//   - la página sin conexión y lo que usa (logo, foto, ícono), al instalarse;
//   - /build/assets/*: JS y CSS compilados. Llevan un hash en el nombre, nunca cambian: primero la caché;
//   - /images/*: fotos y logos fijos del sitio: se muestran de la caché y se actualizan por detrás;
//   - Google Fonts (Lato y los íconos): públicas; la hoja se revalida por detrás y los archivos de fuente no cambian.
// Nunca guarda HTML, respuestas de la API ni nada con sesión: las páginas siempre se piden a la red, y si no hay red se
// muestra offline.html. Guardar sectores para usarlos sin señal es la etapa siguiente.
//
// Al cambiar este archivo, sube VERSION: el navegador instala el nuevo y se borran las cachés viejas.

const VERSION = 'v1';
const SHELL_CACHE = `apacheta-shell-${VERSION}`;
const ASSETS_CACHE = 'apacheta-assets';
const MAX_ASSETS = 80; // tope de archivos en ASSETS_CACHE: cada deploy agrega JS/CSS con hash nuevo
const OFFLINE_URL = '/offline.html';
const SHELL = [OFFLINE_URL, '/images/base/logo.svg', '/images/base/encuentra.webp', '/images/base/favicon/favicon.svg'];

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
    if (url.origin !== self.location.origin) return; // R2, mapas y el resto de afuera: los maneja el navegador

    if (request.mode === 'navigate') {
        event.respondWith(networkOrOffline(event));
    } else if (url.pathname.startsWith('/build/assets/')) {
        event.respondWith(cacheFirst(request));
    } else if (url.pathname.startsWith('/images/')) {
        event.respondWith(staleWhileRevalidate(event, request));
    }
    // Todo lo demás (fetch del sitio, Turbo, /api…) va a la red sin pasar por aquí
});

// Páginas: siempre de la red (nunca se guardan); sin red, la página sin conexión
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

// Solo respuestas completas, sin cookies: del propio sitio (basic) o de Google Fonts con CORS (cors). Nunca opacas
// (de otro sitio sin CORS: no se sabe qué traen ni si son un error)
async function store(request, response) {
    if (!response.ok || !['basic', 'cors'].includes(response.type) || response.headers.has('Set-Cookie')) return;
    const cache = await caches.open(ASSETS_CACHE);
    await cache.put(request, response.clone());
    const keys = await cache.keys();
    for (const key of keys.slice(0, Math.max(0, keys.length - MAX_ASSETS))) await cache.delete(key);
}
