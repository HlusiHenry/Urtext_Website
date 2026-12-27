// Zuerst Netz, ohne Netz die gespeicherte Kopie
const C = 'urtext-1';
self.addEventListener('install', e => e.waitUntil(caches.open(C).then(c => c.add('./')).then(() => skipWaiting())));
self.addEventListener('activate', e => e.waitUntil(clients.claim()));
self.addEventListener('fetch', e => {
  if (e.request.method !== 'GET') return;
  const key = e.request.mode === 'navigate' ? './' : e.request;
  e.respondWith(fetch(e.request).then(r => {
    if (r.ok) { const copy = r.clone(); e.waitUntil(caches.open(C).then(c => c.put(key, copy))); }
    return r;
  }).catch(async () => (await caches.match(key)) ?? Response.error()));
});
