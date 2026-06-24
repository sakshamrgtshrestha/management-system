<div class="sidebar">
    <div class="sidebar-brand">
        <h2>BMS</h2>
        <p>Business Management</p>
    </div>

    <nav class="sidebar-nav">
        <a href="dashboard.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
            <span class="nav-icon">📊</span> Dashboard
        </a>
        <a href="inventory.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'inventory.php' ? 'active' : ''; ?>">
            <span class="nav-icon">📦</span> Inventory
        </a>
        <a href="sales.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'sales.php' ? 'active' : ''; ?>">
            <span class="nav-icon">💰</span> Sales
        </a>
        <a href="suppliers.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'suppliers.php' ? 'active' : ''; ?>">
            <span class="nav-icon">🏭</span> Suppliers
        </a>
        <?php if($_SESSION['user_role'] == 'admin'): ?>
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