<?php
session_start();
require_once "connect.php";

if (!isset($_SESSION['customer_id']) || !isset($_GET['id'])) {
    header("Location: customer_address.php");
    exit;
}

$customer_id = $_SESSION['customer_id'];
$address_id = intval($_GET['id']);

// Delete only the user's own address
$stmt = $conn->prepare("DELETE FROM customer_address WHERE address_id = ? AND customer_id = ?");
$stmt->bind_param("ii", $address_id, $customer_id);

if ($stmt->execute()) {
    header("Location: customer_address.php?deleted=1");
    exit;
} else {
    echo "Error deleting address.";
}
