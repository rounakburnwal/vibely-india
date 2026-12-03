const VIBELY_CACHE = 'vibely-shell-neutral-art-v1';
const scopeUrl = self.registration?.scope || self.location.origin + '/';
const scopedUrl = (path) => new URL(path, scopeUrl).toString();
const SHELL_ASSETS = [
  'assets/css/app.css',
  'assets/js/app.js',
  'assets/icons/vibely-logo.png',
  'splash',
  'onboarding'
].map(scopedUrl);
const FALLBACK_URL = scopedUrl('splash');

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(VIBELY_CACHE).then((cache) => cache.addAll(SHELL_ASSETS)).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) => Promise.all(keys.filter((key) => key !== VIBELY_CACHE).map((key) => caches.delete(key)))).then(() => self.clients.claim())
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

  if (url.pathname.includes('/api/') || url.pathname.includes('/uploads/') ||
      url.pathname.includes('/storage/') || url.pathname.endsWith('/chat-media')) {
    return;
  }

  event.respondWith(
    caches.match(request).then((cached) => cached || fetch(request).then((response) => {
      if (response.ok && (url.pathname.includes('/assets/') || url.pathname.endsWith('/manifest.webmanifest'))) {
        const clone = response.clone();
        caches.open(VIBELY_CACHE).then((cache) => cache.put(request, clone));
      }
      return response;
    }).catch(() => caches.match(FALLBACK_URL)))
  );
});
