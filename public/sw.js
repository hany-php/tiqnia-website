/**
 * Tiqnia PWA Service Worker
 *
 * Security & correctness invariants:
 * - Never caches non-GET requests (POST/PUT/PATCH/DELETE).
 * - Never caches authenticated admin HTML, Livewire responses, CSRF-bound forms,
 *   or mutable store cart/checkout/order pages.
 * - Uses Network-Only + offline fallback for admin & sensitive routes so `/admin`
 *   stays live and consistent inside the installed PWA without leaking session HTML.
 * - Uses Network-First for public read-only pages, Cache-First for immutable Vite
 *   build assets, and Stale-While-Revalidate for brand/PWA/Filament static assets.
 */

const STATIC_CACHE = 'tiqnia-static-v1';
const RUNTIME_CACHE = 'tiqnia-runtime-v1';

const PRECACHE_URLS = [
  '/offline',
  '/en/offline',
  '/images/brand/logo.png',
  '/images/brand/favicon.png',
  '/images/pwa/icon-192.png',
  '/images/pwa/icon-512.png',
  '/images/pwa/apple-touch-icon.png',
];

const NEVER_CACHE_PREFIXES = [
  '/admin',
  '/livewire',
  '/cart',
  '/en/cart',
  '/checkout',
  '/en/checkout',
  '/order/',
  '/en/order/',
  '/track-order',
  '/en/track-order',
  '/wishlist',
  '/en/wishlist',
  '/compare',
  '/en/compare',
  '/warranty',
  '/en/warranty',
  '/stock-alerts/',
  '/en/stock-alerts/',
  '/account',
  '/en/account',
  '/analytics/',
  '/contact',
  '/en/contact',
  '/manifest.webmanifest',
  '/en/manifest.webmanifest',
  '/sw.js',
  '/up',
];

const IMMUTABLE_PREFIXES = [
  '/build/',
];

const STATIC_ASSET_PREFIXES = [
  '/images/brand/',
  '/images/pwa/',
  '/fonts/',
  '/css/filament/',
  '/js/filament/',
  '/fonts/filament/',
];

function matchesAnyPrefix(pathname, prefixes) {
  return prefixes.some((prefix) => pathname === prefix || pathname.startsWith(prefix));
}

function isSensitivePath(pathname) {
  return matchesAnyPrefix(pathname, NEVER_CACHE_PREFIXES);
}

function isCacheableResponse(response) {
  if (!response || !response.ok || response.type !== 'basic') {
    return false;
  }

  const cacheControl = response.headers.get('Cache-Control') || '';
  if (cacheControl.includes('no-store') || cacheControl.includes('private')) {
    return false;
  }

  return true;
}

function offlineFallbackFor(pathname) {
  return pathname === '/en' || pathname.startsWith('/en/')
    ? '/en/offline'
    : '/offline';
}

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(STATIC_CACHE)
      .then((cache) => Promise.allSettled(
        PRECACHE_URLS.map((url) => cache.add(new Request(url, { credentials: 'same-origin' }))),
      ))
      .then(() => self.skipWaiting()),
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(
        keys
          .filter((key) => key !== STATIC_CACHE && key !== RUNTIME_CACHE)
          .map((key) => caches.delete(key)),
      ))
      .then(() => self.clients.claim()),
  );
});

self.addEventListener('fetch', (event) => {
  const { request } = event;

  if (request.method !== 'GET') {
    return;
  }

  const url = new URL(request.url);
  if (url.origin !== self.location.origin) {
    return;
  }

  const { pathname } = url;

  // 1. Navigation requests (HTML documents)
  if (request.mode === 'navigate') {
    if (isSensitivePath(pathname)) {
      // Network-only for admin, cart, checkout, order, contact — fallback to /offline only on network failure.
      event.respondWith(
        fetch(request).catch(async () => {
          const fallback = await caches.match(offlineFallbackFor(pathname));
          return fallback || new Response('Offline', { status: 503, statusText: 'Service Unavailable' });
        }),
      );
      return;
    }

    // Network-First for public read-only pages, with offline fallback.
    event.respondWith(
      fetch(request)
        .then((response) => {
          if (isCacheableResponse(response)) {
            const copy = response.clone();
            event.waitUntil(
              caches.open(RUNTIME_CACHE).then((cache) => cache.put(request, copy)),
            );
          }
          return response;
        })
        .catch(async () => {
          const cached = await caches.match(request);
          if (cached) {
            return cached;
          }
          const fallback = await caches.match(offlineFallbackFor(pathname));
          return fallback || new Response('Offline', { status: 503, statusText: 'Service Unavailable' });
        }),
    );
    return;
  }

  // 2. Skip caching for sensitive non-navigation API/Livewire endpoints.
  if (isSensitivePath(pathname)) {
    return;
  }

  // 3. Cache-First for content-hashed Vite build assets.
  if (matchesAnyPrefix(pathname, IMMUTABLE_PREFIXES)) {
    event.respondWith(
      caches.match(request).then((cached) => {
        if (cached) {
          return cached;
        }
        return fetch(request).then((response) => {
          if (isCacheableResponse(response)) {
            const copy = response.clone();
            event.waitUntil(
              caches.open(STATIC_CACHE).then((cache) => cache.put(request, copy)),
            );
          }
          return response;
        });
      }),
    );
    return;
  }

  // 4. Stale-While-Revalidate for brand/PWA icons, fonts, and Filament static CSS/JS.
  if (matchesAnyPrefix(pathname, STATIC_ASSET_PREFIXES)) {
    event.respondWith(
      caches.open(STATIC_CACHE).then(async (cache) => {
        const cached = await cache.match(request);
        const networkPromise = fetch(request)
          .then((response) => {
            if (isCacheableResponse(response)) {
              cache.put(request, response.clone());
            }
            return response;
          })
          .catch(() => cached);

        return cached || networkPromise;
      }),
    );
  }
});
