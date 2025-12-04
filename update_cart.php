<?php
session_start();
include_once "connect.php";

if (!isset($_SESSION['customer_id'])) {
    echo json_encode(['error' => 'Not logged in']);
    exit();
}

$cart_id = intval($_POST['cart_id']);
$action = $_POST['action']; // 'increase' or 'decrease'

// Get current quantity
$stmt = $conn->prepare("SELECT quantity FROM cart WHERE cart_id = ? AND customer_id = ?");
$stmt->bind_param("ii", $cart_id, $_SESSION['customer_id']);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if ($row) {
    $quantity = $row['quantity'];
    if ($action === 'increase') {
        $quantity++;
    } elseif ($action === 'decrease' && $quantity > 1) {
        $quantity--;
    }

    // Update quantity
    $update = $conn->prepare("UPDATE cart SET quantity = ? WHERE cart_id = ? AND customer_id = ?");
    $update->bind_param("iii", $quantity, $cart_id, $_SESSION['customer_id']);
    $update->execute();

    // Get new total
    $totalQuery = $conn->prepare("
        SELECT SUM(c.quantity * p.price) as total
        FROM cart c
        INNER JOIN products p ON c.product_id = p.product_id
        WHERE c.customer_id = ?
    ");
    $totalQuery->bind_param("i", $_SESSION['customer_id']);
    $totalQuery->execute();
    $totalResult = $totalQuery->get_result()->fetch_assoc();

    echo json_encode([
        'quantity' => $quantity,
        'total' => number_format($totalResult['total'], 2)
    ]);
} else {
    echo json_encode(['error' => 'Item not found']);
}
?>
