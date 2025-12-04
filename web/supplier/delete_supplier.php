<?php
session_start();
include_once __DIR__ . '/../../connect.php';

if (isset($_GET['supplier_id'])) {
  $id = intval($_GET['supplier_id']);

  // Prepare delete statement
  $stmt = $conn->prepare("DELETE FROM suppliers WHERE supplier_id = ?");
  $stmt->bind_param("i", $id);

  if ($stmt->execute()) {
    // Redirect back to suppliers.php with success message
    header("Location: supplier.php?msg=deleted");
    exit();
  } else {
    // Redirect with error message
    header("Location: supplier.php?msg=delete_failed");
    exit();
  }
} else {
  // Redirect if no supplier_id provided
  header("Location: supplier.php?msg=missing_id");
  exit();
}
?>
