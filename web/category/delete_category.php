<?php
session_start();
include_once __DIR__ . '/../../connect.php';

if (isset($_GET['category_id'])) { // Change to category_id
    $id = intval($_GET['category_id']); // Change to category_id

    $stmt = $conn->prepare("DELETE FROM categories WHERE category_id = ?"); // Change to categories
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        header("Location: category.php?msg=deleted"); // Redirect to categories page
        exit();
    } else {
        header("Location: category.php?msg=delete_failed"); // Redirect with error
        exit();
    }
} else {
    header("Location: category.php?msg=missing_id"); // Redirect if no ID
    exit();
}
?>
