<?php
session_start();
include_once "../connect.php";

if (!isset($_SESSION['rider_id'])) {
    header("Location: login.php");
    exit();
}

$rider_id = $_POST['rider_id'];
$first_name = trim($_POST['first_name']);
$last_name = trim($_POST['last_name']);
$password = trim($_POST['password']);

// Validate input
if (empty($first_name) || empty($last_name)) {
    die("First name and last name are required.");
}

// Update query
if (!empty($password)) {
    // Hash new password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    $sql = "UPDATE riders SET first_name = ?, last_name = ?, password = ?, updated_at = NOW() WHERE rider_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssi", $first_name, $last_name, $hashed_password, $rider_id);
} else {
    $sql = "UPDATE riders SET first_name = ?, last_name = ?, updated_at = NOW() WHERE rider_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssi", $first_name, $last_name, $rider_id);
}

if ($stmt->execute()) {
    $_SESSION['success'] = "Profile updated successfully.";
} else {
    $_SESSION['error'] = "Failed to update profile.";
}

header("Location: riders_profile.php"); // redirect back to profile page
exit();
