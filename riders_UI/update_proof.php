<?php
session_start();
include_once "../connect.php";

// Only allow riders
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'rider') {
    $_SESSION['error'] = "Access denied. Rider login required.";
    header("Location: ../index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $delivery_id = intval($_POST['delivery_id']);

    if (isset($_FILES['proof']) && $_FILES['proof']['error'] === 0) {
        $uploadDir = "../uploads/proofs/";
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $fileName = time() . "_" . basename($_FILES['proof']['name']);
        $targetFile = $uploadDir . $fileName;

        if (move_uploaded_file($_FILES['proof']['tmp_name'], $targetFile)) {
            $stmt = $conn->prepare("UPDATE deliveries SET proof_of_delivery=? WHERE delivery_id=?");
            $stmt->bind_param("si", $targetFile, $delivery_id);
            if ($stmt->execute()) {
                $_SESSION['success'] = "Proof uploaded successfully!";
            } else {
                $_SESSION['error'] = "Failed to save proof: " . $stmt->error;
            }
        } else {
            $_SESSION['error'] = "Failed to upload file.";
        }
    } else {
        $_SESSION['error'] = "No file selected.";
    }

    header("Location: deliveries.php");
    exit();
}
?>
