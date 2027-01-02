<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
require 'php/functions.php';
requirePermission($conn, $_SESSION['user_role'], 'suppliers', 'can_view');

// ── DELETE SUPPLIER ──
if(isset($_GET['delete'])) {
    requirePermission($conn, $_SESSION['user_role'], 'suppliers', 'can_delete');
    $id = intval($_GET['delete']);
    $ok = mysqli_query($conn, "UPDATE suppliers SET is_active=0 WHERE id=$id");
    header("Location: suppliers.php?msg=" . ($ok ? "deleted" : "blocked"));
    exit();
}

// ── ADD SUPPLIER ──
if(isset($_POST['add_supplier'])) {
    requirePermission($conn, $_SESSION['user_role'], 'suppliers', 'can_add');
    $name    = mysqli_real_escape_string($conn, $_POST['name']);
    $phone   = mysqli_real_escape_string($conn, $_POST['phone']);
    $email   = mysqli_real_escape_string($conn, $_POST['email']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);

    mysqli_query($conn, "INSERT INTO suppliers 
        (name, phone, email, address) 
        VALUES ('$name', '$phone', '$email', '$address')");
    header("Location: suppliers.php?msg=added");
    exit();
}

// ── EDIT SUPPLIER ──
if(isset($_POST['edit_supplier'])) {
    requirePermission($conn, $_SESSION['user_role'], 'suppliers', 'can_edit');
    $id      = intval($_POST['id']);
    $name    = mysqli_real_escape_string($conn, $_POST['name']);
    $phone   = mysqli_real_escape_string($conn, $_POST['phone']);
    $email   = mysqli_real_escape_string($conn, $_POST['email']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);

    mysqli_query($conn, "UPDATE suppliers SET 
        name='$name', phone='$phone', 
        email='$email', address='$address' 
        WHERE id=$id");
    header("Location: suppliers.php?msg=updated");
    exit();
}

// ── FETCH SUPPLIERS ──
$search = isset($_GET['search']) ? 
          mysqli_real_escape_string($conn, $_GET['search']) : '';

$query = "SELECT * FROM suppliers WHERE is_active=1";
if($search) $query .= " AND name LIKE '%$search%'";
$query .= " ORDER BY created_at DESC";
$suppliers = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BMS - Suppliers</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="main-body">

<div class="wrapper">
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">

        <div class="topbar">
            <h1 class="page-title">Suppliers</h1>
            <?php if(hasPermission($conn, $_SESSION['user_role'], 'suppliers', 'can_add')): ?>
            <button class="btn-primary" onclick="toggleModal('addModal')">
                + Add Supplier
            </button>
            <?php endif; ?>
        </div>

        <?php if(isset($_GET['msg'])): ?>
            <?php
                $msgs = [
                    'added'   => ['✅ Supplier added successfully!', 'success'],
                    'updated' => ['✅ Supplier updated successfully!', 'success'],
                    'deleted' => ['Supplier removed.', 'error'],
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
                    <input type="text" name="search"
                           placeholder="Search suppliers..."
                           value="<?php echo htmlspecialchars($search); ?>"
                           class="filter-input">
                    <button type="submit" class="btn-primary">Search</button>
                    <a href="suppliers.php" class="btn-secondary">Reset</a>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>All Suppliers</h2>
            </div>
            <div class="card-body">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Supplier Name</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Address</th>
                            <?php if(hasPermission($conn, $_SESSION['user_role'], 'suppliers', 'can_edit') ||
                                     hasPermission($conn, $_SESSION['user_role'], 'suppliers', 'can_delete')): ?>
                            <th>Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($suppliers) > 0): ?>
                            <?php $i = 1; while($s = mysqli_fetch_assoc($suppliers)): ?>
                            <tr>
                                <td><?php echo $i++; ?></td>
                                <td><strong><?php echo $s['name']; ?></strong></td>
                                <td><?php echo $s['phone'] ?: 'N/A'; ?></td>
                                <td><?php echo $s['email'] ?: 'N/A'; ?></td>
                                <td><?php echo $s['address'] ?: 'N/A'; ?></td>
                                <?php if(hasPermission($conn, $_SESSION['user_role'], 'suppliers', 'can_edit') ||
                                         hasPermission($conn, $_SESSION['user_role'], 'suppliers', 'can_delete')): ?>
                                <td>
                                    <?php if(hasPermission($conn, $_SESSION['user_role'], 'suppliers', 'can_edit')): ?>
                                    <button class="btn-edit" onclick="openEdit(
                                        <?php echo $s['id']; ?>,
                                        '<?php echo addslashes($s['name']); ?>',
                                        '<?php echo addslashes($s['phone']); ?>',
                                        '<?php echo addslashes($s['email']); ?>',
                                        '<?php echo addslashes($s['address']); ?>'
                                    )">Edit</button>
                                    <?php endif; ?>
                                    <?php if(hasPermission($conn, $_SESSION['user_role'], 'suppliers', 'can_delete')): ?>
                                    <a href="suppliers.php?delete=<?php echo $s['id']; ?>"
                                       class="btn-delete"
                                       onclick="return confirm('Delete this supplier?')">
                                       Delete
                                    </a>
                                    <?php endif; ?>
                                </td>
                                <?php endif; ?>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align:center; color:#888; padding:30px;">
                                    No suppliers found!
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php if(hasPermission($conn, $_SESSION['user_role'], 'suppliers', 'can_add')): ?>
<div class="modal-overlay" id="addModal">
    <div class="modal">
        <div class="modal-header">
            <h2>Add New Supplier</h2>
            <button onclick="toggleModal('addModal')" class="modal-close">✕</button>
        </div>
        <form method="POST" action="">
            <div class="modal-body">
                <div class="form-group">
                    <label>Supplier Name *</label>
                    <input type="text" name="name" required placeholder="Enter supplier name">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="phone" placeholder="98XXXXXXXX">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" placeholder="supplier@email.com">
                    </div>
                </div>
                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address" rows="3" placeholder="Enter full address"
                              style="width:100%; padding:10px; border:1px solid #ddd; 
                              border-radius:8px; font-size:14px; resize:vertical; outline:none;">
                    </textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="toggleModal('addModal')" class="btn-secondary">Cancel</button>
                <button type="submit" name="add_supplier" class="btn-primary">Add Supplier</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if(hasPermission($conn, $_SESSION['user_role'], 'suppliers', 'can_edit')): ?>
<div class="modal-overlay" id="editModal">
    <div class="modal">
        <div class="modal-header">
            <h2>Edit Supplier</h2>
            <button onclick="toggleModal('editModal')" class="modal-close">✕</button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="id" id="edit_id">
            <div class="modal-body">
                <div class="form-group">
                    <label>Supplier Name *</label>
                    <input type="text" name="name" id="edit_name" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="phone" id="edit_phone">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" id="edit_email">
                    </div>
                </div>
                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address" id="edit_address" rows="3"
                              style="width:100%; padding:10px; border:1px solid #ddd;
                              border-radius:8px; font-size:14px; resize:vertical; outline:none;">
                    </textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="toggleModal('editModal')" class="btn-secondary">Cancel</button>
                <button type="submit" name="edit_supplier" class="btn-primary">Save Changes</button>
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
function openEdit(id, name, phone, email, address) {
    document.getElementById('edit_id').value      = id;
    document.getElementById('edit_name').value    = name;
    document.getElementById('edit_phone').value   = phone;
    document.getElementById('edit_email').value   = email;
    document.getElementById('edit_address').value = address;
    toggleModal('editModal');
}
setTimeout(() => {
    const a = document.getElementById('autoAlert');
    if(a) a.style.display = 'none';
}, 3000);
</script>
</body>
</html>