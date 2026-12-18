// Service Worker SI-RT Universitas Jember (PWA Support)
const CACHE_NAME = 'sirt-unej-pwa-v1';
const PRECACHE_ASSETS = [
    './',
    'manifest.json',
    'assets/img/unej.png',
    'assets/img/icon-192.png',
    'assets/img/icon-512.png',
    'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css',
    'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css',
    'https://code.jquery.com/jquery-3.6.0.min.js'
];

// 1. Install Event: Cache Core Assets
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(PRECACHE_ASSETS).catch((err) => {
                console.warn('[PWA SW] Pre-caching non-critical asset skipped: ', err);
            });
        }).then(() => self.skipWaiting())
    );
});

// 2. Activate Event: Clean up old caches
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keyList) => {
            return Promise.all(
                keyList.map((key) => {
                    if (key !== CACHE_NAME) {
                        console.log('[PWA SW] Removing old cache: ', key);
                        return caches.delete(key);
                    }
                })
            );
        }).then(() => self.clients.claim())
    );
});

// 3. Fetch Event: Network-first for dynamic PHP pages, Cache-first for static assets
self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    // Hanya tangani request GET (abaikan POST form agar transaksi database tidak di-cache)
    if (request.method !== 'GET') {
        return;
    }

    // Untuk file gambar, css, js, fonts: Cache-first dengan Network Fallback
    const isStaticAsset = 
        request.destination === 'style' ||
        request.destination === 'script' ||
        request.destination === 'image' ||
        request.destination === 'font' ||
        url.pathname.match(/\.(css|js|png|jpg|jpeg|svg|webp|woff2?|ttf|ico)$/i);

    if (isStaticAsset) {
        event.respondWith(
            caches.match(request).then((cachedResponse) => {
                if (cachedResponse) {
                    return cachedResponse;
                }
                return fetch(request).then((networkResponse) => {
                    if (networkResponse && networkResponse.status === 200) {
                        const responseToCache = networkResponse.clone();
                        caches.open(CACHE_NAME).then((cache) => {
                            cache.put(request, responseToCache);
                        });
                    }
                    return networkResponse;
                }).catch(() => {
                    // Fallback jika offline dan gambar tidak ada
                    if (request.destination === 'image') {
                        return caches.match('assets/img/unej.png');
                    }
                });
            })
        );
        return;
    }

    // Untuk navigasi / halaman HTML & PHP: Network-first dengan fallback Cache / Offline
    if (request.mode === 'navigate' || request.headers.get('accept')?.includes('text/html')) {
        event.respondWith(
            fetch(request).then((networkResponse) => {
                if (networkResponse && networkResponse.status === 200) {
                    const responseToCache = networkResponse.clone();
                    caches.open(CACHE_NAME).then((cache) => {
                        cache.put(request, responseToCache);
                    });
                }
                return networkResponse;
            }).catch(() => {
                return caches.match(request).then((cachedResponse) => {
                    if (cachedResponse) {
                        return cachedResponse;
                    }
                    // Offline fallback response jika internet terputus
                    return new Response(
                        `<!DOCTYPE html>
                        <html lang="id">
                        <head>
                            <meta charset="UTF-8">
                            <meta name="viewport" content="width=device-width, initial-scale=1.0">
                            <title>Offline - SI-RT Universitas Jember</title>
                            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
                            <style>
                                body { font-family: system-ui, sans-serif; background: #F8FAFC; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 20px; text-align: center; color: #1E293B; }
                                .offline-card { background: #fff; padding: 32px 24px; border-radius: 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.06); max-width: 420px; width: 100%; }
                            </style>
                        </head>
                        <body>
                            <div class="offline-card">
                                <div style="font-size: 50px; margin-bottom: 12px;">📶</div>
                                <h4 class="fw-bold mb-2">Anda Sedang Offline</h4>
                                <p class="text-muted small mb-4">Koneksi internet Anda terputus. Silakan periksa jaringan Wi-Fi / data seluler Anda dan coba muat ulang halaman.</p>
                                <button onclick="window.location.reload()" class="btn btn-primary px-4 py-2 rounded-pill fw-semibold">
                                    Coba Muat Ulang
                                </button>
                            </div>
                        </body>
                        </html>`,
                        {
                            headers: { 'Content-Type': 'text/html; charset=utf-8' }
                        }
                    );
                });
            })
        );
    }
});
