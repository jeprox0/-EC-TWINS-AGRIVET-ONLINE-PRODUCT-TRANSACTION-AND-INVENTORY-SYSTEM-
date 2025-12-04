<?php
session_start();
include 'connect.php';

if (!isset($_SESSION['customer_id'])) {
    echo json_encode([]);
    exit;
}

$customer_id = $_SESSION['customer_id'];

$sql = "SELECT c.product_id, c.quantity, p.name, p.price, p.image 
        FROM cart c
        JOIN products p ON c.product_id = p.product_id
        WHERE c.customer_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$result = $stmt->get_result();

$cart_items = [];
while ($row = $result->fetch_assoc()) {
    $cart_items[] = $row;
}

echo json_encode($cart_items);
?>
