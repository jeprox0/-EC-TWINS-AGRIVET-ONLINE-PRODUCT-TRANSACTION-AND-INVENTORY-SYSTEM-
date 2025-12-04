<?php
session_start();
include_once "connect.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ✅ Handle single deletion
    if (isset($_POST['cart_id'])) {
        $cart_id = intval($_POST['cart_id']);
        $stmt = $conn->prepare("DELETE FROM cart WHERE cart_id = ?");
        $stmt->bind_param("i", $cart_id);
        echo $stmt->execute() ? 'success' : 'fail';
        exit;
    }

    // ✅ Handle multiple deletions (Select All / Delete Selected)
    if (isset($_POST['cart_ids'])) {
        $cart_ids = $_POST['cart_ids']; // comma-separated string "1,2,3"
        $ids_array = array_map('intval', explode(',', $cart_ids));

        if (count($ids_array) > 0) {
            $placeholders = implode(',', array_fill(0, count($ids_array), '?'));
            $types = str_repeat('i', count($ids_array));

            $stmt = $conn->prepare("DELETE FROM cart WHERE cart_id IN ($placeholders)");
            
            // Bind params dynamically
            $stmt->bind_param($types, ...$ids_array);

            echo $stmt->execute() ? 'success' : 'fail';
        } else {
            echo 'fail';
        }
        exit;
    }

    echo 'invalid';
}
?>
