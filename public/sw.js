const CACHE = 'radar-v1';
const ASSETS = ['/assets/style.css', '/assets/app.js', '/assets/icon.svg'];

self.addEventListener('install', e => { e.waitUntil(caches.open(CACHE).then(c => c.addAll(ASSETS))); self.skipWaiting(); });
self.addEventListener('activate', e => e.waitUntil(self.clients.claim()));

self.addEventListener('fetch', e => {
  const u = new URL(e.request.url);
  if (e.request.method !== 'GET' || !ASSETS.includes(u.pathname)) return;
  e.respondWith(fetch(e.request).catch(() => caches.match(e.request)));
});

// Alertas em segundo plano (Chrome/Android com app instalado)
self.addEventListener('periodicsync', e => {
  if (e.tag === 'alerts') e.waitUntil(checkAlerts());
});
async function checkAlerts() {
  const r = await fetch('/api.php?a=alerts', { credentials: 'same-origin' });
  if (!r.ok) return;
  const cache = await caches.open('notified');
  for (const a of await r.json()) {
    const k = new Request('/__n/' + a.key);
    if (await cache.match(k)) continue;
    await cache.put(k, new Response('1'));
    await self.registration.showNotification(a.title, { body: a.body, icon: '/assets/icon.svg', tag: a.key });
  }
}
self.addEventListener('notificationclick', e => {
  e.notification.close();
  e.waitUntil(self.clients.openWindow('/'));
});
