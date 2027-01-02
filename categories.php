<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
require 'php/functions.php';
requirePermission($conn, $_SESSION['user_role'], 'categories', 'can_view');

// ── DELETE CATEGORY ──
if(isset($_GET['delete'])) {
    requirePermission($conn, $_SESSION['user_role'], 'categories', 'can_delete');
    $id = intval($_GET['delete']);
    $check = mysqli_query($conn, 
        "SELECT COUNT(*) as total FROM products WHERE category_id=$id AND is_active=1");
    $row = mysqli_fetch_assoc($check);
    if($row['total'] > 0) {
        header("Location: categories.php?msg=hasproducts");
        exit();
    }
    mysqli_query($conn, "UPDATE categories SET is_active=0 WHERE id=$id");
    header("Location: categories.php?msg=deleted");
    exit();
}

// ── ADD CATEGORY ──
if(isset($_POST['add_category'])) {
    requirePermission($conn, $_SESSION['user_role'], 'categories', 'can_add');
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $desc = mysqli_real_escape_string($conn, $_POST['description']);

    $check = mysqli_query($conn, "SELECT id FROM categories WHERE name='$name'");
    if(mysqli_num_rows($check) > 0) {
        $error = "Category already exists!";
    } else {
        mysqli_query($conn, "INSERT INTO categories (name, description) 
            VALUES ('$name', '$desc')");
        header("Location: categories.php?msg=added");
        exit();
    }
}

// ── EDIT CATEGORY ──
if(isset($_POST['edit_category'])) {
    requirePermission($conn, $_SESSION['user_role'], 'categories', 'can_edit');
    $id   = intval($_POST['id']);
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $desc = mysqli_real_escape_string($conn, $_POST['description']);

    mysqli_query($conn, "UPDATE categories SET 
        name='$name', description='$desc' WHERE id=$id");
    header("Location: categories.php?msg=updated");
    exit();
}

// ── FETCH CATEGORIES ──
$categories = mysqli_query($conn, "
    SELECT c.*, COUNT(p.id) as product_count 
    FROM categories c
    LEFT JOIN products p ON c.id = p.category_id AND p.is_active=1
    WHERE c.is_active=1
    GROUP BY c.id
    ORDER BY c.created_at DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BMS - Categories</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="main-body">

<div class="wrapper">
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">

        <div class="topbar">
            <h1 class="page-title">Categories</h1>
            <?php if(hasPermission($conn, $_SESSION['user_role'], 'categories', 'can_add')): ?>
            <button class="btn-primary" onclick="toggleModal('addModal')">
                + Add Category
            </button>
            <?php endif; ?>
        </div>

        <?php if(isset($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if(isset($_GET['msg'])): ?>
            <?php
                $msgs = [
                    'added'       => ['✅ Category added!', 'success'],
                    'updated'     => ['✅ Category updated!', 'success'],
                    'deleted'     => ['🗑️ Category deleted!', 'error'],
                    'hasproducts' => ['⚠️ Cannot delete! Category has products.', 'error'],
                ];
                $m = $msgs[$_GET['msg']] ?? null;
            ?>
            <?php if($m): ?>
                <div class="alert alert-<?php echo $m[1]; ?>" id="autoAlert">
                    <?php echo $m[0]; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h2>All Categories</h2>
            </div>
            <div class="card-body">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Category Name</th>
                            <th>Description</th>
                            <th>Products</th>
                            <?php if(hasPermission($conn, $_SESSION['user_role'], 'categories', 'can_edit') ||
                                     hasPermission($conn, $_SESSION['user_role'], 'categories', 'can_delete')): ?>
                            <th>Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($categories) > 0): ?>
                            <?php $i = 1; while($c = mysqli_fetch_assoc($categories)): ?>
                            <tr>
                                <td><?php echo $i++; ?></td>
                                <td><strong><?php echo $c['name']; ?></strong></td>
                                <td><?php echo $c['description'] ?: 'N/A'; ?></td>
                                <td>
                                    <span class="badge blue">
                                        <?php echo $c['product_count']; ?> products
                                    </span>
                                </td>
                                <?php if(hasPermission($conn, $_SESSION['user_role'], 'categories', 'can_edit') ||
                                         hasPermission($conn, $_SESSION['user_role'], 'categories', 'can_delete')): ?>
                                <td>
                                    <?php if(hasPermission($conn, $_SESSION['user_role'], 'categories', 'can_edit')): ?>
                                    <button class="btn-edit" onclick="openEdit(
                                        <?php echo $c['id']; ?>,
                                        '<?php echo addslashes($c['name']); ?>',
                                        '<?php echo addslashes($c['description']); ?>'
                                    )">Edit</button>
                                    <?php endif; ?>
                                    <?php if(hasPermission($conn, $_SESSION['user_role'], 'categories', 'can_delete')): ?>
                                    <a href="categories.php?delete=<?php echo $c['id']; ?>"
                                       class="btn-delete"
                                       onclick="return confirm('Delete this category?')">
                                       Delete
                                    </a>
                                    <?php endif; ?>
                                </td>
                                <?php endif; ?>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align:center; color:#888; padding:30px;">
                                    No categories found!
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php if(hasPermission($conn, $_SESSION['user_role'], 'categories', 'can_add')): ?>
<div class="modal-overlay" id="addModal">
    <div class="modal">
        <div class="modal-header">
            <h2>Add New Category</h2>
            <button onclick="toggleModal('addModal')" class="modal-close">✕</button>
        </div>
        <form method="POST" action="">
            <div class="modal-body">
                <div class="form-group">
                    <label>Category Name *</label>
                    <input type="text" name="name" required placeholder="e.g. Electronics">
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="3"
                              placeholder="Enter description (optional)"
                              style="width:100%; padding:10px; border:1px solid #ddd;
                              border-radius:8px; font-size:14px; resize:vertical; outline:none;">
                    </textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="toggleModal('addModal')" class="btn-secondary">Cancel</button>
                <button type="submit" name="add_category" class="btn-primary">Add Category</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if(hasPermission($conn, $_SESSION['user_role'], 'categories', 'can_edit')): ?>
<div class="modal-overlay" id="editModal">
    <div class="modal">
        <div class="modal-header">
            <h2>Edit Category</h2>
            <button onclick="toggleModal('editModal')" class="modal-close">✕</button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="id" id="edit_id">
            <div class="modal-body">
                <div class="form-group">
                    <label>Category Name *</label>
                    <input type="text" name="name" id="edit_name" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="edit_desc" rows="3"
                              style="width:100%; padding:10px; border:1px solid #ddd;
                              border-radius:8px; font-size:14px; resize:vertical; outline:none;">
                    </textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="toggleModal('editModal')" class="btn-secondary">Cancel</button>
                <button type="submit" name="edit_category" class="btn-primary">Save Changes</button>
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
function openEdit(id, name, desc) {
    document.getElementById('edit_id').value   = id;
    document.getElementById('edit_name').value = name;
    document.getElementById('edit_desc').value = desc;
    toggleModal('editModal');
}
setTimeout(() => {
    const a = document.getElementById('autoAlert');
    if(a) a.style.display = 'none';
}, 3000);
</script>
</body>
</html>