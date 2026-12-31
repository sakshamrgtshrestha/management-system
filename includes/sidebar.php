<?php
$current_role = $_SESSION['user_role'];
?>
<div class="sidebar">
    <div class="sidebar-brand">
        <a href="dashboard.php" class="brand-link">
            <span class="brand-logo">
                <img src="/store-management/images/logo-mark.png" alt="BMS logo">
            </span>
            <div class="brand-text">
                <h2>BMS</h2>
                <p>Business Management</p>
            </div>
        </a>
    </div>

    <nav class="sidebar-nav">
        <a href="dashboard.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
            <span class="nav-icon"><img src="/store-management/images/icons/admin-panel.png" alt="" class="nav-img" width="32" height="32"></span> Dashboard
        </a>

        <a href="inventory.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'inventory.php' ? 'active' : ''; ?>">
            <span class="nav-icon"><img src="/store-management/images/icons/inventory.png" alt="" class="nav-img" width="32" height="32"></span> Inventory
        </a>

        <?php if($current_role != 'employee'): ?>
        <a href="categories.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : ''; ?>">
            <span class="nav-icon"><img src="/store-management/images/icons/categories.png" alt="" class="nav-img" width="32" height="32"></span> Categories
        </a>
        <?php endif; ?>

        <a href="sales.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'sales.php' ? 'active' : ''; ?>">
            <span class="nav-icon"><img src="/store-management/images/icons/sales.png" alt="" class="nav-img" width="32" height="32"></span> Sales
        </a>

        <a href="purchases.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'purchases.php' ? 'active' : ''; ?>">
            <span class="nav-icon"><img src="/store-management/images/icons/shopping-cart.png" alt="" class="nav-img" width="32" height="32"></span> Purchases
        </a>

        <a href="shipments.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'shipments.php' ? 'active' : ''; ?>">
            <span class="nav-icon"><img src="/store-management/images/icons/tracking.png" alt="" class="nav-img" width="32" height="32"></span> Shipments
        </a>

        <a href="reorder.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'reorder.php' ? 'active' : ''; ?>">
            <span class="nav-icon"><img src="/store-management/images/icons/reorder.png" alt="" class="nav-img" width="32" height="32"></span> Smart Reorder
        </a>

        <?php if($current_role != 'employee'): ?>
        <a href="suppliers.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'suppliers.php' ? 'active' : ''; ?>">
            <span class="nav-icon"><img src="/store-management/images/icons/supplier.png" alt="" class="nav-img" width="32" height="32"></span> Suppliers
        </a>
        <?php endif; ?>

        <?php if($current_role == 'admin'): ?>
        <a href="users.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>">
            <span class="nav-icon"><img src="/store-management/images/icons/group.png" alt="" class="nav-img" width="32" height="32"></span> Users
        </a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <p style="display:flex; align-items:center; gap:8px; margin-bottom:2px;">
            <img src="/store-management/images/icons/system-administration.png" alt=""
                 style="width:28px; height:28px; padding:2px; background:#ffffff; border-radius:7px; object-fit:contain;">
            <?php echo $_SESSION['user_name']; ?>
        </p>
        <p class="role-badge"><?php echo strtoupper($_SESSION['user_role']); ?></p>

        <a href="logout.php" class="btn-logout">Logout</a>
    </div>
</div>