/* GBLSS Garho service worker — light: caches static files only, never pages or logins */
const V = 'gblss-v1';
const STATIC = /^\/(css|js|images|fonts|build)\//;
self.addEventListener('install', e => {
  e.waitUntil(caches.open(V).then(c => c.addAll(['/offline.html', '/images/icon-192.png'])).then(() => self.skipWaiting()));
});
self.addEventListener('activate', e => {
  e.waitUntil(caches.keys().then(ks => Promise.all(ks.filter(k => k !== V).map(k => caches.delete(k)))).then(() => self.clients.claim()));
});
self.addEventListener('fetch', e => {
  const r = e.request;
  if (r.method !== 'GET') return;
  const u = new URL(r.url);
  if (u.origin !== location.origin) return;
  if (r.mode === 'navigate') {            // pages: always from network; offline page only if no connection
    e.respondWith(fetch(r).catch(() => caches.match('/offline.html')));
    return;
  }
  if (STATIC.test(u.pathname)) {          // static files: show cached copy, refresh in background
    e.respondWith(caches.open(V).then(c => c.match(r).then(hit => {
      const net = fetch(r).then(res => { if (res.ok) c.put(r, res.clone()); return res; }).catch(() => hit);
      return hit || net;
    })));
  }
});
