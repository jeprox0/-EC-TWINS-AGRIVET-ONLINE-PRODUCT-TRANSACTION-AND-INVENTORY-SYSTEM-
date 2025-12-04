<?php
session_start();
include_once "connect.php";

if (!isset($_GET['order_id'])) {
    die("Order ID not provided.");
}

$order_id = intval($_GET['order_id']);

// ✅ Fetch order details (using correct customer_address table)
$query = "
SELECT 
    o.order_id,
    o.total_amount,
    o.created_at,
    b.name AS branch_name,
    c.first_name,
    c.last_name,
    ca.address_line1,
    ca.address_line2,
    ca.city,
    ca.province,
    ca.postal_code,
    ca.phone_number
FROM orders o
LEFT JOIN customers c ON o.customer_id = c.customer_id
LEFT JOIN branches b ON o.branch_id = b.branch_id
LEFT JOIN customer_address ca ON o.address_id = ca.address_id
WHERE o.order_id = $order_id
";

$result = mysqli_query($conn, $query);
$order = mysqli_fetch_assoc($result);

if (!$order) {
    die("Order not found.");
}

// ✅ Mask phone number (for privacy)
function maskPhoneNumber($phone) {
    if (strlen($phone) < 5) return $phone;
    $firstPart = substr($phone, 0, 2);
    $lastPart = substr($phone, -3);
    return $firstPart . str_repeat('*', strlen($phone) - 5) . $lastPart;
}

// ✅ Fetch order items
$itemsQuery = "
SELECT 
    p.name,
    oi.quantity,
    oi.price,
    (oi.quantity * oi.price) AS total
FROM order_items oi
LEFT JOIN products p ON oi.product_id = p.product_id
WHERE oi.order_id = $order_id
";
$itemsResult = mysqli_query($conn, $itemsQuery);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice #<?= htmlspecialchars($order['order_id']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            margin: 40px;
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
        }
        .invoice-box {
            border: 1px solid #ddd;
            padding: 40px;
            border-radius: 10px;
            background: #fff;
            max-width: 900px;
            margin: auto;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }
        .invoice-header {
            background: #000;
            color: #fff;
            padding: 25px;
            border-radius: 10px 10px 0 0;
        }
        .invoice-header h2 {
            margin: 0;
            font-weight: 700;
            letter-spacing: 1px;
        }
        .invoice-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e9ecef;
        }
        .invoice-meta .left h5 {
            margin: 0;
            font-weight: 600;
        }
        .invoice-meta .right {
            text-align: right;
        }
        .info-title {
            font-weight: 600;
            color: #555;
        }

        table td {
            vertical-align: middle;
        }
        .total-row {
            font-weight: bold;
            border-top: 2px solid #000;
        }
        .thankyou {
            text-align: center;
            font-style: italic;
            color: #555;
            margin-top: 40px;
        }
        .btn-print {
            display: block;
            margin: 30px auto 0;
        }

        @media print {
    .no-print {
        display: none !important;
    }
}
    </style>
</head>
<body>

<div class="invoice-box">
    <div class="invoice-header text-center">
        <h2>EC TWINS AGRIVET</h2>
        <p class="mb-0">Order Invoice</p>
    </div>

    <div class="invoice-meta">
        <div class="left">
            <h5><strong>Invoice To:</strong></h5>
            <p class="mb-0">
                <strong><?= htmlspecialchars($order['first_name'] . ' ' . $order['last_name']) ?></strong><br>
                <?= htmlspecialchars($order['address_line1']) ?><br>
                <?= htmlspecialchars($order['address_line2']) ?><br>
                <?= htmlspecialchars($order['city'] . ', ' . $order['province'] . ' ' . $order['postal_code']) ?><br>
                <strong>Phone:</strong> <?= htmlspecialchars(maskPhoneNumber($order['phone_number'])) ?>
            </p>
        </div>
        <div class="right">
            <p class="mb-1"><strong>Invoice No:</strong> <?= htmlspecialchars($order['order_id']) ?></p>
            <p class="mb-0"><strong>Date:</strong> <?= date("F j, Y", strtotime($order['created_at'])) ?></p>
            <p class="mb-0"><strong>Branch:</strong> <?= htmlspecialchars($order['branch_name']) ?></p>
        </div>
    </div>

    <div class="mt-4">
        <h5 class="mb-3">Order Summary</h5>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Product</th>
                    <th class="text-center">Qty</th>
                    <th class="text-end">Price</th>
                    <th class="text-end">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $grandTotal = 0;
                while ($item = mysqli_fetch_assoc($itemsResult)): 
                    $grandTotal += $item['total'];
                ?>
                    <tr>
                        <td><?= htmlspecialchars($item['name']) ?></td>
                        <td class="text-center"><?= htmlspecialchars($item['quantity']) ?></td>
                        <td class="text-end">₱<?= number_format($item['price'], 2) ?></td>
                        <td class="text-end">₱<?= number_format($item['total'], 2) ?></td>
                    </tr>
                <?php endwhile; ?>
                <tr class="total-row">
                    <td colspan="3" class="text-end fw-bold">Grand Total:</td>
                    <td class="text-end fw-bold">₱<?= number_format($grandTotal, 2) ?></td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="thankyou text-center">
        <p>Thank you for your purchase! We appreciate your business.</p>
    </div>

    <!-- Buttons -->
    <div class="d-flex justify-content-between mt-4 no-print">
        <button class="btn btn-secondary" onclick="window.history.back()"> Back</button>
        <button class="btn btn-dark" onclick="window.print()">🖨️ Print Invoice</button>
    </div>
</div>

<script>
window.addEventListener("load", function() {
    // Automatically open print dialog when page loads
    window.print();

    // Optional: Close the tab automatically after printing
    window.onafterprint = () => window.close();
});
</script>

</body>
</html>
