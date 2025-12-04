<?php
include_once __DIR__ . '/../../connect.php';

if (isset($_GET['branch_id'])) {
    $branch_id = intval($_GET['branch_id']);

    $stmt = $conn->prepare("
        SELECT i.inventory_id, p.name AS product_name, i.quantity, i.product_id
        FROM inventory i
        INNER JOIN products p ON i.product_id = p.product_id
        WHERE i.branch_id = ?
        ORDER BY p.name ASC
    ");
    $stmt->bind_param("i", $branch_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $inventories = [];
    while ($row = $result->fetch_assoc()) {
        $inventories[] = $row;
    }

    header('Content-Type: application/json');
    echo json_encode($inventories);
    exit;
}
?>
