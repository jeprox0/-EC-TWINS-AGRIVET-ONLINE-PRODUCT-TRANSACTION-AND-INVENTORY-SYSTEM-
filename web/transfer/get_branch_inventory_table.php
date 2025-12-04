<?php
include_once __DIR__ . '/../../connect.php';

if (isset($_GET['branch_id'])) {
    $branch_id = intval($_GET['branch_id']);

    // ✅ Use your full query, but filter by branch_id
    $query = "
        SELECT 
            i.inventory_id,
            i.branch_id,
            b.name AS branch_name,
            i.product_id,
            p.name AS product_name,
            p.unit_type,
            i.stock_in_date,
            i.expiration_date,
            i.quantity,
            p.qty_per_unit,
            (i.quantity * p.qty_per_unit) AS total_stock,
            i.quantity_reserved,
            i.quantity_sold,
            i.created_at,
            i.updated_at,
            u1.username AS created_by_name,
            u2.username AS updated_by_name
        FROM 
            inventory i
        LEFT JOIN branches b ON i.branch_id = b.branch_id
        LEFT JOIN products p ON i.product_id = p.product_id
        LEFT JOIN users u1 ON i.created_by = u1.user_id
        LEFT JOIN users u2 ON i.updated_by = u2.user_id
        WHERE i.branch_id = ?
        ORDER BY i.created_at DESC
    ";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $branch_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }

    header('Content-Type: application/json');
    echo json_encode($rows);
    exit;
}
?>
