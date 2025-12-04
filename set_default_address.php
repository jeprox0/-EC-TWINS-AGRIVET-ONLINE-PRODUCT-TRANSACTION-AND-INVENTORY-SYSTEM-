<?php
session_start();
require_once "connect.php";

if (!isset($_SESSION['customer_id']) || !isset($_POST['address_id'])) {
    header("Location: customer_addresses.php");
    exit;
}

$customer_id = $_SESSION['customer_id'];
$address_id = intval($_POST['address_id']);

// Reset all addresses to non-default
$conn->query("UPDATE customer_address SET is_default = 0 WHERE customer_id = $customer_id");

// Set chosen address as default
$stmt = $conn->prepare("UPDATE customer_address SET is_default = 1 WHERE address_id = ? AND customer_id = ?");
$stmt->bind_param("ii", $address_id, $customer_id);
$stmt->execute();

header("Location: customer_address.php?default_set=1");
exit;
?>
