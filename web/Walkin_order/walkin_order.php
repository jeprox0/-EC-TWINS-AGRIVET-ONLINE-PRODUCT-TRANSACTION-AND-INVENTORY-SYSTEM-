<?php
session_start();
include_once __DIR__ . '/../../connect.php';

header('Content-Type: application/json');



//  Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['branch_id'], $input['items']) || !is_array($input['items']) || count($input['items']) === 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid input.']);
    exit;
}

$branch_id   = intval($input['branch_id']);
$customer_id = !empty($input['customer_id']) ? intval($input['customer_id']) : NULL;
$address_id  = !empty($input['address_id']) ? intval($input['address_id']) : NULL;
$employee_id = $_SESSION['user_id'];
$now         = date('Y-m-d H:i:s');

// Calculate total
$total_amount = 0;
foreach ($input['items'] as $item) {
    $total_amount += floatval($item['price']) * intval($item['quantity']);
}

$conn->begin_transaction();

try {
    // 1. Insert into orders
    $insertOrder = "
        INSERT INTO orders 
        (branch_id, customer_id, address_id, total_amount, order_status, created_at, created_by, updated_at, updated_by, order_date) 
        VALUES (?, ?, ?, ?, 'Delivered', ?, ?, ?, ?, CURDATE())
    ";

    $stmtOrder = $conn->prepare($insertOrder);
    $stmtOrder->bind_param(
        "iiidsssi",
        $branch_id,
        $customer_id,
        $address_id,
        $total_amount,
        $now,
        $employee_id,
        $now,
        $employee_id
    );
    $stmtOrder->execute();
    $order_id = $conn->insert_id;

 // 2. Insert order_items, update inventory, and log
$insertItem = "INSERT INTO order_items (order_id, product_id, branch_id, quantity, price) 
               VALUES (?, ?, ?, ?, ?)";
$stmtItem   = $conn->prepare($insertItem);

foreach ($input['items'] as $item) {
    $product_id = intval($item['product_id']);
    $quantity   = floatval($item['quantity']);     // can be fractional
    $price      = floatval($item['price']);
    $order_type = $item['order_type'];             // 'whole' or 'partial'

// 🔎 Get inventory row with qty_per_unit + partial_balance (join products)
// fetch the row with nearest expiration
$checkInv = $conn->prepare("
    SELECT 
        i.inventory_id, 
        i.quantity, 
        i.partial_balance,
        p.unit_type, 
        p.qty_per_unit
    FROM inventory i
    INNER JOIN products p ON i.product_id = p.product_id
    WHERE i.product_id = ? AND i.branch_id = ?
    ORDER BY i.expiration_date ASC
    LIMIT 1
    FOR UPDATE
");
$checkInv->bind_param("ii", $product_id, $branch_id);
$checkInv->execute();
$invResult = $checkInv->get_result();

if ($invResult->num_rows === 0) {
    throw new Exception("Inventory not found for product ID $product_id.");
}

$inv = $invResult->fetch_assoc();
$inventory_id     = intval($inv['inventory_id']);  //  keep this for the update
$qty_per_unit     = intval($inv['qty_per_unit']);
$partial_balance  = intval($inv['partial_balance']);

//  Calculate sold + deduction
if ($order_type === 'whole') {
    $qty_sold_units   = $quantity * $qty_per_unit; 
    $dec_whole_units  = $quantity;

} else { // partial
    $qty_sold_units   = $quantity; // already in base units
    $partial_balance += $qty_sold_units;

    // Convert partials into whole units if accumulated enough
    $full_units_from_partial = intdiv($partial_balance, $qty_per_unit);
    $partial_balance         = $partial_balance % $qty_per_unit;

    $dec_whole_units = $full_units_from_partial;
}

// 🛑 Check stock
if ($dec_whole_units > $inv['quantity']) {
    throw new Exception("Not enough stock for product ID $product_id.");
}

// Update only this inventory row (not all rows of product_id/branch_id)
$updateInv = $conn->prepare("
    UPDATE inventory 
    SET quantity = quantity - ?, 
        quantity_sold = quantity_sold + ?, 
        partial_balance = ?, 
        updated_at = NOW()
    WHERE inventory_id = ?
");
$updateInv->bind_param("iiii", $dec_whole_units, $qty_sold_units, $partial_balance, $inventory_id);
$updateInv->execute();


  //  Insert into order_items
$stmtItem->bind_param("iiiid", $order_id, $product_id, $branch_id, $quantity, $price);
$stmtItem->execute();

//  Fetch remaining quantity after update
$getRemaining = $conn->prepare("
    SELECT quantity 
    FROM inventory 
    WHERE inventory_id = ?
");
$getRemaining->bind_param("i", $inv['inventory_id']);
$getRemaining->execute();
$remainingRes = $getRemaining->get_result();
$remainingRow = $remainingRes->fetch_assoc();
$remainingQty = intval($remainingRow['quantity']);
$getRemaining->close();

// ✅ Log only if inventory quantity decreased
if ($dec_whole_units > 0) {
    $insertLog = $conn->prepare("
        INSERT INTO inventory_log 
        (inventory_id, quantity, transaction_type, transaction_qty, action_timestamp, action_by)
        VALUES (?, ?, 'STOCK-OUT', ?, NOW(), ?)
    ");
    $insertLog->bind_param(
        "iiii",
        $inv['inventory_id'],  // ✅ reference to inventory row
        $remainingQty,         // ✅ remaining stock after deduction
        $dec_whole_units,      // ✅ number of full units deducted
        $employee_id           // ✅ user performing the action
    );
    $insertLog->execute();
    $insertLog->close();
}

}



    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Walk-in order recorded successfully.', 'order_id' => $order_id]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
