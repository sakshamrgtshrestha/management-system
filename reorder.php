<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
require 'php/functions.php';
requirePermission($conn, $_SESSION['user_role'], 'inventory', 'can_view');

$suggestions = getReorderSuggestions($conn);

$critical = array_filter($suggestions, fn($s) => $s['urgency'] === 'critical');
$warning  = array_filter($suggestions, fn($s) => $s['urgency'] === 'warning');
$low      = array_filter($suggestions, fn($s) => $s['urgency'] === 'low');
$good     = array_filter($suggestions, fn($s) => $s['urgency'] === 'good');

$total_reorder_cost = array_sum(array_column(
    array_filter($suggestions, fn($s) => $s['urgency'] !== 'good'),
    'reorder_cost'
));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BMS - Smart Reorder</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="main-body">

<div class="wrapper">
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">

        <!-- TOPBAR -->
        <div class="topbar">
            <div>
                <h1 class="page-title">🧠 Smart Reorder Suggestions</h1>
                <p style="color:#888; font-size:13px; margin-top:4px;">
                    Based on average daily sales over the last 30 days
                </p>
            </div>
            <p class="topbar-date"><?php echo date('l, d F Y'); ?></p>
        </div>

        <!-- SUMMARY CARDS -->
        <div class="stats-grid" style="margin-bottom:20px;">
            <div class="stat-card" style="background:#c62828;">
                <div class="stat-icon">🔴</div>
                <div class="stat-info">
                    <h3><?php echo count($critical); ?></h3>
                    <p>Critical (≤7 days)</p>
                </div>
            </div>
            <div class="stat-card" style="background:#e65100;">
                <div class="stat-icon">🟡</div>
                <div class="stat-info">
                    <h3><?php echo count($warning); ?></h3>
                    <p>Warning (≤14 days)</p>
                </div>
            </div>
            <div class="stat-card" style="background:#0277bd;">
                <div class="stat-icon">🔵</div>
                <div class="stat-info">
                    <h3><?php echo count($low); ?></h3>
                    <p>Low (≤30 days)</p>
                </div>
            </div>
            <div class="stat-card" style="background:#2e7d32;">
                <div class="stat-icon">💰</div>
                <div class="stat-info">
                    <h3>Rs. <?php echo number_format($total_reorder_cost, 0); ?></h3>
                    <p>Est. Reorder Cost</p>
                </div>
            </div>
        </div>

        <!-- FILTER TABS -->
        <div style="display:flex; gap:8px; margin-bottom:16px;">
            <button onclick="filterTable('all')" 
                    class="btn-primary" id="tab-all">
                All (<?php echo count($suggestions); ?>)
            </button>
            <button onclick="filterTable('critical')" 
                    class="btn-delete" id="tab-critical"
                    style="padding:9px 18px; border-radius:7px; 
                    cursor:pointer; font-weight:600; font-size:13px;">
                🔴 Critical (<?php echo count($critical); ?>)
            </button>
            <button onclick="filterTable('warning')" 
                    style="padding:9px 18px; background:#fff3e0; 
                    color:#e65100; border:none; border-radius:7px; 
                    cursor:pointer; font-weight:600; font-size:13px;"
                    id="tab-warning">
                🟡 Warning (<?php echo count($warning); ?>)
            </button>
            <button onclick="filterTable('good')" 
                    style="padding:9px 18px; background:#e8f5e9; 
                    color:#2e7d32; border:none; border-radius:7px; 
                    cursor:pointer; font-weight:600; font-size:13px;"
                    id="tab-good">
                🟢 Good (<?php echo count($good); ?>)
            </button>
        </div>

        <!-- REORDER TABLE -->
        <div class="card">
            <div class="card-header">
                <h2>Reorder Analysis — All Products</h2>
            </div>
            <div class="card-body">
                <table class="data-table" id="reorderTable">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Current Stock</th>
                            <th>Avg Sales/Day</th>
                            <th>Sold (30 days)</th>
                            <th>Days Remaining</th>
                            <th>Suggested Reorder</th>
                            <th>Est. Cost</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($suggestions) > 0): ?>
                            <?php foreach($suggestions as $s): ?>
                            <tr class="urgency-row" 
                                data-urgency="<?php echo $s['urgency']; ?>">
                                <td><strong><?php echo $s['name']; ?></strong></td>
                                <td><?php echo $s['category'] ?? 'N/A'; ?></td>
                                <td>
                                    <span class="badge <?php echo $s['current_stock'] <= 5 ? 'red' : 'green'; ?>">
                                        <?php echo $s['current_stock']; ?> units
                                    </span>
                                </td>
                                <td><?php echo $s['avg_daily_sales']; ?> units</td>
                                <td><?php echo $s['sold_last_30']; ?> units</td>
                                <td>
                                    <?php
                                    $d = $s['days_remaining'];
                                    $color = $d <= 7 ? '#c62828' : ($d <= 14 ? '#e65100' : ($d <= 30 ? '#0277bd' : '#2e7d32'));
                                    ?>
                                    <strong style="color:<?php echo $color; ?>">
                                        <?php echo $d == 999 ? '∞' : $d . ' days'; ?>
                                    </strong>
                                </td>
                                <td>
                                    <?php if($s['suggested_reorder'] > 0): ?>
                                        <span style="color:#1a237e; font-weight:600;">
                                            <?php echo $s['suggested_reorder']; ?> units
                                        </span>
                                    <?php else: ?>
                                        <span style="color:#888;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>Rs. <?php echo number_format($s['reorder_cost'], 0); ?></td>
                                <td>
                                    <?php
                                    $bg = [
                                        'critical' => '#ffebee',
                                        'warning'  => '#fff3e0',
                                        'low'      => '#e3f2fd',
                                        'good'     => '#e8f5e9',
                                    ][$s['urgency']];
                                    $fc = [
                                        'critical' => '#c62828',
                                        'warning'  => '#e65100',
                                        'low'      => '#0277bd',
                                        'good'     => '#2e7d32',
                                    ][$s['urgency']];
                                    ?>
                                    <span style="background:<?php echo $bg; ?>; 
                                        color:<?php echo $fc; ?>;
                                        padding:4px 10px; border-radius:20px;
                                        font-size:12px; font-weight:600;">
                                        <?php echo $s['urgency_label']; ?>
                                    </span>
                                    <br>
                                    <small style="color:#888; font-size:11px;">
                                        <?php echo $s['urgency_msg']; ?>
                                    </small>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" style="text-align:center; 
                                    color:#888; padding:30px;">
                                    No products found!
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- HOW IT WORKS -->
        <div class="card" style="margin-top:16px;">
            <div class="card-header">
                <h2>ℹ️ How Smart Reorder Works</h2>
            </div>
            <div class="card-body">
                <div style="display:grid; grid-template-columns:1fr 1fr 1fr 1fr; gap:16px;">
                    <div style="text-align:center; padding:16px;">
                        <div style="font-size:32px;">📊</div>
                        <h3 style="color:#1a237e; font-size:13px; margin:8px 0 4px;">Step 1</h3>
                        <p style="font-size:12px; color:#666;">Calculates average daily sales from the last 30 days of sales data</p>
                    </div>
                    <div style="text-align:center; padding:16px;">
                        <div style="font-size:32px;">📅</div>
                        <h3 style="color:#1a237e; font-size:13px; margin:8px 0 4px;">Step 2</h3>
                        <p style="font-size:12px; color:#666;">Divides current stock by daily average to find days of stock remaining</p>
                    </div>
                    <div style="text-align:center; padding:16px;">
                        <div style="font-size:32px;">🧮</div>
                        <h3 style="color:#1a237e; font-size:13px; margin:8px 0 4px;">Step 3</h3>
                        <p style="font-size:12px; color:#666;">Suggests reorder quantity = 30-day supply based on sales velocity</p>
                    </div>
                    <div style="text-align:center; padding:16px;">
                        <div style="font-size:32px;">🚨</div>
                        <h3 style="color:#1a237e; font-size:13px; margin:8px 0 4px;">Step 4</h3>
                        <p style="font-size:12px; color:#666;">Assigns urgency: Critical ≤7 days, Warning ≤14, Low ≤30, Good 30+</p>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script src="/store-management/js/db.js"></script>
<script src="/store-management/js/sync.js"></script>
<script>
function filterTable(urgency) {
    const rows = document.querySelectorAll('.urgency-row');
    rows.forEach(row => {
        if(urgency === 'all' || row.dataset.urgency === urgency) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}
</script>

</body>
</html>