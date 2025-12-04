<?php
session_start();
include_once __DIR__ . '/../../connect.php';

if (isset($_GET['user_id'])) {
    $id = intval($_GET['user_id']);
    $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        header("Location: home.php?msg=deleted");
        exit();
    } else {
        header("Location: home.php?msg=delete_failed");
        exit();
    }
} else {
    header("Location: home.php?msg=missing_id");
    exit();
}
