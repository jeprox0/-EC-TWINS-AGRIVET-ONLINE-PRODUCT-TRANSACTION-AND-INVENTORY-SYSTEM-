<?php
session_start();
include_once "connect.php";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delivery_id'], $_POST['rider_id'])) {
    $delivery_id = intval($_POST['delivery_id']);
    $rider_id    = intval($_POST['rider_id']);
    $updated_by  = $_SESSION['user_id'] ?? 0;

    $stmt = $conn->prepare("
        UPDATE deliveries 
        SET rider_id = ?, updated_at = NOW(), updated_by = ?
        WHERE delivery_id = ?
    ");
    $stmt->bind_param("iii", $rider_id, $updated_by, $delivery_id);

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Delivery updated successfully"]);
    } else {
        echo json_encode(["success" => false, "message" => "Update failed"]);
    }
    exit;
}

echo json_encode(["success" => false, "message" => "Invalid request"]);
