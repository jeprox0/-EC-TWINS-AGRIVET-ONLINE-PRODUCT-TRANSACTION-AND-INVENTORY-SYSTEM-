<?php
session_start();
include_once "connect.php";

header('Content-Type: application/json');

if (!isset($_SESSION['customer_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please log in first.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$customer_id = $_SESSION['customer_id'];
$created_by  = $customer_id;
$order_status = 'To Ship';
$now = date('Y-m-d H:i:s');

// ✅ 1. Check if the customer has at least one address
$checkAnyAddress = "SELECT address_id, is_default FROM customer_address WHERE customer_id = ? LIMIT 1";
$stmtAny = $conn->prepare($checkAnyAddress);
$stmtAny->bind_param("i", $customer_id);
$stmtAny->execute();
$anyResult = $stmtAny->get_result();

if ($anyResult->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'No address found.']);
    exit;
}

// ✅ 2. Use temporary address if exists in session, otherwise fallback to default
if (isset($_SESSION['temp_address']) && isset($_SESSION['temp_address']['address_id'])) {
    $address_id = intval($_SESSION['temp_address']['address_id']);
} else {
    $addressQuery = "SELECT address_id FROM customer_address WHERE customer_id = ? AND is_default = 1 LIMIT 1";
    $stmtAddr = $conn->prepare($addressQuery);
    $stmtAddr->bind_param("i", $customer_id);
    $stmtAddr->execute();
    $addrResult = $stmtAddr->get_result();

    if ($addrResult->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'No default address found. Please select one.']);
        exit;
    }
    $address_id = $addrResult->fetch_assoc()['address_id'];
}
 

$conn->begin_transaction();

try {

    // ✅ 3. Handle BUY NOW checkout
    if (isset($input['buy_now']) && $input['buy_now'] === true && isset($input['product'])) {
        $product = $input['product'];

        $product_id = intval($product['id']);
        $branch_id  = intval($product['branchId']);
        $quantity   = intval($product['quantity']);
        $price      = floatval($product['price']);

        // 🧾 Create a single order
        $insertOrder = "
            INSERT INTO orders 
            (branch_id, customer_id, address_id, total_amount, order_date, order_status, created_at, created_by, updated_at, updated_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";
        $stmtOrder = $conn->prepare($insertOrder);
        $total_amount = $price * $quantity;
        $stmtOrder->bind_param(
            "iiidsssssi",
            $branch_id,
            $customer_id,
            $address_id,
            $total_amount,
            $now,
            $order_status,
            $now,
            $created_by,
            $now,
            $created_by
        );
        $stmtOrder->execute();
        $order_id = $conn->insert_id;

        // 🏪 Check inventory
        $checkInventory = "
            SELECT inventory_id, quantity, quantity_reserved, expiration_date
            FROM inventory
            WHERE product_id = ? AND branch_id = ? AND quantity > quantity_reserved
            ORDER BY expiration_date ASC
            FOR UPDATE
        ";
        $stmtCheck = $conn->prepare($checkInventory);
        $stmtCheck->bind_param("ii", $product_id, $branch_id);
        $stmtCheck->execute();
        $invResult = $stmtCheck->get_result();

        if ($invResult->num_rows === 0) {
            throw new Exception("No available stock for this product.");
        }

        $remaining = $quantity;
        while ($row = $invResult->fetch_assoc()) {
            $available = $row['quantity'] - $row['quantity_reserved'];
            if ($available <= 0) continue;

            $deduct = min($remaining, $available);
            $updateInventory = "
                UPDATE inventory
                SET quantity_reserved = quantity_reserved + ?
                WHERE inventory_id = ?
            ";
            $stmtUpdate = $conn->prepare($updateInventory);
            $stmtUpdate->bind_param("ii", $deduct, $row['inventory_id']);
            $stmtUpdate->execute();

            $remaining -= $deduct;
            if ($remaining <= 0) break;
        }

        if ($remaining > 0) {
            throw new Exception("Not enough stock for this product.");
        }

        // 🧾 Add order item
        $insertItem = "
            INSERT INTO order_items (order_id, product_id, branch_id, quantity, price)
            VALUES (?, ?, ?, ?, ?)
        ";
        $stmtItem = $conn->prepare($insertItem);
        $stmtItem->bind_param("iiiid", $order_id, $product_id, $branch_id, $quantity, $price);
        $stmtItem->execute();

        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Product purchased successfully!']);
        exit;
    }

    // ✅ 4. Otherwise, handle CART checkout (your existing logic)
    if (!isset($input['selected_cart_ids']) || !is_array($input['selected_cart_ids']) || count($input['selected_cart_ids']) === 0) {
        echo json_encode(['success' => false, 'message' => 'No items selected.']);
        exit;
    }

    $selected_ids = array_map('intval', $input['selected_cart_ids']);
    $selected_placeholders = implode(',', array_fill(0, count($selected_ids), '?'));

    $types = str_repeat('i', count($selected_ids) + 1);
    $params = array_merge([$customer_id], $selected_ids);

    $cartQuery = "
        SELECT 
            c.cart_id,
            c.product_id, 
            c.branch_id,
            c.quantity, 
            p.price
        FROM cart c
        INNER JOIN products p ON c.product_id = p.product_id
        WHERE c.customer_id = ? AND c.cart_id IN ($selected_placeholders)
    ";

    $stmt = $conn->prepare($cartQuery);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $cartResult = $stmt->get_result();

    if ($cartResult->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'No valid items found in your selection.']);
        exit;
    }

    $cartItems = [];
    while ($item = $cartResult->fetch_assoc()) {
        $cartItems[] = $item;
    }

    // Group by branch
    $ordersByBranch = [];
    foreach ($cartItems as $item) {
        $branch_id = $item['branch_id'];

        if (!isset($ordersByBranch[$branch_id])) {
            $ordersByBranch[$branch_id] = [
                'total_amount'   => 0,
                'total_quantity' => 0,
                'items'          => []
            ];
        }

        $ordersByBranch[$branch_id]['total_amount']   += $item['price'] * $item['quantity'];
        $ordersByBranch[$branch_id]['total_quantity'] += $item['quantity'];
        $ordersByBranch[$branch_id]['items'][]        = $item;
    }

    foreach ($ordersByBranch as $branch_id => $orderData) {
        $insertOrder = "
            INSERT INTO orders 
            (branch_id, customer_id, address_id, total_amount, order_date, order_status, created_at, created_by, updated_at, updated_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";
        $stmtOrder = $conn->prepare($insertOrder);
        $stmtOrder->bind_param(
            "iiidsssssi",
            $branch_id,
            $customer_id,
            $address_id,
            $orderData['total_amount'],
            $now,
            $order_status,
            $now,
            $created_by,
            $now,
            $created_by
        );
        $stmtOrder->execute();
        $order_id = $conn->insert_id;

        $insertItem = "
            INSERT INTO order_items (order_id, product_id, branch_id, quantity, price) 
            VALUES (?, ?, ?, ?, ?)
        ";
        $stmtItem = $conn->prepare($insertItem);

        foreach ($orderData['items'] as $item) {
            $checkInventory = "
                SELECT inventory_id, quantity, quantity_reserved, expiration_date
                FROM inventory
                WHERE product_id = ? AND branch_id = ? AND quantity > quantity_reserved
                ORDER BY expiration_date ASC
                FOR UPDATE
            ";
            $stmtCheck = $conn->prepare($checkInventory);
            $stmtCheck->bind_param("ii", $item['product_id'], $branch_id);
            $stmtCheck->execute();
            $invResult = $stmtCheck->get_result();

            if ($invResult->num_rows === 0) {
                throw new Exception("No available stock for this product.");
            }

            $remaining = $item['quantity']; 

            while ($row = $invResult->fetch_assoc()) {
                $available = $row['quantity'] - $row['quantity_reserved'];
                if ($available <= 0) continue;

                $deduct = min($remaining, $available);
                $updateInventory = "
                    UPDATE inventory
                    SET quantity_reserved = quantity_reserved + ?
                    WHERE inventory_id = ?
                ";
                $stmtUpdate = $conn->prepare($updateInventory);
                $stmtUpdate->bind_param("ii", $deduct, $row['inventory_id']);
                $stmtUpdate->execute();

                $remaining -= $deduct;
                if ($remaining <= 0) break;
            }

            if ($remaining > 0) {
                throw new Exception("Not enough stock for this product.");
            }

            $stmtItem->bind_param("iiiid", $order_id, $item['product_id'], $branch_id, $item['quantity'], $item['price']);
            $stmtItem->execute();
        }
    }

    // Delete cart items
    $deleteQuery = "DELETE FROM cart WHERE customer_id = ? AND cart_id IN ($selected_placeholders)";
    $stmtDelete = $conn->prepare($deleteQuery);
    $stmtDelete->bind_param($types, ...$params);
    $stmtDelete->execute();

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Selected items checked out successfully!']);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
