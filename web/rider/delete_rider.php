<?php
session_start();
include_once __DIR__ . '/../../connect.php';

// Ensure only authorized users can access
if (!isset($_SESSION['username']) || (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'customer')) {
    header("Location: index.php");
    exit();
}

if (isset($_GET['rider_id'])) {
    $id = intval($_GET['rider_id']);

    $stmt = $conn->prepare("DELETE FROM riders WHERE rider_id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        header("Location: rider.php?msg=deleted");
        exit();
    } else {
        header("Location: rider.php?msg=delete_failed");
        exit();
    }
} else {
    header("Location: rider.php?msg=missing_id");
    exit();
}
?>
