<?php
session_start();
include_once "connect.php";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['order_id'], $_POST['status'])) {
    $order_id   = intval($_POST['order_id']);
    $new_status = $_POST['status'];
    $updated_by = $_SESSION['user_id'] ?? 0;
    $rider_id = intval($_POST['rider_id'] ?? 0); // new


    $conn->begin_transaction();

    try {
  // 1. Update order status
$stmt = $conn->prepare("
    UPDATE orders 
    SET order_status = ?, updated_at = NOW(), updated_by = ? 
    WHERE order_id = ?
");
$stmt->bind_param("sii", $new_status, $updated_by, $order_id);
$stmt->execute();

// 2. If status = "Shipped"
if ($new_status === "Shipped") {
    // (a) Insert into deliveries table
    $delStmt = $conn->prepare("
        INSERT INTO deliveries (order_id, rider_id, status, created_at, created_by) 
        VALUES (?, ?, 'Shipped', NOW(), ?)
    ");
    $delStmt->bind_param("iii", $order_id, $rider_id, $updated_by);
    $delStmt->execute();

    // (b) Reduce inventory and log the NEW remaining quantity
    $itemQuery = "SELECT product_id, branch_id, quantity FROM order_items WHERE order_id = ?";
    $stmtItems = $conn->prepare($itemQuery);
    $stmtItems->bind_param("i", $order_id);
    $stmtItems->execute();
    $itemsResult = $stmtItems->get_result();

    while ($item = $itemsResult->fetch_assoc()) {
        $product_id = $item['product_id'];
        $branch_id  = $item['branch_id'];
        $qty        = $item['quantity']; // number of sacks/boxes ordered

        // ✅ Fetch inventory row (before update, now join products to get unit_type)
        $invStmt = $conn->prepare("
            SELECT i.inventory_id, i.quantity, p.unit_type
            FROM inventory i
            INNER JOIN products p ON i.product_id = p.product_id
            WHERE i.product_id = ? AND i.branch_id = ?
        ");
        $invStmt->bind_param("ii", $product_id, $branch_id);
        $invStmt->execute();
        $invResult = $invStmt->get_result();
        $inventory = $invResult->fetch_assoc();

        if ($inventory) {
            $inventory_id = $inventory['inventory_id'];
            $unit_type    = $inventory['unit_type']; // ✅ from products table
            
            // ✅ Update inventory (reduce stock and reserved)
            $updateInventory = "
                UPDATE inventory
                SET quantity = quantity - ?, 
                    quantity_reserved = quantity_reserved - ?
                WHERE product_id = ? AND branch_id = ?
            ";
            $stmtUpdate = $conn->prepare($updateInventory);
            $stmtUpdate->bind_param("iiii", $qty, $qty, $product_id, $branch_id);
            $stmtUpdate->execute();

            // ✅ Fetch new remaining quantity after update
            $newInvStmt = $conn->prepare("
                SELECT quantity FROM inventory WHERE product_id = ? AND branch_id = ?
            ");
            $newInvStmt->bind_param("ii", $product_id, $branch_id);
            $newInvStmt->execute();
            $newResult = $newInvStmt->get_result();
            $newInventory = $newResult->fetch_assoc();
            $remaining_qty = $newInventory ? $newInventory['quantity'] : 0;

            // ✅ Insert into inventory_log with STOCK-OUT type and transaction_qty
            $logStmt = $conn->prepare("
                INSERT INTO inventory_log (
                    inventory_id, 
                    quantity, 
                    transaction_type, 
                    transaction_qty, 
                    action_timestamp, 
                    action_by
                ) VALUES (?, ?, 'STOCK-OUT', ?, NOW(), ?)
            ");
            $logStmt->bind_param("iiii", 
                $inventory_id, 
                $remaining_qty,    // ✅ remaining stock after deduction
                $qty,              // ✅ number of units deducted
                $updated_by
            );
            $logStmt->execute();
        }
    }
}




// 3. If status = "Delivered"
if (strtolower($new_status) === "delivered") {
    // (a) Update deliveries table with delivered_at
    $updDelStmt = $conn->prepare("
        UPDATE deliveries 
        SET status = 'Delivered', delivered_at = NOW(), updated_at = NOW(), updated_by = ? 
        WHERE order_id = ?
    ");
    $updDelStmt->bind_param("ii", $updated_by, $order_id);
    $updDelStmt->execute();

    // If no row updated, insert instead
    if ($updDelStmt->affected_rows === 0) {
        $insDel = $conn->prepare("
            INSERT INTO deliveries (order_id, rider_id, status, delivered_at, created_at, created_by) 
            VALUES (?, ?, 'Delivered', NOW(), NOW(), ?)
        ");
        $insDel->bind_param("iii", $order_id, $rider_id, $updated_by);
        $insDel->execute();
    }

    // (b) Increment quantity_sold based on qty_per_unit
    $itemQuery = "SELECT product_id, branch_id, quantity FROM order_items WHERE order_id = ?";
    $stmtItems = $conn->prepare($itemQuery);
    $stmtItems->bind_param("i", $order_id);
    $stmtItems->execute();
    $itemsResult = $stmtItems->get_result();

    while ($item = $itemsResult->fetch_assoc()) {
        $product_id = $item['product_id'];
        $branch_id  = $item['branch_id'];
        $qty        = $item['quantity']; // number of sacks/boxes

        // ✅ Get qty_per_unit (kg per sack or pcs per box)
        $kgQuery = $conn->prepare("SELECT qty_per_unit FROM products WHERE product_id = ?");
        $kgQuery->bind_param("i", $product_id);
        $kgQuery->execute();
        $kgResult = $kgQuery->get_result();
        $prod     = $kgResult->fetch_assoc();
        $qty_per_unit = $prod ? intval($prod['qty_per_unit']) : 0;

        $sold_amount = $qty * $qty_per_unit;

        // ✅ Update inventory.quantity_sold
        $updateInventory = "
            UPDATE inventory
            SET quantity_sold = quantity_sold + ?
            WHERE product_id = ? AND branch_id = ?
        ";
        $stmtUpdate = $conn->prepare($updateInventory);
        $stmtUpdate->bind_param("iii", $sold_amount, $product_id, $branch_id);
        $stmtUpdate->execute();
    }
}



        $conn->commit();
        echo json_encode(["success" => true, "message" => "Order updated to $new_status"]);

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(["success" => false, "message" => "Error: " . $e->getMessage()]);
    }

    exit;
}

echo json_encode(["success" => false, "message" => "Invalid request"]);
