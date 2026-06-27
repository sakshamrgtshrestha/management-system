<?php
require 'db.php';
require 'permissions.php';
requirePermission($conn, $_SESSION['user_role'], 'inventory', 'can_view');
requirePermission($conn, $_SESSION['user_role'], 'sales', 'can_view');
requirePermission($conn, $_SESSION['user_role'], 'purchases', 'can_view');
requirePermission($conn, $_SESSION['user_role'], 'suppliers', 'can_view');
requirePermission($conn, $_SESSION['user_role'], 'categories', 'can_view');

function getTotalProducts($conn) {
    $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM products");
    $row = mysqli_fetch_assoc($result);
    return $row['total'];
}

function getTotalSuppliers($conn) {
    $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM suppliers");
    $row = mysqli_fetch_assoc($result);
    return $row['total'];
}

function getTodaySales($conn) {
    $today = date('Y-m-d');
    $result = mysqli_query($conn, "SELECT SUM(total) as total FROM sales WHERE sale_date='$today'");
    $row = mysqli_fetch_assoc($result);
    return $row['total'] ? $row['total'] : 0;
}

function getLowStockCount($conn) {
    $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM products WHERE quantity <= low_stock_alert");
    $row = mysqli_fetch_assoc($result);
    return $row['total'];
}

function getRecentSales($conn) {
    $result = mysqli_query($conn, "
        SELECT s.*, p.name as product_name, u.name as sold_by 
        FROM sales s
        JOIN products p ON s.product_id = p.id
        JOIN users u ON s.user_id = u.id
        ORDER BY s.created_at DESC LIMIT 5
    ");
    return $result;
}

function getLowStockProducts($conn) {
    $result = mysqli_query($conn, "
        SELECT p.*, c.name as category_name 
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.quantity <= p.low_stock_alert
    ");
    return $result;
}
?>