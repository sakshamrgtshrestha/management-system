<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
require 'php/functions.php';
requirePermission($conn, $_SESSION['user_role'], 'inventory', 'can_view');

// ── DELETE PRODUCT ──
if(isset($_GET['delete'])) {
    requirePermission($conn, $_SESSION['user_role'], 'inventory', 'can_delete');
    $id = intval($_GET['delete']);
    $ok = mysqli_query($conn, "UPDATE products SET is_active=0 WHERE id=$id");
    header("Location: inventory.php?msg=" . ($ok ? "deleted" : "blocked"));
    exit();
}

// ── ADD PRODUCT ──
if(isset($_POST['add_product'])) {
    requirePermission($conn, $_SESSION['user_role'], 'inventory', 'can_add');
    $name     = mysqli_real_escape_string($conn, $_POST['name']);
    $category = intval($_POST['category_id']);
    $quantity = intval($_POST['quantity']);
    $price    = floatval($_POST['price']);
    $alert    = intval($_POST['low_stock_alert']);

    mysqli_query($conn, "INSERT INTO products 
        (name, category_id, quantity, price, low_stock_alert) 
        VALUES ('$name', $category, $quantity, $price, $alert)");
    header("Location: inventory.php?msg=added");
    exit();
}

// ── EDIT PRODUCT ──
if(isset($_POST['edit_product'])) {
    requirePermission($conn, $_SESSION['user_role'], 'inventory', 'can_edit');
    $id       = intval($_POST['id']);
    $name     = mysqli_real_escape_string($conn, $_POST['name']);
    $category = intval($_POST['category_id']);
    $quantity = intval($_POST['quantity']);
    $price    = floatval($_POST['price']);
    $alert    = intval($_POST['low_stock_alert']);

    mysqli_query($conn, "UPDATE products SET 
        name='$name', category_id=$category, 
        quantity=$quantity, price=$price, 
        low_stock_alert=$alert WHERE id=$id");
    header("Location: inventory.php?msg=updated");
    exit();
}

// ── FETCH PRODUCTS ──
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$filter = isset($_GET['category']) ? intval($_GET['category']) : 0;

$query = "SELECT p.*, c.name as category_name 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          WHERE p.is_active=1";
if($search) $query .= " AND p.name LIKE '%$search%'";
if($filter) $query .= " AND p.category_id = $filter";
$query .= " ORDER BY p.created_at DESC";
$products = mysqli_query($conn, $query);

// ── FETCH CATEGORIES FOR DROPDOWN ──
$categories = mysqli_query($conn, "SELECT * FROM categories WHERE is_active=1");
$cat_array = [];
while($cat = mysqli_fetch_assoc($categories)) {
    $cat_array[] = $cat;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BMS - Inventory</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="main-body">

<div class="wrapper">
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">

        <!-- TOPBAR -->
        <div class="topbar">
            <h1 class="page-title">Inventory</h1>
            <?php if(hasPermission($conn, $_SESSION['user_role'], 'inventory', 'can_add')): ?>
            <button class="btn-primary" onclick="toggleModal('addModal')">
                + Add Product
            </button>
            <?php endif; ?>
        </div>

        <!-- ALERTS -->
        <?php if(isset($_GET['msg'])): ?>
            <?php
                $msgs = [
                    'added'   => ['✅ Product added successfully!', 'success'],
                    'updated' => ['✅ Product updated successfully!', 'success'],
                    'blocked' => ['Cannot delete: this product is used in other records.', 'error'],
                ];
                $m = $msgs[$_GET['msg']] ?? null;
            ?>
            <?php if($m): ?>
                <div class="alert alert-<?php echo $m[1]; ?>" id="autoAlert">
                    <?php echo $m[0]; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- SEARCH & FILTER -->
        <div class="card" style="margin-bottom:16px;">
            <div class="card-body">
                <form method="GET" action="" class="filter-form">
                    <input type="text" name="search" 
                           placeholder="Search products..." 
                           value="<?php echo htmlspecialchars($search); ?>"
                           class="filter-input">
                    <select name="category" class="filter-select">
                        <option value="0">All Categories</option>
                        <?php foreach($cat_array as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"
                                <?php echo $filter == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn-primary">Search</button>
                    <a href="inventory.php" class="btn-secondary">Reset</a>
                </form>
            </div>
        </div>

        <!-- PRODUCTS TABLE -->
        <div class="card">
            <div class="card-header">
                <h2>All Products</h2>
            </div>
            <div class="card-body">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th>Quantity</th>
                            <th>Price (Rs.)</th>
                            <th>Status</th>
                            <?php if(hasPermission($conn, $_SESSION['user_role'], 'inventory', 'can_edit') || 
                                     hasPermission($conn, $_SESSION['user_role'], 'inventory', 'can_delete')): ?>
                            <th>Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($products) > 0): ?>
                            <?php $i = 1; while($p = mysqli_fetch_assoc($products)): ?>
                            <tr>
                                <td><?php echo $i++; ?></td>
                                <td><?php echo htmlspecialchars($p['name']); ?></td>
                                <td><?php echo htmlspecialchars($p['category_name'] ?? 'N/A'); ?></td>
                                <td><?php echo $p['quantity']; ?></td>
                                <td>Rs. <?php echo number_format($p['price'], 2); ?></td>
                                <td>
                                    <?php if($p['quantity'] <= $p['low_stock_alert']): ?>
                                        <span class="badge red">Low Stock</span>
                                    <?php else: ?>
                                        <span class="badge green">In Stock</span>
                                    <?php endif; ?>
                                </td>
                                <?php if(hasPermission($conn, $_SESSION['user_role'], 'inventory', 'can_edit') || 
                                         hasPermission($conn, $_SESSION['user_role'], 'inventory', 'can_delete')): ?>
                                <td>
                                    <?php if(hasPermission($conn, $_SESSION['user_role'], 'inventory', 'can_edit')): ?>
                                    <button class="btn-edit" onclick="openEdit(
                                        <?php echo $p['id']; ?>,
                                        <?php echo htmlspecialchars(json_encode($p['name']), ENT_QUOTES); ?>,
                                        <?php echo $p['category_id']; ?>,
                                        <?php echo $p['quantity']; ?>,
                                        <?php echo $p['price']; ?>,
                                        <?php echo $p['low_stock_alert']; ?>
                                    )">Edit</button>
                                    <?php endif; ?>
                                    <?php if(hasPermission($conn, $_SESSION['user_role'], 'inventory', 'can_delete')): ?>
                                    <a href="inventory.php?delete=<?php echo $p['id']; ?>"
                                       class="btn-delete"
                                       onclick="return confirm('Delete this product?')">
                                       Delete
                                    </a>
                                    <?php endif; ?>
                                </td>
                                <?php endif; ?>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align:center; color:#888; padding:30px;">
                                    No products found. Add your first product!
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<?php if(hasPermission($conn, $_SESSION['user_role'], 'inventory', 'can_add')): ?>
<!-- ── ADD PRODUCT MODAL ── -->
<div class="modal-overlay" id="addModal">
    <div class="modal">
        <div class="modal-header">
            <h2>Add New Product</h2>
            <button onclick="toggleModal('addModal')" class="modal-close">✕</button>
        </div>
        <form method="POST" action="">
            <div class="modal-body">
                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text" name="name" required placeholder="Enter product name">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category_id" required>
                            <option value="">Select category</option>
                            <?php foreach($cat_array as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>">
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Price (Rs.)</label>
                        <input type="number" name="price" step="0.01" required placeholder="0.00">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Quantity</label>
                        <input type="number" name="quantity" required placeholder="0">
                    </div>
                    <div class="form-group">
                        <label>Low Stock Alert At</label>
                        <input type="number" name="low_stock_alert" value="5" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="toggleModal('addModal')" 
                        class="btn-secondary">Cancel</button>
                <button type="submit" name="add_product" 
                        class="btn-primary">Add Product</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if(hasPermission($conn, $_SESSION['user_role'], 'inventory', 'can_edit')): ?>
<!-- ── EDIT PRODUCT MODAL ── -->
<div class="modal-overlay" id="editModal">
    <div class="modal">
        <div class="modal-header">
            <h2>Edit Product</h2>
            <button onclick="toggleModal('editModal')" class="modal-close">✕</button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="id" id="edit_id">
            <div class="modal-body">
                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text" name="name" id="edit_name" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category_id" id="edit_category" required>
                            <?php foreach($cat_array as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>">
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Price (Rs.)</label>
                        <input type="number" name="price" id="edit_price" step="0.01" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Quantity</label>
                        <input type="number" name="quantity" id="edit_quantity" required>
                    </div>
                    <div class="form-group">
                        <label>Low Stock Alert At</label>
                        <input type="number" name="low_stock_alert" id="edit_alert" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="toggleModal('editModal')" 
                        class="btn-secondary">Cancel</button>
                <button type="submit" name="edit_product" 
                        class="btn-primary">Save Changes</button>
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
function openEdit(id, name, category, quantity, price, alert) {
    document.getElementById('edit_id').value       = id;
    document.getElementById('edit_name').value     = name;
    document.getElementById('edit_category').value = category;
    document.getElementById('edit_quantity').value = quantity;
    document.getElementById('edit_price').value    = price;
    document.getElementById('edit_alert').value    = alert;
    toggleModal('editModal');
}
setTimeout(() => {
    const a = document.getElementById('autoAlert');
    if(a) a.style.display = 'none';
}, 3000);
</script>

</body>
</html>