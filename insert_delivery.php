<?php
session_start();
include_once "connect.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['order_id'])) {
    $order_id = intval($_POST['order_id']);
    $created_by = $_SESSION['user_id'];
    $status = "Pending";

    $query = "
        INSERT INTO deliveries (order_id, status, created_at, created_by) 
        VALUES (?, ?, NOW(), ?)
    ";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("isi", $order_id, $status, $created_by);

    if ($stmt->execute()) {
        echo "<script>
            alert('Delivery record created successfully!');
            window.location.href = 'order.php';
        </script>";
    } else {
        echo "<script>
            alert('Failed to create delivery: " . addslashes($stmt->error) . "');
            window.location.href = 'order.php';
        </script>";
    }

    $stmt->close();
    $conn->close();
} else {
    header("Location: order.php");
    exit();
}
