/*
 * Service worker de SIGUE (app web instalable).
 * - Páginas y datos: siempre de la red (la información escolar debe estar al día).
 *   Sin conexión se muestra una página de aviso.
 * - Archivos estáticos compilados (/build/), íconos y fuentes: caché primero.
 */
const VERSION = 'sigue-v2';
const STATIC = `${VERSION}-static`;
// Carpeta donde está instalado el sistema ("/" en la raíz del dominio, "/sigue/" en subcarpeta).
const BASE = new URL('./', self.location).pathname;
const OFFLINE_URL = `${BASE}offline.html`;

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(STATIC).then((c) => c.addAll([OFFLINE_URL, `${BASE}images/pwa/icon-192.png`, `${BASE}images/logo-sigue-sm.png`])));
    self.skipWaiting();
});

// En este dominio hay otras apps: solo se borran las versiones viejas de esta («sigue-…»), nunca lo de las demás.
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => Promise.all(keys.filter((k) => k.startsWith('sigue-') && k !== STATIC).map((k) => caches.delete(k))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;
    const url = new URL(req.url);

    // Navegación: red primero; sin red, página de aviso.
    if (req.mode === 'navigate') {
        event.respondWith(fetch(req).catch(() => caches.match(OFFLINE_URL)));
        return;
    }

    // Estáticos versionados, íconos y fuentes: caché primero.
    const isStatic = url.origin === location.origin && (url.pathname.startsWith(`${BASE}build/`) || url.pathname.startsWith(`${BASE}images/`));
    const isFont = url.hostname.endsWith('gstatic.com') || url.hostname.endsWith('googleapis.com');
    if (isStatic || isFont) {
        event.respondWith(
            caches.match(req).then((hit) => hit || fetch(req).then((res) => {
                if (res.ok || res.type === 'opaque') {
                    const copy = res.clone();
                    caches.open(STATIC).then((c) => c.put(req, copy));
                }
                return res;
            })),
        );
    }
    // Todo lo demás (Inertia, API, archivos privados): directo a la red, sin caché.
});
