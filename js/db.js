const BMS_DB_NAME    = 'bms_offline';
const BMS_DB_VERSION = 2;

function openBMSDatabase() {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open(BMS_DB_NAME, BMS_DB_VERSION);
        request.onerror   = () => reject(request.error);
        request.onsuccess = () => resolve(request.result);
        request.onupgradeneeded = event => {
            const db = event.target.result;

            if(!db.objectStoreNames.contains('offline_sales')) {
                const s = db.createObjectStore('offline_sales',
                    { keyPath: 'offline_id', autoIncrement: true });
                s.createIndex('synced', 'synced', { unique: false });
            }
            if(!db.objectStoreNames.contains('offline_purchases')) {
                const s = db.createObjectStore('offline_purchases',
                    { keyPath: 'offline_id', autoIncrement: true });
                s.createIndex('synced', 'synced', { unique: false });
            }
            if(!db.objectStoreNames.contains('offline_shipments')) {
                const s = db.createObjectStore('offline_shipments',
                    { keyPath: 'offline_id', autoIncrement: true });
                s.createIndex('synced', 'synced', { unique: false });
            }
            if(!db.objectStoreNames.contains('offline_products')) {
                const s = db.createObjectStore('offline_products',
                    { keyPath: 'offline_id', autoIncrement: true });
                s.createIndex('synced', 'synced', { unique: false });
            }
            if(!db.objectStoreNames.contains('offline_suppliers')) {
                const s = db.createObjectStore('offline_suppliers',
                    { keyPath: 'offline_id', autoIncrement: true });
                s.createIndex('synced', 'synced', { unique: false });
            }
            if(!db.objectStoreNames.contains('offline_categories')) {
                const s = db.createObjectStore('offline_categories',
                    { keyPath: 'offline_id', autoIncrement: true });
                s.createIndex('synced', 'synced', { unique: false });
            }

            // CACHE STORES
            if(!db.objectStoreNames.contains('products_cache')) {
                db.createObjectStore('products_cache', { keyPath: 'id' });
            }
            if(!db.objectStoreNames.contains('suppliers_cache')) {
                db.createObjectStore('suppliers_cache', { keyPath: 'id' });
            }
            if(!db.objectStoreNames.contains('categories_cache')) {
                db.createObjectStore('categories_cache', { keyPath: 'id' });
            }

            console.log('✅ IndexedDB setup complete!');
        };
    });
}

function addRecord(storeName, data) {
    return openBMSDatabase().then(db => {
        return new Promise((resolve, reject) => {
            const tx      = db.transaction(storeName, 'readwrite');
            const store   = tx.objectStore(storeName);
            const request = store.add(data);
            request.onsuccess = () => resolve(request.result);
            request.onerror   = () => reject(request.error);
        });
    });
}

function getAllRecords(storeName) {
    return openBMSDatabase().then(db => {
        return new Promise((resolve, reject) => {
            const tx      = db.transaction(storeName, 'readonly');
            const store   = tx.objectStore(storeName);
            const request = store.getAll();
            request.onsuccess = () => resolve(request.result);
            request.onerror   = () => reject(request.error);
        });
    });
}

function deleteRecord(storeName, id) {
    return openBMSDatabase().then(db => {
        return new Promise((resolve, reject) => {
            const tx      = db.transaction(storeName, 'readwrite');
            const store   = tx.objectStore(storeName);
            const request = store.delete(id);
            request.onsuccess = () => resolve();
            request.onerror   = () => reject(request.error);
        });
    });
}

function clearStore(storeName) {
    return openBMSDatabase().then(db => {
        return new Promise((resolve, reject) => {
            const tx      = db.transaction(storeName, 'readwrite');
            const store   = tx.objectStore(storeName);
            const request = store.clear();
            request.onsuccess = () => resolve();
            request.onerror   = () => reject(request.error);
        });
    });
}

// ── SAVE FUNCTIONS ──
function saveOfflineSale(data) {
    return addRecord('offline_sales', { ...data, synced: 0,
        created_at: new Date().toISOString() });
}
function saveOfflinePurchase(data) {
    return addRecord('offline_purchases', { ...data, synced: 0,
        created_at: new Date().toISOString() });
}
function saveOfflineShipment(data) {
    return addRecord('offline_shipments', { ...data, synced: 0,
        created_at: new Date().toISOString() });
}
function saveOfflineProduct(data) {
    return addRecord('offline_products', { ...data, synced: 0,
        created_at: new Date().toISOString() });
}
function saveOfflineSupplier(data) {
    return addRecord('offline_suppliers', { ...data, synced: 0,
        created_at: new Date().toISOString() });
}
function saveOfflineCategory(data) {
    return addRecord('offline_categories', { ...data, synced: 0,
        created_at: new Date().toISOString() });
}

// ── CACHE FUNCTIONS ──
async function cacheData(storeName, items) {
    await clearStore(storeName);
    for(const item of items) {
        await addRecord(storeName, item);
    }
}

function getCachedData(storeName) {
    return getAllRecords(storeName);
}

// ── UNSYNCED COUNT ──
async function getUnsyncedCount() {
    const stores = [
        'offline_sales', 'offline_purchases', 'offline_shipments',
        'offline_products', 'offline_suppliers', 'offline_categories'
    ];
    let total = 0;
    for(const store of stores) {
        const records = await getAllRecords(store);
        total += records.filter(r => !r.synced).length;
    }
    return total;
}