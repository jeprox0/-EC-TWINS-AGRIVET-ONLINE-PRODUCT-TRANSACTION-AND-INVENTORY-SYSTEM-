<?php
session_start();
include_once "connect.php";

if (!isset($_SESSION['customer_id'])) {
    echo json_encode(['error' => 'Not logged in']);
    exit();
}

$cart_id = intval($_POST['cart_id']);
$action = $_POST['action']; // 'increase' or 'decrease'

// 1. Get cart row including product_id, branch_id, quantity
$stmt = $conn->prepare("
    SELECT product_id, branch_id, quantity 
    FROM cart 
    WHERE cart_id = ? AND customer_id = ?
");
$stmt->bind_param("ii", $cart_id, $_SESSION['customer_id']);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if (!$row) {
    echo json_encode(['error' => 'Item not found']);
    exit();
}

$product_id = $row['product_id'];
$branch_id  = $row['branch_id'];
$quantity   = (int)$row['quantity'];

/* ------------------------------------------------
   2. Fetch available stock from inventory
--------------------------------------------------- */
$stockQuery = $conn->prepare("
     SELECT SUM(quantity - quantity_reserved - quantity_sold) AS available_stock
     FROM inventory
     WHERE product_id = ? AND branch_id = ?
");
$stockQuery->bind_param("ii", $product_id, $branch_id);
$stockQuery->execute();
$stockResult = $stockQuery->get_result()->fetch_assoc();

$available_stock = (int) $stockResult['available_stock'];
if ($available_stock < 0) $available_stock = 0;

/* ------------------------------------------------
   3. Update quantity logic with stock limit
--------------------------------------------------- */
if ($action === 'increase') {
    $new_qty = $quantity + 1;

    if ($new_qty > $available_stock) {
        echo json_encode([
            'error' => "Only $available_stock items available",
            'quantity' => $quantity,
            'available_stock' => $available_stock
        ]);
        exit();
    }

} elseif ($action === 'decrease') {
    $new_qty = max(1, $quantity - 1);
} else {
    echo json_encode(['error' => 'Invalid action']);
    exit();
}

/* ------------------------------------------------
   4. Save to cart
--------------------------------------------------- */
$update = $conn->prepare("UPDATE cart SET quantity = ? WHERE cart_id = ? AND customer_id = ?");
$update->bind_param("iii", $new_qty, $cart_id, $_SESSION['customer_id']);
$update->execute();

/* ------------------------------------------------
   5. Get new total
--------------------------------------------------- */
$totalQuery = $conn->prepare("
    SELECT SUM(c.quantity * p.price) as total
    FROM cart c
    INNER JOIN products p ON c.product_id = p.product_id
    WHERE c.customer_id = ?
");
$totalQuery->bind_param("i", $_SESSION['customer_id']);
$totalQuery->execute();
$totalResult = $totalQuery->get_result()->fetch_assoc();

/* ------------------------------------------------
   6. Return JSON including available_stock
--------------------------------------------------- */
echo json_encode([
    'quantity' => $new_qty,
    'total' => number_format($totalResult['total'], 2),
    'available_stock' => $available_stock
]);
exit();
?>
