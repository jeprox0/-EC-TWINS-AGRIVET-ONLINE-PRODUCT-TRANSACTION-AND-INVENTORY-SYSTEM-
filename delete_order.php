<?php
include_once "connect.php";

if (isset($_GET['order_id'])) {
    $order_id = intval($_GET['order_id']);

    // Delete order (cascades to order_items automatically)
    $stmt = $conn->prepare("DELETE FROM orders WHERE order_id = ?");
    $stmt->bind_param("i", $order_id);

    if ($stmt->execute()) {
        // Redirect with success message
        header("Location: order.php?msg=deleted");
        exit();
    } else {
        echo "Error deleting order: " . $conn->error;
    }
} else {
    echo "Invalid request.";
}
?>
