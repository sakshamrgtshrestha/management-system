<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
require 'php/functions.php';
requirePermission($conn, $_SESSION['user_role'], 'purchases', 'can_view');

// ── DELETE PURCHASE ──
if(isset($_GET['delete'])) {
    requirePermission($conn, $_SESSION['user_role'], 'purchases', 'can_delete');
    $id = intval($_GET['delete']);
    $purchase = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT * FROM purchases WHERE id=$id"));
    if($purchase) {
        mysqli_query($conn, "UPDATE products 
            SET quantity = quantity - {$purchase['quantity']} 
            WHERE id = {$purchase['product_id']}");
        mysqli_query($conn, "DELETE FROM purchases WHERE id=$id");
    }
    header("Location: purchases.php?msg=deleted");
    exit();
}

// ── ADD PURCHASE ──
if(isset($_POST['add_purchase'])) {
    requirePermission($conn, $_SESSION['user_role'], 'purchases', 'can_add');
    $product_id    = intval($_POST['product_id']);
    $supplier_id   = intval($_POST['supplier_id']);
    $quantity      = intval($_POST['quantity']);
    $cost_price    = floatval($_POST['cost_price']);
    $purchase_date = $_POST['purchase_date'];

    mysqli_query($conn, "INSERT INTO purchases 
        (product_id, supplier_id, quantity, cost_price, purchase_date) 
        VALUES ($product_id, $supplier_id, $quantity, $cost_price, '$purchase_date')");

    mysqli_query($conn, "UPDATE products 
        SET quantity = quantity + $quantity 
        WHERE id = $product_id");

    header("Location: purchases.php?msg=added");
    exit();
}

// ── FILTERS ──
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to   = isset($_GET['date_to'])   ? $_GET['date_to']   : '';

// Validate date format (YYYY-MM-DD) to prevent SQL injection
function isValidDate($date) {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}
if($date_from && !isValidDate($date_from)) { $date_from = ''; }
if($date_to && !isValidDate($date_to))   { $date_to = ''; }

$query = "SELECT pu.*, p.name as product_name, s.name as supplier_name
          FROM purchases pu
          JOIN products p ON pu.product_id = p.id
          JOIN suppliers s ON pu.supplier_id = s.id
          WHERE 1=1";
if($date_from) $query .= " AND pu.purchase_date >= '$date_from'";
if($date_to)   $query .= " AND pu.purchase_date <= '$date_to'";
$query .= " ORDER BY pu.created_at DESC";
$purchases = mysqli_query($conn, $query);

$total_query = "SELECT SUM(cost_price * quantity) as grand_total FROM purchases WHERE 1=1";
if($date_from) $total_query .= " AND purchase_date >= '$date_from'";
if($date_to)   $total_query .= " AND purchase_date <= '$date_to'";
$total_result = mysqli_fetch_assoc(mysqli_query($conn, $total_query));
$grand_total  = $total_result['grand_total'] ?? 0;

$products_list  = mysqli_query($conn, "SELECT * FROM products WHERE is_active=1 ORDER BY name");
$suppliers_list = mysqli_query($conn, "SELECT * FROM suppliers WHERE is_active=1 ORDER BY name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BMS - Purchases</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="main-body">

<div class="wrapper">
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">

        <div class="topbar">
            <h1 class="page-title">Purchases / Stock In</h1>
            <?php if(hasPermission($conn, $_SESSION['user_role'], 'purchases', 'can_add')): ?>
            <button class="btn-primary" onclick="toggleModal('addModal')">
                + Record Purchase
            </button>
            <?php endif; ?>
        </div>

        <?php if(isset($_GET['msg'])): ?>
            <?php
                $msgs = [
                    'added'   => ['✅ Purchase recorded & stock updated!', 'success'],
                    'deleted' => ['🗑️ Purchase deleted & stock reduced!', 'error'],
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
                    <a href="purchases.php" class="btn-secondary">Reset</a>
                    <div style="margin-left:auto; font-weight:700; 
                                color:#c62828; font-size:15px;">
                        Total Cost: Rs. <?php echo number_format($grand_total, 2); ?>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>Purchase History</h2>
            </div>
            <div class="card-body">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Product</th>
                            <th>Supplier</th>
                            <th>Qty Received</th>
                            <th>Cost Price</th>
                            <th>Total Cost</th>
                            <th>Date</th>
                            <?php if(hasPermission($conn, $_SESSION['user_role'], 'purchases', 'can_delete')): ?>
                            <th>Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($purchases) > 0): ?>
                            <?php $i = 1; while($p = mysqli_fetch_assoc($purchases)): ?>
                            <tr>
                                <td><?php echo $i++; ?></td>
                                <td><?php echo $p['product_name']; ?></td>
                                <td><?php echo $p['supplier_name']; ?></td>
                                <td>
                                    <span class="badge green">
                                        +<?php echo $p['quantity']; ?>
                                    </span>
                                </td>
                                <td>Rs. <?php echo number_format($p['cost_price'], 2); ?></td>
                                <td><strong>Rs. <?php echo number_format($p['cost_price'] * $p['quantity'], 2); ?></strong></td>
                                <td><?php echo $p['purchase_date']; ?></td>
                                <?php if(hasPermission($conn, $_SESSION['user_role'], 'purchases', 'can_delete')): ?>
                                <td>
                                    <a href="purchases.php?delete=<?php echo $p['id']; ?>"
                                       class="btn-delete"
                                       onclick="return confirm('Delete this purchase?')">
                                       Delete
                                    </a>
                                </td>
                                <?php endif; ?>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align:center; 
                                    color:#888; padding:30px;">
                                    No purchases recorded yet!
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php if(hasPermission($conn, $_SESSION['user_role'], 'purchases', 'can_add')): ?>
<div class="modal-overlay" id="addModal">
    <div class="modal">
        <div class="modal-header">
            <h2>Record New Purchase</h2>
            <button onclick="toggleModal('addModal')" class="modal-close">✕</button>
        </div>
        <form method="POST" action="">
            <div class="modal-body">
                <div class="form-group">
                    <label>Product *</label>
                    <select name="product_id" required>
                        <option value="">-- Select Product --</option>
                        <?php while($p = mysqli_fetch_assoc($products_list)): ?>
                            <option value="<?php echo $p['id']; ?>">
                                <?php echo $p['name']; ?>
                                (Current Stock: <?php echo $p['quantity']; ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Supplier *</label>
                    <select name="supplier_id" required>
                        <option value="">-- Select Supplier --</option>
                        <?php while($s = mysqli_fetch_assoc($suppliers_list)): ?>
                            <option value="<?php echo $s['id']; ?>">
                                <?php echo $s['name']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Quantity Received *</label>
                        <input type="number" name="quantity" min="1" required placeholder="0">
                    </div>
                    <div class="form-group">
                        <label>Cost Price per Unit (Rs.) *</label>
                        <input type="number" name="cost_price" step="0.01" required placeholder="0.00">
                    </div>
                </div>
                <div class="form-group">
                    <label>Purchase Date *</label>
                    <input type="date" name="purchase_date"
                           value="<?php echo date('Y-m-d'); ?>" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="toggleModal('addModal')" class="btn-secondary">Cancel</button>
                <button type="submit" name="add_purchase" class="btn-primary">Record Purchase</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
function toggleModal(id) {
    const modal = document.getElementById(id);
    if(modal) modal.classList.toggle('active');
}
setTimeout(() => {
    const a = document.getElementById('autoAlert');
    if(a) a.style.display = 'none';
}, 3000);
</script>
</body>
</html>