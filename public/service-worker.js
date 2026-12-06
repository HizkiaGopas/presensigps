const CACHE_NAME = 'epresensi-static-v1';

// Aset statis yang aman di-cache (shell aplikasi saja)
const STATIC_ASSETS = [
    '/offline.html',
    '/manifest.json',
    '/assets/css/style.css',
    '/assets/img/favicon.png',
    '/assets/img/icon/192x192.png',
    '/assets/img/icon/512x512.png'
];

// Path sensitif dan terautentikasi yang TIDAK BOLEH di-cache offline
const SENSITIVE_PATTERNS = [
    '/presensi',
    '/dashboard',
    '/jadwal',
    '/dosen',
    '/panel',
    '/pengajuan',
    '/storage',
    '/storage/uploads',
    '/proseslogin',
    '/logout'
];

// Install: Simpan shell statis dan halaman offline
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(STATIC_ASSETS);
        }).then(() => self.skipWaiting())
    );
});

// Activate: Bersihkan cache versi lama
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => {
            return Promise.all(
                keys.map((key) => {
                    if (key !== CACHE_NAME) {
                        return caches.delete(key);
                    }
                })
            );
        }).then(() => self.clients.claim())
    );
});

// Fetch: Tangani request
self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    // Hanya tangani GET request dari origin yang sama
    if (request.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    // Periksa apakah request menuju ke path sensitif/dinamis
    const isSensitive = SENSITIVE_PATTERNS.some((pattern) => url.pathname.includes(pattern));

    if (isSensitive) {
        // Network-only untuk path presensi, selfie, dashboard, panel, dan pengajuan.
        // Jika offline pada request navigasi halaman, tampilkan offline fallback.
        if (request.mode === 'navigate') {
            event.respondWith(
                fetch(request).catch(() => {
                    return caches.match('/offline.html');
                })
            );
        }
        return;
    }

    // Untuk request navigasi halaman umum (misal login)
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => {
                return caches.match('/offline.html');
            })
        );
        return;
    }

    // Untuk file aset statis publik (/assets/): Stale-While-Revalidate
    if (url.pathname.startsWith('/assets/')) {
        event.respondWith(
            caches.match(request).then((cachedResponse) => {
                const fetchPromise = fetch(request).then((networkResponse) => {
                    if (networkResponse && networkResponse.status === 200) {
                        const responseToCache = networkResponse.clone();
                        caches.open(CACHE_NAME).then((cache) => {
                            cache.put(request, responseToCache);
                        });
                    }
                    return networkResponse;
                }).catch(() => cachedResponse);

                return cachedResponse || fetchPromise;
            })
        );
        return;
    }

    // Default fallback: Network first
    event.respondWith(
        fetch(request).catch(() => caches.match(request))
    );
});
