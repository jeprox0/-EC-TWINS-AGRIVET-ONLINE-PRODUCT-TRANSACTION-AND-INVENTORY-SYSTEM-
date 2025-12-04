<?php
session_start();
include_once __DIR__ . '/../../connect.php';
if (isset($_GET['inventory_id'])) { // Change to inventory_id
    $id = intval($_GET['inventory_id']); // Change to inventory_id

    $stmt = $conn->prepare("DELETE FROM inventory WHERE inventory_id = ?"); // Change to inventory
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        header("Location: inventory.php?msg=deleted"); // Redirect to inventory page
        exit();
    } else {
        header("Location: inventory.php?msg=delete_failed"); // Redirect with error
        exit();
    }
} else {
    header("Location: inventory.php?msg=missing_id"); // Redirect if no ID
    exit();
}
?>
