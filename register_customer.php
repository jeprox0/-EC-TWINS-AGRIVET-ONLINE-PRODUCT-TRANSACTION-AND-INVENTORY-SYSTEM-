<?php
session_start();
include 'connect.php';
header('Content-Type: application/json'); // JS expects JSON

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name  = trim($_POST['last_name']);
    $email      = trim($_POST['email']);
    $date_birth = $_POST['date_birth'];
    $password_input = $_POST['password'];
    $confirm_password_input = $_POST['confirm_password'] ?? '';

    // 1️⃣ Check if passwords match
    if ($password_input !== $confirm_password_input) {
        echo json_encode(['success' => false, 'message' => 'Passwords do not match!']);
        exit();
    }

    // 2️⃣ Check minimum length (8 characters)
    if (strlen($password_input) < 8) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters long!']);
        exit();
    }

    $password = password_hash($password_input, PASSWORD_DEFAULT);
    $created_at = date('Y-m-d H:i:s');

    // 3️⃣ Check if email exists
    $check = $conn->prepare("SELECT * FROM customers WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Email already registered!']);
        exit();
    }

    // 4️⃣ Insert customer
    $stmt = $conn->prepare("INSERT INTO customers (password, first_name, last_name, email, date_birth, created_at) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $password, $first_name, $last_name, $email, $date_birth, $created_at);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Account created successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error creating account. Please try again.']);
    }
}
?>
