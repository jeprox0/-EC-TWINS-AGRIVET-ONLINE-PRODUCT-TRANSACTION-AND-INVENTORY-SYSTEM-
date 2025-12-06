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

    // Address fields
    $address_line1 = trim($_POST['address_line1']);
    $address_line2 = trim($_POST['address_line2']);
    $city          = trim($_POST['city']);
    $province      = trim($_POST['province']);
    $postal_code   = trim($_POST['postal_code']);
    $phone_number  = trim($_POST['phone_number']);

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

    // Start transaction
    $conn->begin_transaction();

    try {
        // 4️⃣ Insert customer
        $stmt = $conn->prepare("INSERT INTO customers (password, first_name, last_name, email, date_birth, created_at) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $password, $first_name, $last_name, $email, $date_birth, $created_at);
        $stmt->execute();
        $customer_id = $conn->insert_id;

        // 5️⃣ Insert customer address
        $stmtAddress = $conn->prepare("
            INSERT INTO customer_address 
            (customer_id, address_line1, address_line2, city, province, postal_code, phone_number, is_default, created_at, updated_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?)
        ");
        $stmtAddress->bind_param(
            "issssssss",
            $customer_id,
            $address_line1,
            $address_line2,
            $city,
            $province,
            $postal_code,
            $phone_number,
            $created_at,
            $created_at
        );
        $stmtAddress->execute();

        $conn->commit();

        // Optionally, set session
        $_SESSION['customer_id'] = $customer_id;
        $_SESSION['customer_name'] = $first_name . ' ' . $last_name;

        echo json_encode(['success' => true, 'message' => 'Account created successfully!']);

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Error creating account: ' . $e->getMessage()]);
    }
}
?>
