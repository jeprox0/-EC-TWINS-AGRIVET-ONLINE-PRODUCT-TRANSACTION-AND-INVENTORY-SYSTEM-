<?php
session_start();
include_once "../connect.php";

// Only allow riders
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'rider') {
    echo json_encode(['error' => 'Access denied']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delivery_id'])) {
    $delivery_id = intval($_POST['delivery_id']);

    $stmt = $conn->prepare("SELECT proof_of_delivery FROM deliveries WHERE delivery_id = ? AND rider_id = ?");
    $stmt->bind_param("ii", $delivery_id, $_SESSION['rider_id']); // assuming you store rider_id in session
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    if ($row && !empty($row['proof_of_delivery'])) {
        $proof = $row['proof_of_delivery'];
        $ext = pathinfo($proof, PATHINFO_EXTENSION);
        $type = in_array(strtolower($ext), ['jpg','jpeg','png','gif']) ? 'image' : 'pdf';

        echo json_encode([
            'proof' => $proof,
            'proof_type' => $type
        ]);
    } else {
        echo json_encode([
            'proof' => '',
            'proof_type' => ''
        ]);
    }
} else {
    echo json_encode(['error' => 'Invalid request']);
}
