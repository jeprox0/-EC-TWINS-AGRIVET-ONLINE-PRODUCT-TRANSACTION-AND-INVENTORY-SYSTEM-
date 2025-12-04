<?php
include_once "connect.php";

if (!isset($_POST['order_id'])) {
    echo json_encode([]);
    exit;
}

$order_id = intval($_POST['order_id']);

// 🔹 Get the branch_id of the order
$query = "
    SELECT o.branch_id
    FROM orders o
    WHERE o.order_id = ?
";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode([]);
    exit;
}

$order = $result->fetch_assoc();
$branch_id = $order['branch_id'];

// 🔹 Fetch all active riders from that branch
$ridersQuery = "
    SELECT rider_id, first_name, last_name
    FROM riders
    WHERE branch_id = ? AND status = 'Active'
";
$stmt = $conn->prepare($ridersQuery);
$stmt->bind_param("i", $branch_id);
$stmt->execute();
$ridersResult = $stmt->get_result();

$riders = [];
while ($r = $ridersResult->fetch_assoc()) {
    $riders[] = [
        'rider_id' => $r['rider_id'],
        'name' => $r['first_name'] . ' ' . $r['last_name']
    ];
}

echo json_encode($riders);
