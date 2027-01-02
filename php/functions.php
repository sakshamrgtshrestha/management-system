<?php
require 'db.php';
require 'permissions.php';
requirePermission($conn, $_SESSION['user_role'], 'inventory', 'can_view');
requirePermission($conn, $_SESSION['user_role'], 'sales', 'can_view');
requirePermission($conn, $_SESSION['user_role'], 'purchases', 'can_view');
requirePermission($conn, $_SESSION['user_role'], 'suppliers', 'can_view');
requirePermission($conn, $_SESSION['user_role'], 'categories', 'can_view');

function getTotalProducts($conn) {
    $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM products WHERE is_active=1");
    $row = mysqli_fetch_assoc($result);
    return $row['total'];
}

function getTotalSuppliers($conn) {
    $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM suppliers WHERE is_active=1");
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
    $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM products WHERE quantity <= low_stock_alert AND is_active=1");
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
        WHERE p.quantity <= p.low_stock_alert AND p.is_active=1
    ");
    return $result;
}
// ── SMART REORDER SUGGESTIONS ──
function getReorderSuggestions($conn) {
    $result = mysqli_query($conn, "
        SELECT 
            p.id,
            p.name,
            p.quantity as current_stock,
            p.price,
            p.low_stock_alert,
            c.name as category_name,
            
            -- Average daily sales over last 30 days
            COALESCE(
                SUM(s.quantity) / 30, 0
            ) as avg_daily_sales,
            
            -- Total sold in last 30 days
            COALESCE(SUM(s.quantity), 0) as sold_last_30_days

        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN sales s ON s.product_id = p.id 
            AND s.sale_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        WHERE p.is_active=1
        GROUP BY p.id, p.name, p.quantity, p.price,         
                 p.low_stock_alert, c.name
        ORDER BY avg_daily_sales DESC
    ");

    $suggestions = [];

    while($row = mysqli_fetch_assoc($result)) {
        $avg  = floatval($row['avg_daily_sales']);
        $stock = intval($row['current_stock']);

        // Days of stock remaining
        if($avg > 0) {
            $days_remaining = round($stock / $avg);
        } else {
            $days_remaining = 999; // No sales = no urgency
        }

        // Suggested reorder = 30 day supply
        $suggested_reorder = max(
            round($avg * 30),
            $row['low_stock_alert'] * 3
        );

        // Urgency level
        if($days_remaining <= 7) {
            $urgency = 'critical';
            $urgency_label = '🔴 Critical';
            $urgency_msg = 'Reorder immediately!';
        } elseif($days_remaining <= 14) {
            $urgency = 'warning';
            $urgency_label = '🟡 Warning';
            $urgency_msg = 'Reorder within a week';
        } elseif($days_remaining <= 30) {
            $urgency = 'low';
            $urgency_label = '🔵 Low';
            $urgency_msg = 'Plan to reorder soon';
        } else {
            $urgency = 'good';
            $urgency_label = '🟢 Good';
            $urgency_msg = 'Stock level is healthy';
        }

        $suggestions[] = [
            'id'               => $row['id'],
            'name'             => $row['name'],
            'category'         => $row['category_name'],
            'current_stock'    => $stock,
            'price'            => $row['price'],
            'avg_daily_sales'  => round($avg, 2),
            'sold_last_30'     => $row['sold_last_30_days'],
            'days_remaining'   => $days_remaining,
            'suggested_reorder'=> $suggested_reorder,
            'reorder_cost'     => $suggested_reorder * $row['price'],
            'urgency'          => $urgency,
            'urgency_label'    => $urgency_label,
            'urgency_msg'      => $urgency_msg,
        ];
    }

    // Sort by urgency (critical first)
    $order = ['critical' => 0, 'warning' => 1, 'low' => 2, 'good' => 3];
    usort($suggestions, fn($a, $b) => 
        $order[$a['urgency']] - $order[$b['urgency']]
    );

    return $suggestions;
}

// ── COUNT CRITICAL REORDERS (for dashboard badge) ──
function getCriticalReorderCount($conn) {
    $suggestions = getReorderSuggestions($conn);
    return count(array_filter($suggestions, 
        fn($s) => $s['urgency'] === 'critical' || $s['urgency'] === 'warning'
    ));
}
?>