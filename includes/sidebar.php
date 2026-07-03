<?php
$current_role = $_SESSION['user_role'];
?>
<div class="sidebar">
    <div class="sidebar-brand">
        <h2>BMS</h2>
        <p>Business Management</p>
    </div>

    <nav class="sidebar-nav">
        <!-- DASHBOARD - everyone -->
        <a href="dashboard.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
            <span class="nav-icon">📊</span> Dashboard
        </a>

        <!-- INVENTORY - everyone can view -->
        <a href="inventory.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'inventory.php' ? 'active' : ''; ?>">
            <span class="nav-icon">📦</span> Inventory
        </a>

        <!-- CATEGORIES - admin & manager -->
        <?php if($current_role != 'employee'): ?>
        <a href="categories.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : ''; ?>">
            <span class="nav-icon">🏷️</span> Categories
        </a>
        <?php endif; ?>

        <!-- SALES - everyone -->
        <a href="sales.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'sales.php' ? 'active' : ''; ?>">
            <span class="nav-icon">💰</span> Sales
        </a>

        <!-- PURCHASES - everyone -->
        <a href="purchases.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'purchases.php' ? 'active' : ''; ?>">
            <span class="nav-icon">🛒</span> Purchases
        </a>

        <!-- SHIPMENTS - everyone -->
        <a href="shipments.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'shipments.php' ? 'active' : ''; ?>">
            <span class="nav-icon">🚚</span> Shipments
        </a>
        <a href="reorder.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'reorder.php' ? 'active' : ''; ?>">
    <span class="nav-icon">🧠</span> Smart Reorder
</a>

        <!-- SUPPLIERS - admin & manager -->
        <?php if($current_role != 'employee'): ?>
        <a href="suppliers.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'suppliers.php' ? 'active' : ''; ?>">
            <span class="nav-icon">🏭</span> Suppliers
        </a>
        <?php endif; ?>

        <!-- USERS - admin only -->
        <?php if($current_role == 'admin'): ?>
        <a href="users.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>">
            <span class="nav-icon">👥</span> Users
        </a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <p>👤 <?php echo $_SESSION['user_name']; ?></p>
        <p class="role-badge"><?php echo strtoupper($_SESSION['user_role']); ?></p>

        <!-- SYNC BADGE -->
        <div id="sync-badge" style="display:none;
            background:#e65100; color:white;
            padding:4px 10px; border-radius:20px;
            font-size:11px; margin-bottom:8px;">
        </div>

        <!-- SYNC BUTTON -->
        <button onclick="syncToServer()" style="
            width:100%; padding:8px;
            background:rgba(255,255,255,0.1);
            color:white; border:none;
            border-radius:6px; cursor:pointer;
            font-size:12px; margin-bottom:8px;">
            🔄 Sync Now
        </button>

        <a href="logout.php" class="btn-logout">Logout</a>
    </div>
</div>