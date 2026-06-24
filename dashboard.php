<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
require 'php/functions.php';

$totalProducts  = getTotalProducts($conn);
$totalSuppliers = getTotalSuppliers($conn);
$todaySales     = getTodaySales($conn);
$lowStockCount  = getLowStockCount($conn);
$recentSales    = getRecentSales($conn);
$lowStockItems  = getLowStockProducts($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BMS - Dashboard</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="main-body">

<div class="wrapper">
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">

        <!-- TOP BAR -->
        <div class="topbar">
            <h1 class="page-title">Dashboard</h1>
            <p class="topbar-date"><?php echo date('l, d F Y'); ?></p>
        </div>

        <!-- STAT CARDS -->
        <div class="stats-grid">
            <div class="stat-card blue">
                <div class="stat-icon">📦</div>
                <div class="stat-info">
                    <h3><?php echo $totalProducts; ?></h3>
                    <p>Total Products</p>
                </div>
            </div>
            <div class="stat-card green">
                <div class="stat-icon">💰</div>
                <div class="stat-info">
                    <h3>Rs. <?php echo number_format($todaySales, 2); ?></h3>
                    <p>Today's Sales</p>
                </div>
            </div>
            <div class="stat-card orange">
                <div class="stat-icon">🚨</div>
                <div class="stat-info">
                    <h3><?php echo $lowStockCount; ?></h3>
                    <p>Low Stock Items</p>
                </div>
            </div>
            <div class="stat-card purple">
                <div class="stat-icon">🏭</div>
                <div class="stat-info">
                    <h3><?php echo $totalSuppliers; ?></h3>
                    <p>Total Suppliers</p>
                </div>
            </div>
        </div>

        <!-- BOTTOM SECTION -->
        <div class="dashboard-grid">

            <!-- RECENT SALES -->
            <div class="card">
                <div class="card-header">
                    <h2>Recent Sales</h2>
                </div>
                <div class="card-body">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Qty</th>
                                <th>Total</th>
                                <th>Sold By</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(mysqli_num_rows($recentSales) > 0): ?>
                                <?php while($sale = mysqli_fetch_assoc($recentSales)): ?>
                                <tr>
                                    <td><?php echo $sale['product_name']; ?></td>
                                    <td><?php echo $sale['quantity']; ?></td>
                                    <td>Rs. <?php echo number_format($sale['total'], 2); ?></td>
                                    <td><?php echo $sale['sold_by']; ?></td>
                                    <td><?php echo $sale['sale_date']; ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align:center; color:#888;">
                                        No sales recorded yet
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- LOW STOCK ALERTS -->
            <div class="card">
                <div class="card-header">
                    <h2>⚠️ Low Stock Alerts</h2>
                </div>
                <div class="card-body">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Category</th>
                                <th>Stock</th>
                                <th>Alert At</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(mysqli_num_rows($lowStockItems) > 0): ?>
                                <?php while($item = mysqli_fetch_assoc($lowStockItems)): ?>
                                <tr>
                                    <td><?php echo $item['name']; ?></td>
                                    <td><?php echo $item['category_name']; ?></td>
                                    <td><span class="badge red"><?php echo $item['quantity']; ?></span></td>
                                    <td><?php echo $item['low_stock_alert']; ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" style="text-align:center; color:#888;">
                                        ✅ All products well stocked!
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

</body>
</html>