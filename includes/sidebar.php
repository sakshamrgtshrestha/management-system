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
        <a href="logout.php" class="btn-logout">Logout</a>
    </div>
</div>