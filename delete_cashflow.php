<?php
session_start();
include_once "connect.php";

if (isset($_GET['cf_id'])) {
  $id = intval($_GET['cf_id']);

  $stmt = $conn->prepare("DELETE FROM cash_flow WHERE cf_id = ?");
  $stmt->bind_param("i", $id);

  if ($stmt->execute()) {
    // Redirect back to cash_flow.php with success message
    header("Location: cash_flow.php?msg=deleted");
    exit();
  } else {
    // Redirect with error message
    header("Location: cash_flow.php?msg=delete_failed");
    exit();
  }
} else {
  // Redirect with missing ID error
  header("Location: cash_flow.php?msg=missing_id");
  exit();
}
?>
