<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit('Unauthorized');
}

require 'db.php';

$input = json_decode(file_get_contents('php://input'), true);
if(!$input || !isset($input['type']) || !isset($input['data'])) {
    http_response_code(400);
    exit('Invalid data');
}

$type    = $input['type'];
$data    = $input['data'];
$user_id = $_SESSION['user_id'];

// ── SYNC SALE ──
if($type === 'sale') {
    $product_id = intval($data['product_id']);
    $quantity   = intval($data['quantity']);
    $sale_date  = mysqli_real_escape_string($conn, $data['sale_date']);

    $product = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT * FROM products WHERE id=$product_id"));

    if(!$product) { http_response_code(404); exit('Product not found'); }

    $sale_price = $product['price'];
    $total      = $sale_price * $quantity;

    mysqli_query($conn, "INSERT INTO sales 
        (product_id, user_id, quantity, sale_price, total, sale_date) 
        VALUES ($product_id, $user_id, $quantity, $sale_price, $total, '$sale_date')");

    mysqli_query($conn, "UPDATE products 
        SET quantity = quantity - $quantity WHERE id = $product_id");

    echo json_encode(['success' => true]);

// ── SYNC PURCHASE ──
} elseif($type === 'purchase') {
    $product_id    = intval($data['product_id']);
    $supplier_id   = intval($data['supplier_id']);
    $quantity      = intval($data['quantity']);
    $cost_price    = floatval($data['cost_price']);
    $purchase_date = mysqli_real_escape_string($conn, $data['purchase_date']);

    mysqli_query($conn, "INSERT INTO purchases 
        (product_id, supplier_id, quantity, cost_price, purchase_date) 
        VALUES ($product_id, $supplier_id, $quantity, $cost_price, '$purchase_date')");

    mysqli_query($conn, "UPDATE products 
        SET quantity = quantity + $quantity WHERE id = $product_id");

    echo json_encode(['success' => true]);

// ── SYNC PRODUCT ──
} elseif($type === 'product') {
    $name     = mysqli_real_escape_string($conn, $data['name']);
    $category = intval($data['category_id']);
    $quantity = intval($data['quantity']);
    $price    = floatval($data['price']);
    $alert    = intval($data['low_stock_alert']);

    mysqli_query($conn, "INSERT INTO products 
        (name, category_id, quantity, price, low_stock_alert) 
        VALUES ('$name', $category, $quantity, $price, $alert)");

    echo json_encode(['success' => true]);

// ── SYNC SUPPLIER ──
} elseif($type === 'supplier') {
    $name    = mysqli_real_escape_string($conn, $data['name']);
    $phone   = mysqli_real_escape_string($conn, $data['phone'] ?? '');
    $email   = mysqli_real_escape_string($conn, $data['email'] ?? '');
    $address = mysqli_real_escape_string($conn, $data['address'] ?? '');

    mysqli_query($conn, "INSERT INTO suppliers 
        (name, phone, email, address) 
        VALUES ('$name', '$phone', '$email', '$address')");

    echo json_encode(['success' => true]);

// ── SYNC CATEGORY ──
} elseif($type === 'category') {
    $name = mysqli_real_escape_string($conn, $data['name']);
    $desc = mysqli_real_escape_string($conn, $data['description'] ?? '');

    mysqli_query($conn, "INSERT INTO categories (name, description) 
        VALUES ('$name', '$desc')");

    echo json_encode(['success' => true]);

// ── SYNC SHIPMENT ──
} elseif($type === 'shipment') {
    $reference   = mysqli_real_escape_string($conn, $data['reference_no']);
    $supplier_id = intval($data['supplier_id']);
    $expected    = mysqli_real_escape_string($conn, $data['expected_date']);
    $notes       = mysqli_real_escape_string($conn, $data['notes'] ?? '');

    mysqli_query($conn, "INSERT INTO shipments 
        (reference_no, supplier_id, expected_date, notes, created_by) 
        VALUES ('$reference', $supplier_id, '$expected', '$notes', $user_id)");

    $shipment_id = mysqli_insert_id($conn);

    // Insert shipment items if any
    if(isset($data['items']) && is_array($data['items'])) {
        foreach($data['items'] as $item) {
            $product_id = intval($item['product_id']);
            $qty        = intval($item['quantity']);
            mysqli_query($conn, "INSERT INTO shipment_items 
                (shipment_id, product_id, quantity) 
                VALUES ($shipment_id, $product_id, $qty)");
        }
    }

    echo json_encode(['success' => true]);

} else {
    http_response_code(400);
    exit('Unknown type');
}
?>