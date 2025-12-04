<?php
include "connect.php";

if (!isset($_GET['branch_id'])) {
    echo json_encode([]);
    exit;
}

$branch_id = intval($_GET['branch_id']);

// Only fetch active riders of this branch
$stmt = $conn->prepare("SELECT rider_id, first_name, last_name FROM riders WHERE branch_id = ? AND status = 'Active' ORDER BY first_name ASC");
$stmt->bind_param("i", $branch_id);
$stmt->execute();
$result = $stmt->get_result();

$riders = [];
while ($row = $result->fetch_assoc()) {
    $riders[] = $row;
}

echo json_encode($riders);
?>