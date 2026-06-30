<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
require 'php/functions.php';
requirePermission($conn, $_SESSION['user_role'], 'sales', 'can_view');

// ── ADD SALE ──
if(isset($_POST['add_sale'])) {
    requirePermission($conn, $_SESSION['user_role'], 'sales', 'can_add');
    $product_id = intval($_POST['product_id']);
    $quantity   = intval($_POST['quantity']);
    $sale_date  = $_POST['sale_date'];
    $user_id    = $_SESSION['user_id'];

    $product = mysqli_fetch_assoc(mysqli_query($conn, 
        "SELECT * FROM products WHERE id=$product_id"));

    if(!$product) {
        $error = "Product not found!";
    } elseif($quantity > $product['quantity']) {
        $error = "Not enough stock! Available: " . $product['quantity'];
    } else {
        $sale_price = $product['price'];
        $total      = $sale_price * $quantity;

        mysqli_query($conn, "INSERT INTO sales 
            (product_id, user_id, quantity, sale_price, total, sale_date) 
            VALUES ($product_id, $user_id, $quantity, $sale_price, $total, '$sale_date')");

        mysqli_query($conn, "UPDATE products 
            SET quantity = quantity - $quantity 
            WHERE id = $product_id");

        header("Location: sales.php?msg=added");
        exit();
    }
}

// ── DELETE SALE ──
if(isset($_GET['delete'])) {
    requirePermission($conn, $_SESSION['user_role'], 'sales', 'can_delete');
    $id = intval($_GET['delete']);
    $sale = mysqli_fetch_assoc(mysqli_query($conn, 
        "SELECT * FROM sales WHERE id=$id"));
    if($sale) {
        mysqli_query($conn, "UPDATE products 
            SET quantity = quantity + {$sale['quantity']} 
            WHERE id = {$sale['product_id']}");
        mysqli_query($conn, "DELETE FROM sales WHERE id=$id");
    }
    header("Location: sales.php?msg=deleted");
    exit();
}

// ── FILTERS ──
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to   = isset($_GET['date_to'])   ? $_GET['date_to']   : '';

$query = "SELECT s.*, p.name as product_name, u.name as sold_by 
          FROM sales s
          JOIN products p ON s.product_id = p.id
          JOIN users u ON s.user_id = u.id
          WHERE 1=1";
if($date_from) $query .= " AND s.sale_date >= '$date_from'";
if($date_to)   $query .= " AND s.sale_date <= '$date_to'";
$query .= " ORDER BY s.created_at DESC";
$sales = mysqli_query($conn, $query);

$total_query = "SELECT SUM(total) as grand_total FROM sales WHERE 1=1";
if($date_from) $total_query .= " AND sale_date >= '$date_from'";
if($date_to)   $total_query .= " AND sale_date <= '$date_to'";
$total_result = mysqli_fetch_assoc(mysqli_query($conn, $total_query));
$grand_total  = $total_result['grand_total'] ?? 0;

$products_list = mysqli_query($conn, 
    "SELECT * FROM products WHERE quantity > 0 ORDER BY name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BMS - Sales</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="main-body">

<div class="wrapper">
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">

        <div class="topbar">
            <h1 class="page-title">Sales</h1>
            <?php if(hasPermission($conn, $_SESSION['user_role'], 'sales', 'can_add')): ?>
            <button class="btn-primary" onclick="toggleModal('addSaleModal')">
                + Record Sale
            </button>
            <?php endif; ?>
        </div>

        <?php if(isset($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if(isset($_GET['msg'])): ?>
            <?php
                $msgs = [
                    'added'   => ['✅ Sale recorded successfully!', 'success'],
                    'deleted' => ['🗑️ Sale deleted and stock restored!', 'error'],
                ];
                $m = $msgs[$_GET['msg']] ?? null;
            ?>
            <?php if($m): ?>
                <div class="alert alert-<?php echo $m[1]; ?>" id="autoAlert">
                    <?php echo $m[0]; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <div class="card" style="margin-bottom:16px;">
            <div class="card-body">
                <form method="GET" action="" class="filter-form">
                    <label style="font-size:13px; color:#555;">From:</label>
                    <input type="date" name="date_from" 
                           value="<?php echo $date_from; ?>"
                           class="filter-input" style="width:150px;">
                    <label style="font-size:13px; color:#555;">To:</label>
                    <input type="date" name="date_to" 
                           value="<?php echo $date_to; ?>"
                           class="filter-input" style="width:150px;">
                    <button type="submit" class="btn-primary">Filter</button>
                    <a href="sales.php" class="btn-secondary">Reset</a>
                    <div style="margin-left:auto; font-weight:700; color:#2e7d32; font-size:15px;">
                        Total: Rs. <?php echo number_format($grand_total, 2); ?>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>Sales History</h2>
            </div>
            <div class="card-body">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Product</th>
                            <th>Qty Sold</th>
                            <th>Sale Price</th>
                            <th>Total</th>
                            <th>Sold By</th>
                            <th>Date</th>
                            <?php if(hasPermission($conn, $_SESSION['user_role'], 'sales', 'can_delete')): ?>
                            <th>Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($sales) > 0): ?>
                            <?php $i = 1; while($sale = mysqli_fetch_assoc($sales)): ?>
                            <tr>
                                <td><?php echo $i++; ?></td>
                                <td><?php echo $sale['product_name']; ?></td>
                                <td><?php echo $sale['quantity']; ?></td>
                                <td>Rs. <?php echo number_format($sale['sale_price'], 2); ?></td>
                                <td><strong>Rs. <?php echo number_format($sale['total'], 2); ?></strong></td>
                                <td><?php echo $sale['sold_by']; ?></td>
                                <td><?php echo $sale['sale_date']; ?></td>
                                <?php if(hasPermission($conn, $_SESSION['user_role'], 'sales', 'can_delete')): ?>
                                <td>
                                    <a href="sales.php?delete=<?php echo $sale['id']; ?>"
                                       class="btn-delete"
                                       onclick="return confirm('Delete this sale? Stock will be restored.')">
                                       Delete
                                    </a>
                                </td>
                                <?php endif; ?>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align:center; color:#888; padding:30px;">
                                    No sales recorded yet!
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php if(hasPermission($conn, $_SESSION['user_role'], 'sales', 'can_add')): ?>
<div class="modal-overlay" id="addSaleModal">
    <div class="modal">
        <div class="modal-header">
            <h2>Record New Sale</h2>
            <button onclick="toggleModal('addSaleModal')" class="modal-close">✕</button>
        </div>
        <form id="saleForm" method="POST" action="">
            <div class="modal-body">
                <div class="form-group">
                    <label>Select Product</label>
                    <select name="product_id" id="product_select" 
                            required onchange="updatePrice()">
                        <option value="">-- Select Product --</option>
                        <?php 
                        mysqli_data_seek($products_list, 0);
                        while($p = mysqli_fetch_assoc($products_list)): ?>
                            <option value="<?php echo $p['id']; ?>"
                                    data-price="<?php echo $p['price']; ?>"
                                    data-stock="<?php echo $p['quantity']; ?>">
                                <?php echo $p['name']; ?> 
                                (Stock: <?php echo $p['quantity']; ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Unit Price (Rs.)</label>
                        <input type="text" id="unit_price" readonly style="background:#f5f5f5;">
                    </div>
                    <div class="form-group">
                        <label>Available Stock</label>
                        <input type="text" id="avail_stock" readonly style="background:#f5f5f5;">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Quantity to Sell</label>
                        <input type="number" name="quantity" id="qty_input"
                               min="1" required onchange="calcTotal()" oninput="calcTotal()">
                    </div>
                    <div class="form-group">
                        <label>Sale Date</label>
                        <input type="date" name="sale_date" id="sale_date"
                               value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Total Amount</label>
                    <input type="text" id="total_amount" readonly 
                           style="background:#e8f5e9; font-weight:700; 
                           color:#2e7d32; font-size:16px;">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="toggleModal('addSaleModal')" 
                        class="btn-secondary">Cancel</button>
                <button type="submit" name="add_sale" 
                        class="btn-primary">Record Sale</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script src="js/db.js"></script>
<script src="js/sync.js"></script>
<script>
function toggleModal(id) {
    const modal = document.getElementById(id);
    if(modal) modal.classList.toggle('active');
}
function updatePrice() {
    const select = document.getElementById('product_select');
    const option = select.options[select.selectedIndex];
    const price  = option.dataset.price || '';
    const stock  = option.dataset.stock || '';
    document.getElementById('unit_price').value   = price ? 'Rs. ' + parseFloat(price).toLocaleString() : '';
    document.getElementById('avail_stock').value  = stock;
    document.getElementById('qty_input').max      = stock;
    document.getElementById('total_amount').value = '';
}
function calcTotal() {
    const select = document.getElementById('product_select');
    const option = select.options[select.selectedIndex];
    const price  = parseFloat(option.dataset.price) || 0;
    const qty    = parseInt(document.getElementById('qty_input').value) || 0;
    const total  = price * qty;
    document.getElementById('total_amount').value = 
        total > 0 ? 'Rs. ' + total.toLocaleString() : '';
}
setTimeout(() => {
    const a = document.getElementById('autoAlert');
    if(a) a.style.display = 'none';
}, 3000);

// ── OFFLINE SALE HANDLER ──
document.getElementById('saleForm').addEventListener('submit', async function(e) {
    e.preventDefault(); // ALWAYS prevent default first

    const select      = document.getElementById('product_select');
    const product_id  = select.value;
    const quantity    = document.getElementById('qty_input').value;
    const sale_date   = document.getElementById('sale_date').value;
    const productName = select.options[select.selectedIndex].text;

    if(!product_id || !quantity) {
        alert('Please fill all fields!');
        return;
    }

    // CHECK CONNECTION by pinging server
    let isOnline = false;
    try {
        const ping = await fetch('/store-management/php/ping.php', {
            method: 'GET',
            cache: 'no-store'
        });
        isOnline = ping.ok;
    } catch(err) {
        isOnline = false;
    }

    if(isOnline) {
        // ONLINE - submit form normally via fetch
        const formData = new FormData(this);
        try {
            const response = await fetch('sales.php', {
                method: 'POST',
                body: formData
            });
            if(response.ok) {
                showNotification('✅ Sale recorded successfully!', 'success');
                toggleModal('addSaleModal');
                this.reset();
                // Reload table after 1 second
                setTimeout(() => window.location.reload(), 1500);
            }
        } catch(err) {
            showNotification('❌ Error recording sale!', 'error');
        }
    } else {
        // OFFLINE - save to IndexedDB
        try {
            await saveOfflineSale({
                product_id:   parseInt(product_id),
                quantity:     parseInt(quantity),
                sale_date:    sale_date,
                product_name: productName,
                saved_at:     new Date().toISOString()
            });

            toggleModal('addSaleModal');
            this.reset();
            showNotification('💾 Sale saved offline! Will sync when online.', 'warning');
            updateSyncStatus();

        } catch(err) {
            console.error('Failed to save offline:', err);
            showNotification('❌ Failed to save offline!', 'error');
        }
    }
});
</script>
</body>
</html>