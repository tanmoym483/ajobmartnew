/* AjobMart service worker. Bump VERSION on every release to refresh caches. */
const VERSION = 'v1';
const STATIC_CACHE = 'aj-static-' + VERSION;
const PAGE_CACHE = 'aj-pages-' + VERSION;
const OFFLINE_URL = '/offline.html';

// Never cache or intercept these (cart, checkout, auth, payments, admin, APIs).
// Edit the list to match your real routes.
const BYPASS = [
  '/cart', '/checkout', '/buy-now', '/login', '/register', '/logout',
  '/account', '/orders', '/payment', '/pay', '/api', '/admin', '/csrf'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(STATIC_CACHE).then((c) =>
      c.addAll([OFFLINE_URL, '/icons/icon-192.png', '/icons/icon-512.png'])
    ).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(
        keys.filter((k) => k.startsWith('aj-') && k !== STATIC_CACHE && k !== PAGE_CACHE)
            .map((k) => caches.delete(k))
      ))
      .then(() => self.clients.claim())
  );
});

function bypass(url) {
  return BYPASS.some((p) => url.pathname === p || url.pathname.startsWith(p + '/') || url.pathname.startsWith(p + '?'));
}

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;                 // never touch POST (forms, payments)
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;  // ignore gateways, CDNs, analytics
  if (url.pathname === '/sw.js' || bypass(url)) return;

  // Pages: network first, offline fallback. Pages are NOT stored (CSRF tokens, carts, prices).
  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).catch(() => caches.match(OFFLINE_URL))
    );
    return;
  }

  // Static files and images: stale-while-revalidate.
  if (['style', 'script', 'image', 'font'].includes(req.destination)) {
    event.respondWith(
      caches.open(STATIC_CACHE).then(async (cache) => {
        const cached = await cache.match(req);
        const network = fetch(req).then((res) => {
          if (res && res.status === 200) cache.put(req, res.clone());
          return res;
        }).catch(() => cached);
        return cached || network;
      })
    );
  }
});

self.addEventListener('push', (event) => {
  let data = {};
  try { data = event.data ? event.data.json() : {}; }
  catch (e) { data = { body: event.data ? event.data.text() : '' }; }

  event.waitUntil(
    self.registration.showNotification(data.title || 'AjobMart', {
      body: data.body || '',
      icon: '/icons/icon-192.png',
      badge: '/icons/badge-72.png',   // small white-on-transparent PNG, 72x72
      image: data.image || undefined,
      tag: data.tag || undefined,     // same tag replaces the older notification
      data: { url: data.url || '/' }
    })
  );
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const target = new URL(event.notification.data.url || '/', self.location.origin).href;
  event.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true }).then((list) => {
      for (const c of list) {
        if (c.url.startsWith(self.location.origin) && 'focus' in c) {
          c.navigate(target);
          return c.focus();
        }
      }
      return clients.openWindow(target);
    })
  );
});
