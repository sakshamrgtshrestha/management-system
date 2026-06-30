const CACHE_NAME = 'bms-cache-v3';
const OFFLINE_URL = '/store-management/offline.php';

// FILES TO CACHE
const CACHE_FILES = [
    '/store-management/',
    '/store-management/index.php',
    '/store-management/dashboard.php',
    '/store-management/inventory.php',
    '/store-management/sales.php',
    '/store-management/purchases.php',
    '/store-management/suppliers.php',
    '/store-management/categories.php',
    '/store-management/shipments.php',
    '/store-management/css/style.css',
    '/store-management/manifest.json',
    '/store-management/images/icon-192.png',
    '/store-management/images/icon-512.png',
    '/store-management/offline.php',
    '/store-management/js/db.js',
    '/store-management/js/sync.js'
];

// ── INSTALL ── cache all files
self.addEventListener('install', event => {
    console.log('Service Worker installing...');
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then(cache => {
                console.log('Caching files...');
                return cache.addAll(CACHE_FILES);
            })
            .then(() => self.skipWaiting())
    );
});

// ── ACTIVATE ── clean old caches
self.addEventListener('activate', event => {
    console.log('Service Worker activated!');
    event.waitUntil(
        caches.keys().then(keys => {
            return Promise.all(
                keys.filter(key => key !== CACHE_NAME)
                    .map(key => caches.delete(key))
            );
        }).then(() => self.clients.claim())
    );
});

// ── FETCH ── serve from cache if offline
self.addEventListener('fetch', event => {
    // Only handle GET requests
    if(event.request.method !== 'GET') return;

    event.respondWith(
        fetch(event.request)
            .then(response => {
                // If online - update cache and return response
                const responseClone = response.clone();
                caches.open(CACHE_NAME).then(cache => {
                    cache.put(event.request, responseClone);
                });
                return response;
            })
            .catch(() => {
                // If offline - serve from cache
                return caches.match(event.request)
                    .then(cachedResponse => {
                        if(cachedResponse) {
                            return cachedResponse;
                        }
                        // If not in cache - show offline page
                        return caches.match(OFFLINE_URL);
                    });
            })
    );
});

// ── BACKGROUND SYNC ──
self.addEventListener('sync', event => {
    console.log('Background sync triggered:', event.tag);
    if(event.tag === 'sync-sales') {
        event.waitUntil(syncSales());
    }
    if(event.tag === 'sync-purchases') {
        event.waitUntil(syncPurchases());
    }
});

// SYNC SALES TO SERVER
async function syncSales() {
    const db = await openDB();
    const tx = db.transaction('offline_sales', 'readonly');
    const store = tx.objectStore('offline_sales');
    const sales = await getAllRecords(store);

    for(const sale of sales) {
        try {
            const response = await fetch('/store-management/php/sync.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ type: 'sale', data: sale })
            });
            if(response.ok) {
                // Delete from IndexedDB after successful sync
                const delTx = db.transaction('offline_sales', 'readwrite');
                delTx.objectStore('offline_sales').delete(sale.id);
            }
        } catch(err) {
            console.error('Sync failed:', err);
        }
    }
}

// SYNC PURCHASES TO SERVER
async function syncPurchases() {
    const db = await openDB();
    const tx = db.transaction('offline_purchases', 'readonly');
    const store = tx.objectStore('offline_purchases');
    const purchases = await getAllRecords(store);

    for(const purchase of purchases) {
        try {
            const response = await fetch('/store-management/php/sync.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ type: 'purchase', data: purchase })
            });
            if(response.ok) {
                const delTx = db.transaction('offline_purchases', 'readwrite');
                delTx.objectStore('offline_purchases').delete(purchase.id);
            }
        } catch(err) {
            console.error('Sync failed:', err);
        }
    }
}

// HELPER - Open IndexedDB
function openDB() {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open('bms_offline', 1);
        request.onerror = () => reject(request.error);
        request.onsuccess = () => resolve(request.result);
        request.onupgradeneeded = event => {
            const db = event.target.result;
            if(!db.objectStoreNames.contains('offline_sales')) {
                db.createObjectStore('offline_sales', 
                    { keyPath: 'id', autoIncrement: true });
            }
            if(!db.objectStoreNames.contains('offline_purchases')) {
                db.createObjectStore('offline_purchases', 
                    { keyPath: 'id', autoIncrement: true });
            }
        };
    });
}

// HELPER - Get all records from store
function getAllRecords(store) {
    return new Promise((resolve, reject) => {
        const request = store.getAll();
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}