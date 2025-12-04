<?php
session_start();
include_once __DIR__ . '/../../connect.php';

// Check if the user is logged in
if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

// Check if product_id is passed
if (isset($_GET['product_id'])) {
    $product_id = intval($_GET['product_id']);

    // ✅ First check inventory for this product
    $invCheck = $conn->prepare("
        SELECT SUM(quantity) AS total_quantity
        FROM inventory
        WHERE product_id = ?
    ");
    $invCheck->bind_param("i", $product_id);
    $invCheck->execute();
    $invResult = $invCheck->get_result();
    $invData   = $invResult->fetch_assoc();

    if ($invData && $invData['total_quantity'] > 0) {
        // Prevent deletion if stock still exists
        echo "<script>
            alert('Cannot delete product. It still has stock in inventory.');
            window.location.href = 'products.php';
        </script>";
        exit();
    }

    // ✅ Optional: Delete the image file too
    $result = $conn->prepare("SELECT image FROM products WHERE product_id = ?");
    $result->bind_param("i", $product_id);
    $result->execute();
    $res = $result->get_result();
    if ($row = $res->fetch_assoc()) {
        $imagePath = $row['image'];
        if (!empty($imagePath) && file_exists($imagePath)) {
            unlink($imagePath); // delete the image file
        }
    }

    // ✅ Delete the product
    $delete = $conn->prepare("DELETE FROM products WHERE product_id = ?");
    $delete->bind_param("i", $product_id);
    
if ($delete->execute()) {
    $_SESSION['success'] = "Product deleted successfully.";
    header("Location: products.php");
    exit();
} else {
    $_SESSION['error'] = "Failed to delete product.";
    header("Location: products.php");
    exit();
}
}
?>
