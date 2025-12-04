<?php
session_start();
include_once "connect.php";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['order_id'])) {
    $order_id = intval($_POST['order_id']);

    // ✅ First, check if the order is still "To Ship"
    $checkQuery = "SELECT order_status FROM orders WHERE order_id = ?";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param("i", $order_id);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    $order = $checkResult->fetch_assoc();

    if ($order && $order['order_status'] === 'To Ship') {
        $conn->begin_transaction();

        try {
            // ✅ Get all items in the order
            $itemQuery = "
                SELECT oi.product_id, oi.quantity, o.branch_id
                FROM order_items oi
                JOIN orders o ON oi.order_id = o.order_id
                WHERE oi.order_id = ?
            ";
            $itemStmt = $conn->prepare($itemQuery);
            $itemStmt->bind_param("i", $order_id);
            $itemStmt->execute();
            $items = $itemStmt->get_result();

            // ✅ Decrement reserved quantity in inventory for each product
            while ($item = $items->fetch_assoc()) {
                $updateInv = "
                    UPDATE inventory 
                    SET quantity_reserved = quantity_reserved - ? 
                    WHERE product_id = ? AND branch_id = ?
                ";
                $updateStmt = $conn->prepare($updateInv);
                $updateStmt->bind_param("iii", $item['quantity'], $item['product_id'], $item['branch_id']);
                $updateStmt->execute();
            }

            // ✅ Update order status to Cancelled
            $updateOrder = "UPDATE orders SET order_status = 'Cancelled' WHERE order_id = ?";
            $updateStmt = $conn->prepare($updateOrder);
            $updateStmt->bind_param("i", $order_id);
            $updateStmt->execute();

            $conn->commit();

            $_SESSION['message'] = "Order #$order_id has been cancelled and inventory updated.";
        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['message'] = "Error cancelling order: " . $e->getMessage();
        }
    } else {
        $_SESSION['message'] = "Order cannot be cancelled.";
    }

    header("Location: customer_order.php");
    exit();
}
?>
