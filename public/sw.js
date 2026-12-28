/* AjobMart service worker. Bump VERSION on every release to refresh caches. */
const VERSION = 'v8';
const STATIC_CACHE = 'aj-static-' + VERSION;
const PAGE_CACHE = 'aj-pages-' + VERSION;
const OFFLINE_URL = '/offline.html';


// Never cache or intercept these (cart, checkout, auth, payments, admin, APIs).
// Edit the list to match your real routes.
const BYPASS = [
    '/cart',
    '/checkout',
    '/buy-now',

    '/login',
    '/register',
    '/logout',
    '/auth',

    '/account',
    '/customer',
    '/orders',

    '/payment',
    '/pay',
    '/razorpay',

    '/api',
    '/admin',
    '/shipping-admin',
    '/csrf'
];

/* ---------- Background sync config ---------- */
const SYNC_TAG = 'aj-outbox';
// Only POSTs to these paths may be queued and replayed later.
// Keep payments, checkout and orders OUT of this list. Replaying them is unsafe.
const SYNC_ALLOW = ['/wishlist', '/api/wishlist', '/api/reviews', '/api/notify-me', '/contact'];
const SYNC_MAX_AGE = 24 * 60 * 60 * 1000; // drop queued items older than 24h
const SYNC_MAX_ATTEMPTS = 5;              // server-error retries before giving up
// Optional: endpoint returning {"token":"..."} so replays get a fresh CSRF token.
// Leave null if your forms don't need one.
const CSRF_URL = null;                    // e.g. '/csrf'
const CSRF_HEADER = 'X-CSRF-Token';


self.addEventListener('install', (event) => {
    event.waitUntil(
        (async () => {
            const cache = await caches.open(STATIC_CACHE);

            // Offline page is essential.
            const offlineResponse = await fetch(OFFLINE_URL, {
                cache: 'no-store'
            });

            if (!offlineResponse.ok) {
                throw new Error(
                    'Offline page failed: HTTP ' + offlineResponse.status
                );
            }

            await cache.put(OFFLINE_URL, new Response(await offlineResponse.blob(), {
                status: 200,
                headers: { 'Content-Type': 'text/html; charset=utf-8' }
            }));

            // Icons are optional. Their failure must not stop installation.
            const optionalAssets = [
                '/icons/icon-192.png',
                '/icons/icon-512.png'
            ];

            for (const asset of optionalAssets) {
                try {
                    const response = await fetch(asset, {
                        cache: 'no-store'
                    });

                    if (response.ok) {
                        await cache.put(asset, response);
                    } else {
                        console.warn(
                            'Optional asset unavailable:',
                            asset,
                            response.status
                        );
                    }
                } catch (error) {
                    console.warn('Asset caching failed:', asset, error);
                }
            }

            console.log('AjobMart offline cache installed:', STATIC_CACHE);

            await self.skipWaiting();
        })()
    );
});



self.addEventListener('activate', (event) => {
    event.waitUntil(
        (async () => {
            const keys = await caches.keys();

            await Promise.all(
                keys.filter(
                    key =>
                        key.startsWith('aj-') &&
                        key !== STATIC_CACHE &&
                        key !== PAGE_CACHE
                ).map(key => caches.delete(key))
            );

            await self.clients.claim();

            console.log('AjobMart Service Worker claimed clients:', self.registration.scope);
        })()
    );
});


function bypass(url) {
  return BYPASS.some((p) => url.pathname === p || url.pathname.startsWith(p + '/') || url.pathname.startsWith(p + '?'));
}

function syncAllowed(url) {
  return SYNC_ALLOW.some((p) => url.pathname === p || url.pathname.startsWith(p + '/'));
}

/* ---------- Outbox (IndexedDB) ---------- */
function openDb() {
  return new Promise((resolve, reject) => {
    const r = indexedDB.open('aj-sync', 1);
    r.onupgradeneeded = () => r.result.createObjectStore('outbox', { keyPath: 'id', autoIncrement: true });
    r.onsuccess = () => resolve(r.result);
    r.onerror = () => reject(r.error);
  });
}

function outbox(mode, fn) {
  return openDb().then((db) => new Promise((resolve, reject) => {
    const tx = db.transaction('outbox', mode);
    const req = fn(tx.objectStore('outbox'));
    tx.oncomplete = () => { db.close(); resolve(req.result); };
    tx.onerror = tx.onabort = () => { db.close(); reject(tx.error); };
  }));
}

const outboxAdd = (item) => outbox('readwrite', (s) => s.add(item));
const outboxPut = (item) => outbox('readwrite', (s) => s.put(item));
const outboxDelete = (id) => outbox('readwrite', (s) => s.delete(id));
const outboxAll = () => outbox('readonly', (s) => s.getAll());

async function registerSync() {
  if (self.registration.sync) {
    try { await self.registration.sync.register(SYNC_TAG); } catch (e) { /* flushed on 'online' instead */ }
  }
}

async function broadcast(msg) {
  const list = await clients.matchAll({ type: 'window', includeUncontrolled: true });
  list.forEach((c) => c.postMessage(msg));
}

// Opt-in: the page sends the header "X-AJ-Sync: 1". If the network call fails,
// the request is queued and the page gets a 202 {"queued":true}.
async function handleSyncable(req) {
  const copy = req.clone();
  try {
    return await fetch(req);
  } catch (err) {
    const headers = {};
    copy.headers.forEach((v, k) => { if (k !== 'x-aj-sync') headers[k] = v; });
    await outboxAdd({
      url: copy.url,
      method: 'POST',
      headers,
      body: await copy.text(),   // JSON or urlencoded. File uploads are not supported.
      queuedAt: Date.now(),
      attempts: 0
    });
    await registerSync();
    return new Response(JSON.stringify({ queued: true }), {
      status: 202,
      headers: { 'Content-Type': 'application/json' }
    });
  }
}

let flushing = null;
function flushOutbox() {
  if (!flushing) flushing = doFlush().finally(() => { flushing = null; });
  return flushing;
}

async function doFlush() {
  const items = await outboxAll();
  let retry = false;
  let csrf = null;

  for (const item of items) {
    if (Date.now() - item.queuedAt > SYNC_MAX_AGE || item.attempts >= SYNC_MAX_ATTEMPTS) {
      await outboxDelete(item.id);
      await broadcast({ type: 'aj-sync-failed', url: item.url });
      continue;
    }
    try {
      const headers = Object.assign({}, item.headers);
      if (CSRF_URL) {
        if (!csrf) {
          const r = await fetch(CSRF_URL, { credentials: 'same-origin', cache: 'no-store' });
          csrf = (await r.json()).token;
        }
        headers[CSRF_HEADER] = csrf;
      }
      const res = await fetch(item.url, {
        method: item.method, headers, body: item.body, credentials: 'same-origin'
      });
      const clientError = res.status >= 400 && res.status < 500 && res.status !== 408 && res.status !== 429;
      if (res.ok || clientError) {
        // Done, or the server rejected it for good (validation, auth). Retrying won't help.
        await outboxDelete(item.id);
        await broadcast({ type: 'aj-sync-done', url: item.url, status: res.status });
      } else {
        item.attempts++;                // 5xx, 408, 429: try again later
        await outboxPut(item);
        retry = true;
      }
    } catch (err) {
      retry = true;                     // still offline: keep it, don't count an attempt
    }
  }
  if (retry) throw new Error('outbox-retry'); // makes the browser reschedule the sync
}

self.addEventListener('sync', (event) => {
  if (event.tag === SYNC_TAG) event.waitUntil(flushOutbox());
});

/* ---------- Periodic background sync ---------- */
// Chromium only, and only for an installed PWA. The browser decides the real timing
// (minInterval is a floor, not a schedule). Registered from the page, see the snippet.
// Refreshes assets into the static cache. Don't list pages or price/stock/cart data here.
const PERIODIC_TAG = 'aj-refresh';
const PERIODIC_URLS = [
  '/offline.html'
  // '/css/megadeals.css', '/img/deals-banner.jpg'
];

async function refreshStatic() {
  const cache = await caches.open(STATIC_CACHE);
  await Promise.all(PERIODIC_URLS.map(async (u) => {
    try {
      const res = await fetch(u, { cache: 'no-store' });
      if (res && res.status === 200) await cache.put(u, res);
    } catch (e) { /* keep the old copy */ }
  }));
}

self.addEventListener('periodicsync', (event) => {
  if (event.tag === PERIODIC_TAG) {
    event.waitUntil(Promise.all([
      refreshStatic(),
      flushOutbox().catch(() => {})   // also clears anything left in the outbox
    ]));
  }
});

// Fallback for browsers without Background Sync (Safari, Firefox): the page asks for a flush.
self.addEventListener('message', (event) => {
  if (event.data && event.data.type === 'flush-outbox') {
    event.waitUntil(flushOutbox().catch(() => {}));
  }
});

self.addEventListener('fetch', (event) => {
  const req = event.request;

  // Queueable POSTs (opt-in via header, allowlisted paths only).
  if (req.method === 'POST' && req.headers.get('X-AJ-Sync') === '1') {
    const u = new URL(req.url);
    if (u.origin === self.location.origin && syncAllowed(u)) {
      event.respondWith(handleSyncable(req));
      return;
    }
  }

  if (req.method !== 'GET') return;                 // never touch other POSTs (forms, payments)
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;  // ignore gateways, CDNs, analytics
  if (url.pathname === '/sw.js') return;

  // Pages: network first, offline fallback. Pages are NOT stored (CSRF tokens, carts, prices).
  if (req.mode === 'navigate') {

    console.log('[AjobMart SW] Navigation intercepted:', req.url);

    event.respondWith(
        (async () => {
            try {
                return await fetch(req);

            } catch (error) {

                console.warn('[AjobMart SW] Network failed:', error);

                const cache = await caches.open(STATIC_CACHE);
                const offlinePage = await cache.match(OFFLINE_URL);

                console.log(
                    '[AjobMart SW] Offline page found:',
                    !!offlinePage
                );

                if (offlinePage) {
                    return offlinePage;
                }

                return new Response(
                    'AjobMart is offline. Please check your internet connection.',
                    {
                        status: 503,
                        headers: {
                            'Content-Type': 'text/plain; charset=utf-8'
                        }
                    }
                );
            }
        })()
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

