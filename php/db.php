<?php
// Disable mysqli exceptions so we can handle errors manually
mysqli_report(MYSQLI_REPORT_OFF);

$host     = "localhost";
$dbname   = "bms";
$username = "root";
$password = "";

$conn = @mysqli_connect($host, $username, $password, $dbname);

if(!$conn) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>BMS - Offline Mode</title>
        <link rel="stylesheet" href="/store-management/css/style.css">
        <script src="/store-management/js/db.js"></script>
        <script src="/store-management/js/sync.js"></script>
        <style>
            .offline-wrapper {
                display: flex;
                min-height: 100vh;
            }
            .offline-sidebar {
                width: 240px;
                background: #1a237e;
                min-height: 100vh;
                padding: 20px 0;
                position: fixed;
            }
            .offline-sidebar h2 {
                color: white;
                padding: 0 20px 20px;
                border-bottom: 1px solid rgba(255,255,255,0.1);
                font-size: 22px;
            }
            .offline-sidebar p {
                color: rgba(255,255,255,0.5);
                padding: 0 20px 16px;
                font-size: 11px;
            }
            .offline-nav a {
                display: flex;
                align-items: center;
                gap: 10px;
                padding: 12px 20px;
                color: rgba(255,255,255,0.7);
                text-decoration: none;
                font-size: 14px;
                cursor: pointer;
            }
            .offline-nav a:hover, .offline-nav a.active {
                background: rgba(255,255,255,0.1);
                color: white;
            }
            .offline-badge {
                background: #e65100;
                color: white;
                padding: 2px 8px;
                border-radius: 20px;
                font-size: 10px;
                margin-left: auto;
            }
            .offline-footer {
                position: absolute;
                bottom: 0;
                width: 100%;
                padding: 16px 20px;
                border-top: 1px solid rgba(255,255,255,0.1);
            }
            .offline-footer p {
                color: rgba(255,255,255,0.8);
                font-size: 13px;
                padding: 0;
            }
            .offline-content {
                margin-left: 240px;
                padding: 24px;
                flex: 1;
                background: #f0f2f5;
                min-height: 100vh;
            }
            .offline-banner {
                background: #fff3e0;
                border: 1px solid #ffe0b2;
                color: #e65100;
                padding: 12px 16px;
                border-radius: 8px;
                margin-bottom: 20px;
                font-size: 13px;
                font-weight: 600;
            }
            .page-section { display: none; }
            .page-section.active { display: block; }
            .card {
                background: white;
                border-radius: 10px;
                box-shadow: 0 2px 8px rgba(0,0,0,0.07);
                overflow: hidden;
                margin-bottom: 16px;
            }
            .card-header {
                padding: 16px 20px;
                border-bottom: 1px solid #f0f0f0;
            }
            .card-header h2 { font-size: 15px; color: #1a237e; }
            .card-body { padding: 20px; }
            .form-group { margin-bottom: 16px; }
            .form-group label {
                display: block;
                font-size: 13px;
                font-weight: 600;
                color: #444;
                margin-bottom: 6px;
            }
            .form-group input,
            .form-group select,
            .form-group textarea {
                width: 100%;
                padding: 10px 14px;
                border: 1px solid #ddd;
                border-radius: 8px;
                font-size: 14px;
                box-sizing: border-box;
                outline: none;
            }
            .form-row {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 12px;
            }
            .btn-primary {
                padding: 10px 20px;
                background: #1a237e;
                color: white;
                border: none;
                border-radius: 8px;
                cursor: pointer;
                font-size: 13px;
                font-weight: 600;
            }
            .btn-secondary {
                padding: 10px 20px;
                background: #eee;
                color: #333;
                border: none;
                border-radius: 8px;
                cursor: pointer;
                font-size: 13px;
                font-weight: 600;
            }
            .topbar {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 20px;
            }
            .page-title { font-size: 22px; color: #1a237e; }
            .data-table { width: 100%; border-collapse: collapse; font-size: 13px; }
            .data-table th { background: #f5f5f5; padding: 10px 12px; text-align: left; color: #555; }
            .data-table td { padding: 10px 12px; border-bottom: 1px solid #f5f5f5; }
            .badge { padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
            .badge.green { background: #e8f5e9; color: #2e7d32; }
            .badge.red { background: #ffebee; color: #c62828; }
            .badge.orange { background: #fff3e0; color: #e65100; }
            .pending-list { margin-top: 16px; }
            .pending-item {
                background: #fff3e0;
                border: 1px solid #ffe0b2;
                border-radius: 8px;
                padding: 12px;
                margin-bottom: 8px;
                font-size: 13px;
            }
        </style>
    </head>
    <body class="main-body">
        <div class="offline-wrapper">

            <!-- OFFLINE SIDEBAR -->
            <div class="offline-sidebar">
                <h2>BMS</h2>
                <p>⚡ Offline Mode</p>
                <nav class="offline-nav">
                    <a onclick="showPage('dashboard')" class="active">
                        📊 Dashboard
                    </a>
                    <a onclick="showPage('inventory')">
                        📦 Inventory
                    </a>
                    <a onclick="showPage('sales')">
                        💰 Sales
                    </a>
                    <a onclick="showPage('purchases')">
                        🛒 Purchases
                    </a>
                    <a onclick="showPage('suppliers')">
                        🏭 Suppliers
                    </a>
                    <a onclick="showPage('categories')">
                        🏷️ Categories
                    </a>
                    <a onclick="showPage('shipments')">
                        🚚 Shipments
                    </a>
                    <a onclick="showPage('pending')">
                        ⏳ Pending Sync
                        <span class="offline-badge" id="pending-count">0</span>
                    </a>
                </nav>
                <div class="offline-footer">
                    <p>📡 Offline Mode</p>
                    <p style="font-size:11px; color:rgba(255,255,255,0.4); margin-top:4px;">
                        Data saves locally
                    </p>
                </div>
            </div>

            <!-- OFFLINE CONTENT -->
            <div class="offline-content">

                <div class="offline-banner">
                    📡 You are in offline mode. All actions save locally and will sync when connection is restored.
                    <button onclick="window.location.reload()" 
                            style="margin-left:10px; padding:4px 12px; 
                            background:#e65100; color:white; border:none; 
                            border-radius:4px; cursor:pointer; font-size:12px;">
                        🔄 Try Reconnect
                    </button>
                </div>

                <!-- DASHBOARD -->
                <div class="page-section active" id="page-dashboard">
                    <div class="topbar">
                        <h1 class="page-title">Dashboard (Offline)</h1>
                    </div>
                    <div class="card">
                        <div class="card-body" style="text-align:center; padding:40px;">
                            <div style="font-size:48px;">📊</div>
                            <h2 style="color:#1a237e; margin:16px 0 8px;">Offline Mode Active</h2>
                            <p style="color:#888;">Dashboard stats are not available offline. Use the sidebar to record sales, purchases, and more.</p>
                            <p style="color:#e65100; margin-top:12px; font-weight:600;">All data entered offline will sync automatically when you reconnect!</p>
                        </div>
                    </div>
                </div>

                <!-- INVENTORY -->
                <div class="page-section" id="page-inventory">
                    <div class="topbar">
                        <h1 class="page-title">Inventory (Offline)</h1>
                        <button class="btn-primary" onclick="showOfflineForm('add-product-form')">
                            + Add Product
                        </button>
                    </div>

                    <!-- ADD PRODUCT FORM -->
                    <div class="card" id="add-product-form" style="display:none; margin-bottom:16px;">
                        <div class="card-header"><h2>Add New Product (Offline)</h2></div>
                        <div class="card-body">
                            <div class="form-group">
                                <label>Product Name *</label>
                                <input type="text" id="inv_name" placeholder="Enter product name">
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Category</label>
                                    <select id="inv_category">
                                        <option value="">Loading...</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Price (Rs.) *</label>
                                    <input type="number" id="inv_price" placeholder="0.00" step="0.01">
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Quantity *</label>
                                    <input type="number" id="inv_quantity" placeholder="0">
                                </div>
                                <div class="form-group">
                                    <label>Low Stock Alert At</label>
                                    <input type="number" id="inv_alert" value="5">
                                </div>
                            </div>
                            <button class="btn-primary" onclick="saveOfflineProductForm()">
                                💾 Save Offline
                            </button>
                            <button class="btn-secondary" onclick="hideOfflineForm('add-product-form')" style="margin-left:8px;">
                                Cancel
                            </button>
                        </div>
                    </div>

                    <!-- CACHED PRODUCTS TABLE -->
                    <div class="card">
                        <div class="card-header"><h2>Cached Products</h2></div>
                        <div class="card-body">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Category</th>
                                        <th>Qty</th>
                                        <th>Price</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody id="inventory-table">
                                    <tr><td colspan="5" style="text-align:center; color:#888;">Loading...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- SALES -->
                <div class="page-section" id="page-sales">
                    <div class="topbar">
                        <h1 class="page-title">Sales (Offline)</h1>
                        <button class="btn-primary" onclick="showOfflineForm('add-sale-form')">
                            + Record Sale
                        </button>
                    </div>

                    <div class="card" id="add-sale-form" style="display:none; margin-bottom:16px;">
                        <div class="card-header"><h2>Record Sale (Offline)</h2></div>
                        <div class="card-body">
                            <div class="form-group">
                                <label>Product *</label>
                                <select id="sale_product">
                                    <option value="">Loading products...</option>
                                </select>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Quantity *</label>
                                    <input type="number" id="sale_qty" placeholder="0" min="1">
                                </div>
                                <div class="form-group">
                                    <label>Sale Date *</label>
                                    <input type="date" id="sale_date">
                                </div>
                            </div>
                            <button class="btn-primary" onclick="saveOfflineSaleForm2()">
                                💾 Save Sale Offline
                            </button>
                            <button class="btn-secondary" onclick="hideOfflineForm('add-sale-form')" style="margin-left:8px;">
                                Cancel
                            </button>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header"><h2>Offline Sales (Not yet synced)</h2></div>
                        <div class="card-body">
                            <table class="data-table">
                                <thead>
                                    <tr><th>Product</th><th>Qty</th><th>Date</th><th>Status</th></tr>
                                </thead>
                                <tbody id="sales-table">
                                    <tr><td colspan="4" style="text-align:center; color:#888;">No offline sales yet</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- PURCHASES -->
                <div class="page-section" id="page-purchases">
                    <div class="topbar">
                        <h1 class="page-title">Purchases (Offline)</h1>
                        <button class="btn-primary" onclick="showOfflineForm('add-purchase-form')">
                            + Record Purchase
                        </button>
                    </div>

                    <div class="card" id="add-purchase-form" style="display:none; margin-bottom:16px;">
                        <div class="card-header"><h2>Record Purchase (Offline)</h2></div>
                        <div class="card-body">
                            <div class="form-group">
                                <label>Product *</label>
                                <select id="pur_product">
                                    <option value="">Loading products...</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Supplier *</label>
                                <select id="pur_supplier">
                                    <option value="">Loading suppliers...</option>
                                </select>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Quantity *</label>
                                    <input type="number" id="pur_qty" placeholder="0" min="1">
                                </div>
                                <div class="form-group">
                                    <label>Cost Price (Rs.) *</label>
                                    <input type="number" id="pur_cost" placeholder="0.00" step="0.01">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Purchase Date *</label>
                                <input type="date" id="pur_date">
                            </div>
                            <button class="btn-primary" onclick="saveOfflinePurchaseForm2()">
                                💾 Save Purchase Offline
                            </button>
                            <button class="btn-secondary" onclick="hideOfflineForm('add-purchase-form')" style="margin-left:8px;">
                                Cancel
                            </button>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header"><h2>Offline Purchases (Not yet synced)</h2></div>
                        <div class="card-body">
                            <table class="data-table">
                                <thead>
                                    <tr><th>Product</th><th>Supplier</th><th>Qty</th><th>Cost</th><th>Date</th></tr>
                                </thead>
                                <tbody id="purchases-table">
                                    <tr><td colspan="5" style="text-align:center; color:#888;">No offline purchases yet</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- SUPPLIERS -->
                <div class="page-section" id="page-suppliers">
                    <div class="topbar">
                        <h1 class="page-title">Suppliers (Offline)</h1>
                        <button class="btn-primary" onclick="showOfflineForm('add-supplier-form')">
                            + Add Supplier
                        </button>
                    </div>

                    <div class="card" id="add-supplier-form" style="display:none; margin-bottom:16px;">
                        <div class="card-header"><h2>Add Supplier (Offline)</h2></div>
                        <div class="card-body">
                            <div class="form-group">
                                <label>Supplier Name *</label>
                                <input type="text" id="sup_name" placeholder="Enter supplier name">
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Phone</label>
                                    <input type="text" id="sup_phone" placeholder="98XXXXXXXX">
                                </div>
                                <div class="form-group">
                                    <label>Email</label>
                                    <input type="email" id="sup_email" placeholder="supplier@email.com">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Address</label>
                                <textarea id="sup_address" rows="2" placeholder="Enter address"></textarea>
                            </div>
                            <button class="btn-primary" onclick="saveOfflineSupplierForm()">
                                💾 Save Offline
                            </button>
                            <button class="btn-secondary" onclick="hideOfflineForm('add-supplier-form')" style="margin-left:8px;">
                                Cancel
                            </button>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header"><h2>Cached Suppliers</h2></div>
                        <div class="card-body">
                            <table class="data-table">
                                <thead>
                                    <tr><th>Name</th><th>Phone</th><th>Email</th></tr>
                                </thead>
                                <tbody id="suppliers-table">
                                    <tr><td colspan="3" style="text-align:center; color:#888;">Loading...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- CATEGORIES -->
                <div class="page-section" id="page-categories">
                    <div class="topbar">
                        <h1 class="page-title">Categories (Offline)</h1>
                        <button class="btn-primary" onclick="showOfflineForm('add-category-form')">
                            + Add Category
                        </button>
                    </div>

                    <div class="card" id="add-category-form" style="display:none; margin-bottom:16px;">
                        <div class="card-header"><h2>Add Category (Offline)</h2></div>
                        <div class="card-body">
                            <div class="form-group">
                                <label>Category Name *</label>
                                <input type="text" id="cat_name" placeholder="e.g. Electronics">
                            </div>
                            <div class="form-group">
                                <label>Description</label>
                                <textarea id="cat_desc" rows="2" placeholder="Optional description"></textarea>
                            </div>
                            <button class="btn-primary" onclick="saveOfflineCategoryForm()">
                                💾 Save Offline
                            </button>
                            <button class="btn-secondary" onclick="hideOfflineForm('add-category-form')" style="margin-left:8px;">
                                Cancel
                            </button>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header"><h2>Cached Categories</h2></div>
                        <div class="card-body">
                            <table class="data-table">
                                <thead>
                                    <tr><th>Name</th><th>Description</th></tr>
                                </thead>
                                <tbody id="categories-table">
                                    <tr><td colspan="2" style="text-align:center; color:#888;">Loading...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- SHIPMENTS -->
                <div class="page-section" id="page-shipments">
                    <div class="topbar">
                        <h1 class="page-title">Shipments (Offline)</h1>
                        <button class="btn-primary" onclick="showOfflineForm('add-shipment-form')">
                            + New Shipment
                        </button>
                    </div>

                    <div class="card" id="add-shipment-form" style="display:none; margin-bottom:16px;">
                        <div class="card-header"><h2>New Shipment (Offline)</h2></div>
                        <div class="card-body">
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Reference No *</label>
                                    <input type="text" id="ship_ref" placeholder="SHP-2026-001">
                                </div>
                                <div class="form-group">
                                    <label>Supplier *</label>
                                    <select id="ship_supplier">
                                        <option value="">Loading...</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Expected Date *</label>
                                    <input type="date" id="ship_expected">
                                </div>
                                <div class="form-group">
                                    <label>Notes</label>
                                    <input type="text" id="ship_notes" placeholder="Optional notes">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Product *</label>
                                <select id="ship_product">
                                    <option value="">Loading...</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Quantity *</label>
                                <input type="number" id="ship_qty" placeholder="0" min="1">
                            </div>
                            <button class="btn-primary" onclick="saveOfflineShipmentForm()">
                                💾 Save Offline
                            </button>
                            <button class="btn-secondary" onclick="hideOfflineForm('add-shipment-form')" style="margin-left:8px;">
                                Cancel
                            </button>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header"><h2>Offline Shipments</h2></div>
                        <div class="card-body">
                            <table class="data-table">
                                <thead>
                                    <tr><th>Reference</th><th>Supplier</th><th>Expected</th><th>Status</th></tr>
                                </thead>
                                <tbody id="shipments-table">
                                    <tr><td colspan="4" style="text-align:center; color:#888;">No offline shipments yet</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- PENDING SYNC -->
                <div class="page-section" id="page-pending">
                    <div class="topbar">
                        <h1 class="page-title">Pending Sync</h1>
                        <button class="btn-primary" onclick="window.location.reload()">
                            🔄 Try Reconnect
                        </button>
                    </div>
                    <div class="card">
                        <div class="card-body" id="pending-list">
                            Loading...
                        </div>
                    </div>
                </div>

                <div id="sync-notification"></div>
            </div>
        </div>

        <script>
        const today = new Date().toISOString().split('T')[0];

        // ── PAGE NAVIGATION ──
        function showPage(page) {
            document.querySelectorAll('.page-section').forEach(s => s.classList.remove('active'));
            document.querySelectorAll('.offline-nav a').forEach(a => a.classList.remove('active'));
            document.getElementById('page-' + page).classList.add('active');
            event.target.classList.add('active');

            // Load data for page
            if(page === 'inventory')  loadInventory();
            if(page === 'sales')      loadSalesData();
            if(page === 'purchases')  loadPurchasesData();
            if(page === 'suppliers')  loadSuppliersData();
            if(page === 'categories') loadCategoriesData();
            if(page === 'shipments')  loadShipmentsData();
            if(page === 'pending')    loadPendingData();
        }

        function showOfflineForm(id) {
            document.getElementById(id).style.display = 'block';
        }
        function hideOfflineForm(id) {
            document.getElementById(id).style.display = 'none';
        }

        // ── LOAD CACHED DATA ──
        async function loadInventory() {
            const products = await getCachedData('products_cache');
            const cats     = await getCachedData('categories_cache');
            const tbody    = document.getElementById('inventory-table');

            // Populate category dropdown
            const catSelect = document.getElementById('inv_category');
            catSelect.innerHTML = '<option value="">Select category</option>';
            cats.forEach(c => {
                catSelect.innerHTML += `<option value="${c.id}">${c.name}</option>`;
            });

            if(products.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; color:#888;">No cached products</td></tr>';
                return;
            }
            tbody.innerHTML = products.map(p => `
                <tr>
                    <td>${p.name}</td>
                    <td>${p.category_name || 'N/A'}</td>
                    <td>${p.quantity}</td>
                    <td>Rs. ${parseFloat(p.price).toLocaleString()}</td>
                    <td><span class="badge ${p.quantity <= p.low_stock_alert ? 'red' : 'green'}">
                        ${p.quantity <= p.low_stock_alert ? 'Low Stock' : 'In Stock'}
                    </span></td>
                </tr>
            `).join('');
        }

        async function loadSalesData() {
            // Load products for dropdown
            const products = await getCachedData('products_cache');
            const select   = document.getElementById('sale_product');
            select.innerHTML = '<option value="">Select product</option>';
            products.forEach(p => {
                select.innerHTML += `<option value="${p.id}" data-name="${p.name}">${p.name} (Stock: ${p.quantity})</option>`;
            });
            document.getElementById('sale_date').value = today;

            // Load offline sales
            const sales = await getAllRecords('offline_sales');
            const tbody = document.getElementById('sales-table');
            if(sales.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; color:#888;">No offline sales yet</td></tr>';
                return;
            }
            tbody.innerHTML = sales.map(s => `
                <tr>
                    <td>${s.product_name}</td>
                    <td>${s.quantity}</td>
                    <td>${s.sale_date}</td>
                    <td><span class="badge orange">⏳ Pending</span></td>
                </tr>
            `).join('');
        }

        async function loadPurchasesData() {
            const products  = await getCachedData('products_cache');
            const suppliers = await getCachedData('suppliers_cache');

            const pSelect = document.getElementById('pur_product');
            pSelect.innerHTML = '<option value="">Select product</option>';
            products.forEach(p => {
                pSelect.innerHTML += `<option value="${p.id}">${p.name}</option>`;
            });

            const sSelect = document.getElementById('pur_supplier');
            sSelect.innerHTML = '<option value="">Select supplier</option>';
            suppliers.forEach(s => {
                sSelect.innerHTML += `<option value="${s.id}">${s.name}</option>`;
            });

            document.getElementById('pur_date').value = today;

            const purchases = await getAllRecords('offline_purchases');
            const tbody     = document.getElementById('purchases-table');
            if(purchases.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; color:#888;">No offline purchases yet</td></tr>';
                return;
            }
            tbody.innerHTML = purchases.map(p => `
                <tr>
                    <td>${p.product_name || p.product_id}</td>
                    <td>${p.supplier_id}</td>
                    <td>${p.quantity}</td>
                    <td>Rs. ${parseFloat(p.cost_price).toLocaleString()}</td>
                    <td>${p.purchase_date}</td>
                </tr>
            `).join('');
        }

        async function loadSuppliersData() {
            const suppliers = await getCachedData('suppliers_cache');
            const tbody     = document.getElementById('suppliers-table');
            if(suppliers.length === 0) {
                tbody.innerHTML = '<tr><td colspan="3" style="text-align:center; color:#888;">No cached suppliers</td></tr>';
                return;
            }
            tbody.innerHTML = suppliers.map(s => `
                <tr>
                    <td>${s.name}</td>
                    <td>${s.phone || 'N/A'}</td>
                    <td>${s.email || 'N/A'}</td>
                </tr>
            `).join('');
        }

        async function loadCategoriesData() {
            const categories = await getCachedData('categories_cache');
            const tbody      = document.getElementById('categories-table');
            if(categories.length === 0) {
                tbody.innerHTML = '<tr><td colspan="2" style="text-align:center; color:#888;">No cached categories</td></tr>';
                return;
            }
            tbody.innerHTML = categories.map(c => `
                <tr>
                    <td>${c.name}</td>
                    <td>${c.description || 'N/A'}</td>
                </tr>
            `).join('');
        }

        async function loadShipmentsData() {
            const products  = await getCachedData('products_cache');
            const suppliers = await getCachedData('suppliers_cache');

            const supSelect = document.getElementById('ship_supplier');
            supSelect.innerHTML = '<option value="">Select supplier</option>';
            suppliers.forEach(s => {
                supSelect.innerHTML += `<option value="${s.id}">${s.name}</option>`;
            });

            const proSelect = document.getElementById('ship_product');
            proSelect.innerHTML = '<option value="">Select product</option>';
            products.forEach(p => {
                proSelect.innerHTML += `<option value="${p.id}">${p.name}</option>`;
            });

            const expectedDate = new Date();
            expectedDate.setDate(expectedDate.getDate() + 7);
            document.getElementById('ship_expected').value = 
                expectedDate.toISOString().split('T')[0];

            const shipments = await getAllRecords('offline_shipments');
            const tbody     = document.getElementById('shipments-table');
            if(shipments.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; color:#888;">No offline shipments yet</td></tr>';
                return;
            }
            tbody.innerHTML = shipments.map(s => `
                <tr>
                    <td>${s.reference_no}</td>
                    <td>${s.supplier_id}</td>
                    <td>${s.expected_date}</td>
                    <td><span class="badge orange">⏳ Pending</span></td>
                </tr>
            `).join('');
        }

        async function loadPendingData() {
            const stores = [
                { key: 'offline_sales',      label: '💰 Sale' },
                { key: 'offline_purchases',  label: '🛒 Purchase' },
                { key: 'offline_products',   label: '📦 Product' },
                { key: 'offline_suppliers',  label: '🏭 Supplier' },
                { key: 'offline_categories', label: '🏷️ Category' },
                { key: 'offline_shipments',  label: '🚚 Shipment' },
            ];

            let html  = '';
            let total = 0;

            for(const store of stores) {
                const records = await getAllRecords(store.key);
                records.forEach(r => {
                    total++;
                    html += `
                        <div class="pending-item">
                            <strong>${store.label}</strong> — 
                            Saved at: ${new Date(r.created_at).toLocaleString()}
                        </div>
                    `;
                });
            }

            document.getElementById('pending-count').textContent = total;
            document.getElementById('pending-list').innerHTML = total > 0 ? html :
                '<p style="text-align:center; color:#888;">✅ No pending items!</p>';
        }

        // ── SAVE FUNCTIONS ──
        async function saveOfflineSaleForm2() {
            const select  = document.getElementById('sale_product');
            const prod_id = select.value;
            const prod_name = select.options[select.selectedIndex]?.dataset.name || '';
            const qty     = document.getElementById('sale_qty').value;
            const date    = document.getElementById('sale_date').value;

            if(!prod_id || !qty || !date) { alert('Fill all fields!'); return; }

            await saveOfflineSale({
                product_id: parseInt(prod_id), quantity: parseInt(qty),
                sale_date: date, product_name: prod_name
            });
            showNotification('💾 Sale saved offline!', 'warning');
            hideOfflineForm('add-sale-form');
            loadSalesData();
            loadPendingData();
        }

        async function saveOfflinePurchaseForm2() {
            const pSel = document.getElementById('pur_product');
            const sSel = document.getElementById('pur_supplier');
            const prod_id   = pSel.value;
            const prod_name = pSel.options[pSel.selectedIndex]?.text || '';
            const sup_id    = sSel.value;
            const qty       = document.getElementById('pur_qty').value;
            const cost      = document.getElementById('pur_cost').value;
            const date      = document.getElementById('pur_date').value;

            if(!prod_id || !sup_id || !qty || !cost || !date) { alert('Fill all fields!'); return; }

            await saveOfflinePurchase({
                product_id: parseInt(prod_id), supplier_id: parseInt(sup_id),
                quantity: parseInt(qty), cost_price: parseFloat(cost),
                purchase_date: date, product_name: prod_name
            });
            showNotification('💾 Purchase saved offline!', 'warning');
            hideOfflineForm('add-purchase-form');
            loadPurchasesData();
            loadPendingData();
        }

        async function saveOfflineProductForm() {
            const name     = document.getElementById('inv_name').value;
            const category = document.getElementById('inv_category').value;
            const price    = document.getElementById('inv_price').value;
            const quantity = document.getElementById('inv_quantity').value;
            const alert_at = document.getElementById('inv_alert').value;

            if(!name || !price || !quantity) { alert('Fill required fields!'); return; }

            await saveOfflineProduct({
                name, category_id: parseInt(category),
                price: parseFloat(price), quantity: parseInt(quantity),
                low_stock_alert: parseInt(alert_at)
            });
            showNotification('💾 Product saved offline!', 'warning');
            hideOfflineForm('add-product-form');
            loadInventory();
            loadPendingData();
        }

        async function saveOfflineSupplierForm() {
            const name    = document.getElementById('sup_name').value;
            const phone   = document.getElementById('sup_phone').value;
            const email   = document.getElementById('sup_email').value;
            const address = document.getElementById('sup_address').value;

            if(!name) { alert('Supplier name is required!'); return; }

            await saveOfflineSupplier({ name, phone, email, address });
            showNotification('💾 Supplier saved offline!', 'warning');
            hideOfflineForm('add-supplier-form');
            loadSuppliersData();
            loadPendingData();
        }

        async function saveOfflineCategoryForm() {
            const name = document.getElementById('cat_name').value;
            const desc = document.getElementById('cat_desc').value;

            if(!name) { alert('Category name is required!'); return; }

            await saveOfflineCategory({ name, description: desc });
            showNotification('💾 Category saved offline!', 'warning');
            hideOfflineForm('add-category-form');
            loadCategoriesData();
            loadPendingData();
        }

        async function saveOfflineShipmentForm() {
            const ref      = document.getElementById('ship_ref').value;
            const sup_id   = document.getElementById('ship_supplier').value;
            const expected = document.getElementById('ship_expected').value;
            const notes    = document.getElementById('ship_notes').value;
            const prod_id  = document.getElementById('ship_product').value;
            const qty      = document.getElementById('ship_qty').value;

            if(!ref || !sup_id || !expected || !prod_id || !qty) {
                alert('Fill all required fields!'); return;
            }

            await saveOfflineShipment({
                reference_no: ref,
                supplier_id: parseInt(sup_id),
                expected_date: expected,
                notes,
                items: [{ product_id: parseInt(prod_id), quantity: parseInt(qty) }]
            });
            showNotification('💾 Shipment saved offline!', 'warning');
            hideOfflineForm('add-shipment-form');
            loadShipmentsData();
            loadPendingData();
        }

        // Load pending count on start
        loadPendingData();
        </script>
    </body>
    </html>
    <?php
    exit();
}
?>  