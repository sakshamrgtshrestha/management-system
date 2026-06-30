// ── BMS SYNC MANAGER ──

// Check if online
function isOnline() {
    return navigator.onLine;
}

// Show sync status in UI
function updateSyncStatus() {
    getUnsyncedCount().then(count => {
        const badge = document.getElementById('sync-badge');
        if(!badge) return;

        if(count > 0) {
            badge.style.display = 'block';
            badge.textContent   = count + ' unsynced';
            badge.style.background = '#e65100';
        } else {
            badge.style.display = 'none';
        }
    });
}

// Sync all offline data to server
async function syncToServer() {
    if(!isOnline()) {
        showNotification('Still offline — sync will happen automatically!', 'warning');
        return;
    }

    try {
        // SYNC SALES
        const sales = await getAllRecords('offline_sales');
        const unsyncedSales = sales.filter(s => !s.synced);

        for(const sale of unsyncedSales) {
            const response = await fetch('/store-management/php/sync.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ type: 'sale', data: sale })
            });

            if(response.ok) {
                await deleteRecord('offline_sales', sale.offline_id);
                console.log('✅ Sale synced:', sale.offline_id);
            }
        }

        // SYNC PURCHASES
        const purchases = await getAllRecords('offline_purchases');
        const unsyncedPurchases = purchases.filter(p => !p.synced);

        for(const purchase of unsyncedPurchases) {
            const response = await fetch('/store-management/php/sync.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ type: 'purchase', data: purchase })
            });

            if(response.ok) {
                await deleteRecord('offline_purchases', purchase.offline_id);
                console.log('✅ Purchase synced:', purchase.offline_id);
            }
        }

        updateSyncStatus();
        showNotification('✅ All data synced successfully!', 'success');

    } catch(err) {
        console.error('Sync error:', err);
        showNotification('❌ Sync failed. Will retry when online.', 'error');
    }
}

// Show notification
function showNotification(message, type = 'success') {
    const existing = document.getElementById('sync-notification');
    if(existing) existing.remove();

    const div = document.createElement('div');
    div.id    = 'sync-notification';
    div.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 12px 20px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        z-index: 9999;
        box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        ${type === 'success' ? 'background:#e8f5e9; color:#2e7d32; border:1px solid #c8e6c9;' : ''}
        ${type === 'error'   ? 'background:#ffebee; color:#c62828; border:1px solid #ffcdd2;' : ''}
        ${type === 'warning' ? 'background:#fff3e0; color:#e65100; border:1px solid #ffe0b2;' : ''}
    `;
    div.textContent = message;
    document.body.appendChild(div);

    setTimeout(() => div.remove(), 4000);
}

// Auto sync when coming back online
window.addEventListener('online', () => {
    showNotification('🌐 Back online! Syncing data...', 'success');
    setTimeout(syncToServer, 2000);
});

window.addEventListener('offline', () => {
    showNotification('📡 You are offline. Data will be saved locally.', 'warning');
});

// Update sync badge on load
document.addEventListener('DOMContentLoaded', updateSyncStatus);