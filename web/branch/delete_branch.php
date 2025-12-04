<?php
session_start();
include_once __DIR__ . '/../../connect.php';

if (isset($_GET['branch_id'])) {
    $id = intval($_GET['branch_id']);

    $stmt = $conn->prepare("DELETE FROM branches WHERE branch_id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        header("Location: branch.php?msg=deleted");
        exit();
    } else {
        header("Location: branch.php?msg=delete_failed");
        exit();
    }
} else {
    header("Location: branch.php?msg=missing_id");
    exit();
}

?>
