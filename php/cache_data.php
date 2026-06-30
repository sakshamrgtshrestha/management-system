<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit();
}
require 'db.php';

$data = [];

// Products
$result = mysqli_query($conn, "SELECT p.*, c.name as category_name 
    FROM products p LEFT JOIN categories c ON p.category_id = c.id");
while($row = mysqli_fetch_assoc($result)) $data['products'][] = $row;

// Suppliers
$result = mysqli_query($conn, "SELECT * FROM suppliers");
while($row = mysqli_fetch_assoc($result)) $data['suppliers'][] = $row;

// Categories
$result = mysqli_query($conn, "SELECT * FROM categories");
while($row = mysqli_fetch_assoc($result)) $data['categories'][] = $row;

// Shipments
$result = mysqli_query($conn, "
    SELECT sh.*, s.name as supplier_name 
    FROM shipments sh 
    LEFT JOIN suppliers s ON sh.supplier_id = s.id
    ORDER BY sh.created_at DESC LIMIT 50");
while($row = mysqli_fetch_assoc($result)) $data['shipments'][] = $row;

header('Content-Type: application/json');
echo json_encode($data);
?>