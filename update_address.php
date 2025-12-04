<?php
session_start();
require_once "connect.php";

if (!isset($_SESSION['customer_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: customer_address.php");
    exit;
}

$customer_id   = $_SESSION['customer_id'];
$address_id    = intval($_POST['address_id']);
$address_line1 = trim($_POST['address_line1']);
$address_line2 = trim($_POST['address_line2']);
$city          = trim($_POST['city']);
$province      = trim($_POST['province']);
$postal_code   = trim($_POST['postal_code']);
$phone_number  = trim($_POST['phone_number']);

$sql = "UPDATE customer_address 
        SET address_line1 = ?, address_line2 = ?, city = ?, province = ?, postal_code = ?, phone_number = ?, updated_at = NOW()
        WHERE address_id = ? AND customer_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ssssssii", $address_line1, $address_line2, $city, $province, $postal_code, $phone_number, $address_id, $customer_id);

if ($stmt->execute()) {
    header("Location: customer_address.php?updated=1");
    exit;
} else {
    echo "Error updating address.";
}
