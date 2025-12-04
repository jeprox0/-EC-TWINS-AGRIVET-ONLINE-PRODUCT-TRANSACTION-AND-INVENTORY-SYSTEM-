<?php
include_once __DIR__ . '/../../connect.php';

$branch_id = isset($_GET['branch_id']) ? intval($_GET['branch_id']) : 0;

$query = "
  SELECT i.inventory_id, p.name AS product_name, b.name AS branch_name
  FROM inventory i
  INNER JOIN products p ON i.product_id = p.product_id
  INNER JOIN branches b ON i.branch_id = b.branch_id
  WHERE b.branch_id != ?  -- exclude inventories of the selected branch
  ORDER BY b.name ASC
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $branch_id);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
while ($row = $result->fetch_assoc()) {
  $data[] = $row;
}
echo json_encode($data);
?>
