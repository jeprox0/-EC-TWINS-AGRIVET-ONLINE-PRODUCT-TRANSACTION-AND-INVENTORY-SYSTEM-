<?php
session_start();
require_once "connect.php";

if (!isset($_SESSION['customer_id'])) {
    die("Unauthorized");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id   = $_SESSION['customer_id'];
    $address_line1 = trim($_POST['address_line1']);
    $address_line2 = trim($_POST['address_line2']);
    $city          = trim($_POST['city']);
    $province      = trim($_POST['province']);
    $postal_code   = trim($_POST['postal_code']);
    $phone_number  = trim($_POST['phone_number']);

    $sql = "INSERT INTO customer_address 
            (customer_id, address_line1, address_line2, city, province, postal_code, phone_number, is_default, created_at, updated_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 0, NOW(), NOW())";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issssss", $customer_id, $address_line1, $address_line2, $city, $province, $postal_code, $phone_number);

    if ($stmt->execute()) {
        header("Location: customer_address.php?success=1");
        exit;
    } else {
        echo "Error: " . $stmt->error;
    }
}
?>
