<?php
include_once "connect.php";

// Validate input
if (!isset($_GET['address_id']) || !isset($_GET['order_id'])) {
    echo "Required data not provided.";
    exit;
}

$address_id = intval($_GET['address_id']);
$order_id = intval($_GET['order_id']);

// Basic style
echo '<div style="font-family: Arial, sans-serif; background-color: #f9f9f9; padding: 20px; border-radius: 8px; border: 1px solid #ddd; color: #333;">';

// Fetch address
$query = "SELECT address_line1, address_line2, city, province, postal_code, phone_number 
          FROM customer_address WHERE address_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $address_id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    echo "<h3 style='color: #2c3e50; border-bottom: 1px solid #ccc; padding-bottom: 5px;'>📍 Customer Address</h3>";
    echo "<p><strong>🏠 Address Line 1:</strong> " . htmlspecialchars($row['address_line1']) . "</p>";
    if (!empty($row['address_line2'])) {
        echo "<p><strong>🏢 Address Line 2:</strong> " . htmlspecialchars($row['address_line2']) . "</p>";
    }
    echo "<p><strong>🌆 City:</strong> " . htmlspecialchars($row['city']) . "</p>";
    echo "<p><strong>🌍 Province:</strong> " . htmlspecialchars($row['province']) . "</p>";
    echo "<p><strong>📮 Postal Code:</strong> " . htmlspecialchars($row['postal_code']) . "</p>";
    echo "<p><strong>📞 Phone:</strong> " . htmlspecialchars($row['phone_number']) . "</p>";
} else {
    echo "<p style='color: red;'>❌ Address not found.</p>";
}

// Fetch order items
echo "<hr style='margin: 20px 0;'>";
echo "<h6 style='color: #333; font-size: 18px;'><strong>🛒 Ordered Items</strong></h6>";

$orderItemsQuery = "
    SELECT oi.order_item_id, oi.product_id, oi.branch_id, oi.quantity, oi.price, p.name AS product_name
    FROM order_items oi
    LEFT JOIN products p ON oi.product_id = p.product_id
    WHERE oi.order_id = ?
";
$stmtItems = $conn->prepare($orderItemsQuery);
$stmtItems->bind_param("i", $order_id);
$stmtItems->execute();
$orderItemsResult = $stmtItems->get_result();

if ($orderItemsResult->num_rows > 0) {
    while ($item = $orderItemsResult->fetch_assoc()) {
        echo "<div style='display: flex; justify-content: space-between; background-color: #fff; border: 1px solid #ccc; padding: 10px 15px; border-radius: 6px; margin-bottom: 10px;'>
                <span><strong>Product:</strong> " . htmlspecialchars($item['product_name']) . "</span>
                <span><strong>Qty:</strong> " . htmlspecialchars($item['quantity']) . "</span>
                <span><strong>₱" . htmlspecialchars(number_format($item['price'], 2)) . "</strong></span>
              </div>";
    }
} else {
    echo "<p>No order items found for this order.</p>";
}

echo "</div>";
?>
