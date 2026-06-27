<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
// ONLY ADMIN CAN ACCESS
if($_SESSION['user_role'] != 'admin') {
    header("Location: dashboard.php");
    exit();
}
require 'php/functions.php';

// ── DELETE USER ──
if(isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    if($id == $_SESSION['user_id']) {
        header("Location: users.php?msg=self");
        exit();
    }
    mysqli_query($conn, "DELETE FROM users WHERE id=$id");
    header("Location: users.php?msg=deleted");
    exit();
}

// ── ADD USER ──
if(isset($_POST['add_user'])) {
    $name     = mysqli_real_escape_string($conn, $_POST['name']);
    $email    = mysqli_real_escape_string($conn, $_POST['email']);
    $password = MD5($_POST['password']);
    $role     = in_array($_POST['role'], ['admin','manager','employee']) 
                ? $_POST['role'] : 'employee';

    $check = mysqli_query($conn, "SELECT id FROM users WHERE email='$email'");
    if(mysqli_num_rows($check) > 0) {
        $error = "Email already exists!";
    } else {
        mysqli_query($conn, "INSERT INTO users (name, email, password, role) 
            VALUES ('$name', '$email', '$password', '$role')");
        header("Location: users.php?msg=added");
        exit();
    }
}

// ── FETCH USERS ──
$users = mysqli_query($conn, "SELECT * FROM users ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BMS - Users</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="main-body">

<div class="wrapper">
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">

        <!-- TOPBAR -->
        <div class="topbar">
            <h1 class="page-title">Users</h1>
            <button class="btn-primary" onclick="toggleModal('addModal')">
                + Add User
            </button>
        </div>

        <!-- ALERTS -->
        <?php if(isset($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if(isset($_GET['msg'])): ?>
            <?php
                $msgs = [
                    'added'   => ['✅ User added successfully!', 'success'],
                    'deleted' => ['🗑️ User deleted!', 'error'],
                    'self'    => ['⚠️ You cannot delete yourself!', 'error'],
                ];
                $m = $msgs[$_GET['msg']] ?? null;
            ?>
            <?php if($m): ?>
                <div class="alert alert-<?php echo $m[1]; ?>" id="autoAlert">
                    <?php echo $m[0]; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- USERS TABLE -->
        <div class="card">
            <div class="card-header">
                <h2>All Users</h2>
            </div>
            <div class="card-body">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $i = 1; 
                        while($u = mysqli_fetch_assoc($users)): ?>
                        <tr>
                            <td><?php echo $i++; ?></td>
                            <td><strong><?php echo $u['name']; ?></strong></td>
                            <td><?php echo $u['email']; ?></td>
                            <td>
                                <span class="badge 
                                    <?php echo $u['role'] == 'admin' ? 'blue' : 
                                         ($u['role'] == 'manager' ? 'orange' : 'green'); ?>">
                                    <?php echo strtoupper($u['role']); ?>
                                </span>
                            </td>
                            <td><?php echo date('d M Y', strtotime($u['created_at'])); ?></td>
                            <td>
                                <?php if($u['id'] != $_SESSION['user_id']): ?>
                                <a href="users.php?delete=<?php echo $u['id']; ?>"
                                   class="btn-delete"
                                   onclick="return confirm('Delete this user?')">
                                   Delete
                                </a>
                                <?php else: ?>
                                <span style="color:#888; font-size:12px;">You</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<!-- ── ADD USER MODAL ── -->
<div class="modal-overlay" id="addModal">
    <div class="modal">
        <div class="modal-header">
            <h2>Add New User</h2>
            <button onclick="toggleModal('addModal')" 
                    class="modal-close">✕</button>
        </div>
        <form method="POST" action="">
            <div class="modal-body">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="name" required 
                           placeholder="Enter full name">
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" required 
                           placeholder="Enter email">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" required 
                               placeholder="Enter password">
                    </div>
                    <div class="form-group">
                        <label>Role</label>
                        <select name="role" required>
                            <option value="employee">Employee</option>
                            <option value="manager">Manager</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="toggleModal('addModal')" 
                        class="btn-secondary">Cancel</button>
                <button type="submit" name="add_user" 
                        class="btn-primary">Add User</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleModal(id) {
    document.getElementById(id).classList.toggle('active');
}

setTimeout(() => {
    const a = document.getElementById('autoAlert');
    if(a) a.style.display = 'none';
}, 3000);
</script>

</body>
</html>