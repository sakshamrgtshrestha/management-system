<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
require 'php/functions.php';

// ── DELETE SHIPMENT ──
if(isset($_GET['delete'])) {
    $id = intval($_GET['delete']);

    // Check current status FIRST - prevent deleting stored shipments
    $current = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT status FROM shipments WHERE id=$id"));
    if(!$current || $current['status'] === 'stored') {
        header("Location: shipments.php?msg=locked");
        exit();
    }

    mysqli_query($conn, "DELETE FROM shipment_items WHERE shipment_id=$id");
    mysqli_query($conn, "DELETE FROM shipments WHERE id=$id");
    header("Location: shipments.php?msg=deleted");
    exit();
}

// ── UPDATE STATUS ──
if(isset($_POST['update_status'])) {
    $id     = intval($_POST['id']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);

    // Check current status FIRST - prevent double stock if already stored
    $current = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT status FROM shipments WHERE id=$id"));
    if(!$current) {
        header("Location: shipments.php?msg=locked");
        exit();
    }
    if($current['status'] === 'stored') {
        header("Location: shipments.php?msg=locked");
        exit();
    }

    $arrived_date = '';
    if($status == 'arrived' || $status == 'stored') {
        $arrived_date = ", arrived_date='" . date('Y-m-d') . "'";
    }

    // IF STORED → ADD TO INVENTORY
    if($status == 'stored') {
        $items = mysqli_query($conn,
            "SELECT * FROM shipment_items WHERE shipment_id=$id");
        while($item = mysqli_fetch_assoc($items)) {
            mysqli_query($conn, "UPDATE products
                SET quantity = quantity + {$item['quantity']}
                WHERE id = {$item['product_id']}");
        }
    }

    mysqli_query($conn, "UPDATE shipments SET
        status='$status' $arrived_date WHERE id=$id");
    header("Location: shipments.php?msg=updated");
    exit();
}

// ── ADD SHIPMENT ──
if(isset($_POST['add_shipment'])) {
    $reference    = mysqli_real_escape_string($conn, $_POST['reference_no']);
    $supplier_id  = intval($_POST['supplier_id']);
    $expected     = $_POST['expected_date'];
    $notes        = mysqli_real_escape_string($conn, $_POST['notes']);
    $created_by   = $_SESSION['user_id'];

    // INSERT SHIPMENT
    mysqli_query($conn, "INSERT INTO shipments 
        (reference_no, supplier_id, expected_date, notes, created_by) 
        VALUES ('$reference', $supplier_id, '$expected', '$notes', $created_by)");
    
    $shipment_id = mysqli_insert_id($conn);

    // INSERT SHIPMENT ITEMS
    $products  = $_POST['product_id'];
    $quantities = $_POST['quantity'];

    foreach($products as $key => $product_id) {
        $product_id = intval($product_id);
        $quantity   = intval($quantities[$key]);
        if($product_id > 0 && $quantity > 0) {
            mysqli_query($conn, "INSERT INTO shipment_items 
                (shipment_id, product_id, quantity) 
                VALUES ($shipment_id, $product_id, $quantity)");
        }
    }

    header("Location: shipments.php?msg=added");
    exit();
}

// ── FETCH SHIPMENTS ──
$shipments = mysqli_query($conn, "
    SELECT sh.*, s.name as supplier_name, u.name as created_by_name
    FROM shipments sh
    LEFT JOIN suppliers s ON sh.supplier_id = s.id
    LEFT JOIN users u ON sh.created_by = u.id
    ORDER BY sh.created_at DESC
");

// ── FETCH PRODUCTS & SUPPLIERS ──
$products_list  = mysqli_query($conn, "SELECT * FROM products WHERE is_active=1 ORDER BY name");
$suppliers_list = mysqli_query($conn, "SELECT * FROM suppliers WHERE is_active=1 ORDER BY name");

// ── STATUS COLORS ──
$status_colors = [
    'ordered'    => 'blue',
    'in_transit' => 'orange',
    'arrived'    => 'green',
    'stored'     => 'purple',
];

$status_labels = [
    'ordered'    => '📋 Ordered',
    'in_transit' => '🚚 In Transit',
    'arrived'    => '📦 Arrived',
    'stored'     => '✅ Stored',
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BMS - Shipments</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="main-body">

<div class="wrapper">
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">

        <!-- TOPBAR -->
        <div class="topbar">
            <h1 class="page-title">Shipments</h1>
            <button class="btn-primary" onclick="toggleModal('addModal')">
                + New Shipment
            </button>
        </div>

        <!-- ALERTS -->
        <?php if(isset($_GET['msg'])): ?>
            <?php
                $msgs = [
                    'added'   => ['✅ Shipment created!', 'success'],
                    'updated' => ['✅ Shipment status updated!', 'success'],
                    'deleted' => ['🗑️ Shipment deleted!', 'error'],
                    'locked'  => ['Shipment is already Stored and cannot be changed.', 'error'],
                ];
                $m = $msgs[$_GET['msg']] ?? null;
            ?>
            <?php if($m): ?>
                <div class="alert alert-<?php echo $m[1]; ?>" id="autoAlert">
                    <?php echo $m[0]; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- STATUS SUMMARY -->
        <div class="stats-grid" style="margin-bottom:16px;">
            <?php
            $statuses = ['ordered','in_transit','arrived','stored'];
            $icons    = ['📋','🚚','📦','✅'];
            $labels   = ['Ordered','In Transit','Arrived','Stored'];
            $colors   = ['blue','orange','green','purple'];
            foreach($statuses as $k => $st):
                $count = mysqli_fetch_assoc(mysqli_query($conn,
                    "SELECT COUNT(*) as c FROM shipments WHERE status='$st'"));
            ?>
            <div class="stat-card <?php echo $colors[$k]; ?>">
                <div class="stat-icon"><?php echo $icons[$k]; ?></div>
                <div class="stat-info">
                    <h3><?php echo $count['c']; ?></h3>
                    <p><?php echo $labels[$k]; ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- SHIPMENTS TABLE -->
        <div class="card">
            <div class="card-header">
                <h2>All Shipments</h2>
            </div>
            <div class="card-body">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Reference</th>
                            <th>Supplier</th>
                            <th>Items</th>
                            <th>Expected Date</th>
                            <th>Arrived Date</th>
                            <th>Status</th>
                            <th>Created By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($shipments) > 0): ?>
                            <?php $i = 1; 
                            while($sh = mysqli_fetch_assoc($shipments)):
                                // GET ITEMS COUNT
                                $items_count = mysqli_fetch_assoc(mysqli_query($conn,
                                    "SELECT COUNT(*) as c FROM shipment_items 
                                     WHERE shipment_id={$sh['id']}"));
                            ?>
                            <tr>
                                <td><?php echo $i++; ?></td>
                                <td><strong><?php echo $sh['reference_no']; ?></strong></td>
                                <td><?php echo $sh['supplier_name']; ?></td>
                                <td>
                                    <span class="badge blue">
                                        <?php echo $items_count['c']; ?> items
                                    </span>
                                </td>
                                <td><?php echo $sh['expected_date']; ?></td>
                                <td><?php echo $sh['arrived_date'] ?: 'Pending'; ?></td>
                                <td>
                                    <span class="badge <?php echo $status_colors[$sh['status']]; ?>">
                                        <?php echo $status_labels[$sh['status']]; ?>
                                    </span>
                                </td>
                                <td><?php echo $sh['created_by_name']; ?></td>
                                <td>
                                    <?php if($sh['status'] !== 'stored'): ?>
                                    <button class="btn-edit"
                                        onclick="openStatus(
                                            <?php echo $sh['id']; ?>,
                                            '<?php echo $sh['status']; ?>',
                                            '<?php echo $sh['reference_no']; ?>'
                                        )">
                                        Update
                                    </button>
                                    <?php endif; ?>
                                    <button class="btn-edit" style="background:#e8f5e9; color:#2e7d32;"
                                        onclick="viewItems(<?php echo $sh['id']; ?>)">
                                        View
                                    </button>
                                    <?php if($sh['status'] !== 'stored'): ?>
                                    <a href="shipments.php?delete=<?php echo $sh['id']; ?>"
                                       class="btn-delete"
                                       onclick="return confirm('Delete this shipment?')">
                                       Delete
                                    </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" style="text-align:center; 
                                    color:#888; padding:30px;">
                                    No shipments yet. Create your first shipment!
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<!-- ── ADD SHIPMENT MODAL ── -->
<div class="modal-overlay" id="addModal">
    <div class="modal" style="width:600px;">
        <div class="modal-header">
            <h2>Create New Shipment</h2>
            <button onclick="toggleModal('addModal')" 
                    class="modal-close">✕</button>
        </div>
        <form method="POST" action="">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label>Reference No *</label>
                        <input type="text" name="reference_no" required
                               placeholder="e.g. SHP-2026-001">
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
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Expected Arrival Date *</label>
                        <input type="date" name="expected_date" required
                               value="<?php echo date('Y-m-d', strtotime('+7 days')); ?>">
                    </div>
                    <div class="form-group">
                        <label>Notes</label>
                        <input type="text" name="notes" 
                               placeholder="Optional notes">
                    </div>
                </div>

                <!-- PRODUCTS -->
                <div style="margin-top:12px;">
                    <label style="font-weight:600; color:#444; 
                                  font-size:13px;">Products in Shipment *</label>
                    <div id="product_rows">
                        <div class="form-row" style="margin-top:8px;">
                            <div class="form-group">
                                <select name="product_id[]" required>
                                    <option value="">-- Select Product --</option>
                                    <?php
                                    mysqli_data_seek($products_list, 0);
                                    while($p = mysqli_fetch_assoc($products_list)): ?>
                                        <option value="<?php echo $p['id']; ?>">
                                            <?php echo $p['name']; ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <input type="number" name="quantity[]" 
                                       placeholder="Quantity" min="1" required>
                            </div>
                        </div>
                    </div>
                    <button type="button" onclick="addProductRow()" 
                            class="btn-secondary" style="margin-top:8px; font-size:12px;">
                        + Add Another Product
                    </button>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="toggleModal('addModal')" 
                        class="btn-secondary">Cancel</button>
                <button type="submit" name="add_shipment" 
                        class="btn-primary">Create Shipment</button>
            </div>
        </form>
    </div>
</div>

<!-- ── UPDATE STATUS MODAL ── -->
<div class="modal-overlay" id="statusModal">
    <div class="modal">
        <div class="modal-header">
            <h2>Update Shipment Status</h2>
            <button onclick="toggleModal('statusModal')" 
                    class="modal-close">✕</button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="id" id="status_id">
            <div class="modal-body">
                <p style="color:#555; margin-bottom:16px;">
                    Shipment: <strong id="status_ref"></strong>
                </p>
                <div class="form-group">
                    <label>Update Status To:</label>
                    <select name="status" id="status_select">
                        <option value="ordered">📋 Ordered</option>
                        <option value="in_transit">🚚 In Transit</option>
                        <option value="arrived">📦 Arrived</option>
                        <option value="stored">✅ Stored (adds to inventory)</option>
                    </select>
                </div>
                <div class="alert alert-success" style="margin-top:8px;">
                    ⚠️ Setting to <strong>Stored</strong> will automatically 
                    add all items to your inventory!
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="toggleModal('statusModal')" 
                        class="btn-secondary">Cancel</button>
                <button type="submit" name="update_status" 
                        class="btn-primary">Update Status</button>
            </div>
        </form>
    </div>
</div>

<!-- ── VIEW ITEMS MODAL ── -->
<div class="modal-overlay" id="viewModal">
    <div class="modal">
        <div class="modal-header">
            <h2>Shipment Items</h2>
            <button onclick="toggleModal('viewModal')" 
                    class="modal-close">✕</button>
        </div>
        <div class="modal-body" id="items_content">
            Loading...
        </div>
        <div class="modal-footer">
            <button onclick="toggleModal('viewModal')" 
                    class="btn-secondary">Close</button>
        </div>
    </div>
</div>

<script>
function toggleModal(id) {
    document.getElementById(id).classList.toggle('active');
}

function openStatus(id, status, ref) {
    document.getElementById('status_id').value    = id;
    document.getElementById('status_ref').innerText = ref;
    document.getElementById('status_select').value = status;
    toggleModal('statusModal');
}

// ADD PRODUCT ROW DYNAMICALLY
function addProductRow() {
    const container = document.getElementById('product_rows');
    const firstRow  = container.querySelector('.form-row');
    const newRow    = firstRow.cloneNode(true);
    // Reset values
    newRow.querySelectorAll('select, input').forEach(el => el.value = '');
    container.appendChild(newRow);
}

// VIEW SHIPMENT ITEMS
function viewItems(shipmentId) {
    fetch('php/get_shipment_items.php?id=' + shipmentId)
        .then(r => r.text())
        .then(html => {
            document.getElementById('items_content').innerHTML = html;
            toggleModal('viewModal');
        });
}

setTimeout(() => {
    const a = document.getElementById('autoAlert');
    if(a) a.style.display = 'none';
}, 3000);
</script>

</body>
</html>