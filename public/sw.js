// Zuerst Netz, ohne Netz die gespeicherte Kopie
const C = 'urtext-1';
self.addEventListener('install', e => e.waitUntil(caches.open(C).then(c => c.add('./')).then(() => skipWaiting())));
self.addEventListener('activate', e => e.waitUntil(clients.claim()));
// Speichert eine Antwort und löscht ältere Versionen derselben Datei aus /assets
async function store(key, response) {
  const c = await caches.open(C);
  const url = new URL(key.url ?? key, registration.scope);
  if (url.pathname.includes('/assets/') && url.search)
    for (const old of await c.keys(url.href, { ignoreSearch: true })) if (old.url !== url.href) await c.delete(old);
  await c.put(key, response);
}
self.addEventListener('message', e => e.waitUntil(Promise.all(e.data
  .filter(u => u.startsWith(registration.scope))
  .map(u => fetch(u).then(r => r.ok && store(u, r)).catch(() => {})))));
self.addEventListener('fetch', e => {
  if (e.request.method !== 'GET') return;
  const key = e.request.mode === 'navigate' ? './' : e.request;
  e.respondWith(fetch(e.request).then(r => {
    if (r.ok) { const copy = r.clone(); e.waitUntil(store(key, copy)); }
    return r;
  }).catch(async () => (await caches.match(key)) ?? Response.error()));
});
