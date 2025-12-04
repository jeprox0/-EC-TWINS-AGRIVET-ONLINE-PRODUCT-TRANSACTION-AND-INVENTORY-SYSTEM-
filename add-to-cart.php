<?php
session_start();
include 'connect.php'; // DB connection

if (!isset($_SESSION['customer_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$customer_id = $_SESSION['customer_id'];
$product_id = intval($_POST['product_id']);
$branch_id = intval($_POST['branch_id']); // 👈 Make sure branch_id is sent via POST
$quantity = intval($_POST['quantity'] ?? 1);

// Insert the product with branch info into the cart
$insert_sql = "INSERT INTO cart (customer_id, branch_id, product_id, quantity) VALUES (?, ?, ?, ?)";
$insert_stmt = $conn->prepare($insert_sql);
$insert_stmt->bind_param("iiii", $customer_id, $branch_id, $product_id, $quantity);

if ($insert_stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Product added to cart']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to add product to cart']);
}
?>
