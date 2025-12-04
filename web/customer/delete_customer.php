<?php
session_start();
include_once __DIR__ . '/../../connect.php';

if (isset($_GET['customer_id'])) {
  $id = intval($_GET['customer_id']);

  $stmt = $conn->prepare("DELETE FROM customers WHERE customer_id = ?");
  $stmt->bind_param("i", $id);

  if ($stmt->execute()) {
    // Redirect back to customers.php with success message
    header("Location: customer.php?msg=deleted");
    exit();
  } else {
    // Redirect with error message
    header("Location: customer.php?msg=delete_failed");
    exit();
  }
} else {
  // Redirect with missing ID error
  header("Location: customer.php?msg=missing_id");
  exit();
}
?>
