<?php
function hasPermission($conn, $role, $module, $action = 'can_view') {
    $role   = mysqli_real_escape_string($conn, $role);
    $module = mysqli_real_escape_string($conn, $module);
    $action = mysqli_real_escape_string($conn, $action);

    $result = mysqli_query($conn, "SELECT $action FROM permissions 
        WHERE role='$role' AND module='$module'");
    
    if($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return $row[$action] == 1;
    }
    return false;
}

function requirePermission($conn, $role, $module, $action = 'can_view') {
    if(!hasPermission($conn, $role, $module, $action)) {
        $_SESSION['error'] = "You don't have permission to access this.";
        header("Location: dashboard.php");
        exit();
    }
}
?>