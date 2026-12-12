/*
 * Service worker LoyerPro — cache PRUDENT :
 *  - fichiers statiques versionnés de Vite (/build/assets/…) : servis depuis le cache (rapide sur réseau lent) ;
 *  - page hors ligne (/offline.html) : affichée quand une page ne peut pas être chargée faute de réseau ;
 *  - TOUT LE RESTE passe directement par le réseau, sans jamais être mis en cache :
 *    pages de l'application (données privées), Livewire, paiements (/payer), quittances (/q), exports, webhooks.
 * Changer VERSION à chaque modification de ce fichier ou de offline.html.
 */
const VERSION = 'v1';
const CORE_CACHE = `loyerpro-core-${VERSION}`;
const ASSET_CACHE = 'loyerpro-assets';
const OFFLINE_URL = '/offline.html';
const MAX_ASSETS = 60;

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CORE_CACHE)
            .then((cache) => cache.add(new Request(OFFLINE_URL, { cache: 'reload' })))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const keep = [CORE_CACHE, ASSET_CACHE];
        const names = await caches.keys();
        await Promise.all(names.filter((name) => name.startsWith('loyerpro-') && !keep.includes(name)).map((name) => caches.delete(name)));
        if (self.registration.navigationPreload) await self.registration.navigationPreload.enable();
        await self.clients.claim();
    })());
});

async function trimAssets() {
    const cache = await caches.open(ASSET_CACHE);
    const keys = await cache.keys();
    // Les plus anciens d'abord : on retire les fichiers des versions précédentes de l'app.
    await Promise.all(keys.slice(0, Math.max(0, keys.length - MAX_ASSETS)).map((key) => cache.delete(key)));
}

async function cacheFirst(request) {
    const cache = await caches.open(ASSET_CACHE);
    const cached = await cache.match(request);
    if (cached) return cached;

    const response = await fetch(request);
    if (response.ok && response.type === 'basic') {
        await cache.put(request, response.clone());
        trimAssets();
    }
    return response;
}

async function networkWithOfflineFallback(event) {
    try {
        const preloaded = await event.preloadResponse;
        if (preloaded) return preloaded;
        return await fetch(event.request);
    } catch (error) {
        const offline = await caches.match(OFFLINE_URL);
        return offline || Response.error();
    }
}

self.addEventListener('fetch', (event) => {
    const { request } = event;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    // Pages : toujours le réseau (jamais de cache), page hors ligne si pas de connexion.
    if (request.mode === 'navigate') {
        event.respondWith(networkWithOfflineFallback(event));
        return;
    }

    // Fichiers statiques au nom versionné (CSS, JS, polices) : jamais modifiés, donc sûrs à garder.
    if (url.pathname.startsWith('/build/assets/')) {
        event.respondWith(cacheFirst(request));
    }
    // Le reste (Livewire, manifest, PDF, exports…) : comportement normal du navigateur.
});
