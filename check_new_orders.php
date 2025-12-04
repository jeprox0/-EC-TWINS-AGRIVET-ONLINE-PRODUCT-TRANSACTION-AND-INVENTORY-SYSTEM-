<?php
session_start();
include_once "connect.php";

header('Content-Type: application/json');

$result = $conn->query("SELECT COUNT(*) AS total FROM orders WHERE order_status = 'To Ship'");
$count = $result->fetch_assoc()['total'] ?? 0;

echo json_encode(['newOrders' => (int)$count]);
