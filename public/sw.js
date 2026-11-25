/* ================================================================
   MR. CLIMA — Service Worker de Control Horario (/fichar)
   Red primero con respaldo de caché solo para shell estático.
   NUNCA cachea /api/, /admin ni /sanctum/ para no falsear estados.
   ================================================================ */

const CACHE_NAME = 'mrclima-fichajes-v1';

self.addEventListener('install', () => {
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(
        keys
          .filter((key) => key.startsWith('mrclima-fichajes-') && key !== CACHE_NAME)
          .map((key) => caches.delete(key)),
      ),
    ).then(() => self.clients.claim()),
  );
});

self.addEventListener('fetch', (event) => {
  const { request } = event;
  if (request.method !== 'GET') return;

  const url = new URL(request.url);
  if (url.origin !== self.location.origin) return;

  // Excluir estrictamente rutas dinámicas de API, autenticación y panel admin
  if (
    url.pathname.includes('/api/') ||
    url.pathname.includes('/admin') ||
    url.pathname.includes('/sanctum/') ||
    url.pathname.includes('/checkout/')
  ) {
    return;
  }

  const esShellFichaje =
    url.pathname.endsWith('/fichar') ||
    url.pathname.includes('/build/') ||
    url.pathname.includes('/images/') ||
    url.pathname.endsWith('/manifest.json');

  if (!esShellFichaje) return;

  event.respondWith(
    fetch(request)
      .then((response) => {
        if (response && response.status === 200 && response.type === 'basic') {
          const clone = response.clone();
          caches.open(CACHE_NAME).then((cache) => cache.put(request, clone)).catch(() => null);
        }
        return response;
      })
      .catch(() => caches.match(request)),
  );
});
