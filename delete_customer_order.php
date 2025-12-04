<?php
include_once "connect.php"; // Ensure DB connection

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'])) {
    $orderId = intval($_POST['order_id']);

    // Optional: delete from order_items first (if ON DELETE CASCADE is not set)
    $conn->query("DELETE FROM order_items WHERE order_id = $orderId");

    // Delete from orders table
    $delete = $conn->prepare("DELETE FROM orders WHERE order_id = ?");
    $delete->bind_param("i", $orderId);

    if ($delete->execute()) {
        echo "<script>
                alert('Order Canceled Successfully.');
                window.location.href = 'customer_order.php';
              </script>";
        exit();
    } else {
        echo "<script>
                alert('Error deleting order.');
                window.location.href = 'customer_order.php';
              </script>";
    }
} else {
    echo "<script>
            alert('Invalid request.');
            window.location.href = 'customer_order.php';
          </script>";
}
?>
