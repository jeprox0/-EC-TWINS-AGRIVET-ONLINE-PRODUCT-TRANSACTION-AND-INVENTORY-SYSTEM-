<?php
session_start();
include_once "connect.php";

// Define date range (example: current month)
$startDate = $_GET['start'] ?? date('Y-m-01');
$endDate   = $_GET['end'] ?? date('Y-m-t');

// Fetch sales data
$sql = "
    SELECT o.order_id, o.customer_id, 
           c.first_name, c.last_name,
           o.order_date, o.total_amount, o.order_status,
           GROUP_CONCAT(CONCAT(p.name, ' (', oi.quantity, ')') SEPARATOR ', ') AS products,
           b.name AS branch_name
    FROM orders o
    LEFT JOIN customers c ON o.customer_id = c.customer_id
    LEFT JOIN order_items oi ON o.order_id = oi.order_id
    LEFT JOIN products p ON oi.product_id = p.product_id
    LEFT JOIN branches b ON o.branch_id = b.branch_id
    WHERE o.order_date BETWEEN ? AND ?
    GROUP BY o.order_id
    ORDER BY o.order_date ASC
";


$stmt = $conn->prepare($sql);
$stmt->bind_param('ss', $startDate, $endDate);
$stmt->execute();
$result = $stmt->get_result();

// Calculate summary
$totalSales = 0;
$totalOrders = 0;
$topProducts = [];
while ($row = $result->fetch_assoc()) {
    $totalSales += $row['total_amount'];
    $totalOrders++;
    // Count product quantities
    foreach (explode(', ', $row['products']) as $p) {
        preg_match('/(.+) \((\d+)\)/', $p, $matches);
        if ($matches) {
            $topProducts[$matches[1]] = ($topProducts[$matches[1]] ?? 0) + intval($matches[2]);
        }
    }
}

// Sort top products descending
arsort($topProducts);
?>

<h2>Sales Report (<?= htmlspecialchars($startDate) ?> to <?= htmlspecialchars($endDate) ?>)</h2>

<div class="summary">
    <p><strong>Total Sales:</strong> ₱<?= number_format($totalSales, 2) ?></p>
    <p><strong>Total Orders:</strong> <?= $totalOrders ?></p>
    <p><strong>Average Order Value:</strong> ₱<?= $totalOrders ? number_format($totalSales / $totalOrders, 2) : 0 ?></p>
    <p><strong>Top Products:</strong>
        <?php
        $count = 0;
        foreach ($topProducts as $product => $qty) {
            echo htmlspecialchars($product) . " ($qty)";
            $count++;
            if ($count >= 5) break;
            echo ', ';
        }
        ?>
    </p>
</div>

<table id="sales-table" class="table table-bordered table-striped">
    <thead>
        <tr>
            <th>Order ID</th>
            <th>Customer</th>
            <th>Products</th>
            <th>Total Amount</th>
            <th>Status</th>
            <th>Order Date</th>
            <th>Branch</th>
        </tr>
    </thead>
    <tbody>
    <?php
    $stmt->execute(); // re-run to reset result pointer
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?= htmlspecialchars($row['order_id']) ?></td>
            <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>

            <td><?= htmlspecialchars($row['products']) ?></td>
            <td>₱<?= number_format($row['total_amount'], 2) ?></td>
            <td>
                <?php
                $status = $row['order_status'];
                $badgeClass = match ($status) {
                    'Shipped'   => 'badge bg-primary',
                    'Delivered' => 'badge bg-success',
                    default     => 'badge bg-secondary'
                };
                ?>
                <span class="<?= $badgeClass ?>"><?= htmlspecialchars($status) ?></span>
            </td>
            <td><?= !empty($row['order_date']) ? date('Y-m-d H:i', strtotime($row['order_date'])) : '-' ?></td>
            <td><?= htmlspecialchars($row['branch_name']) ?></td>
        </tr>
    <?php endwhile; ?>
    </tbody>
</table>

<script>
$(function () {
    $("#sales-table").DataTable({
        responsive: true,
        lengthChange: false,
        autoWidth: false,
        buttons: ["csv", "excel", "pdf", "print", "colvis"],
        columnDefs: [
            { 
                targets: 4, // Status column
                type: 'string', 
                render: function (data, type) {
                    if (type === 'sort' || type === 'type') {
                        return data.replace(/<[^>]+>/g, '').trim(); 
                    }
                    return data; 
                }
            }
        ],
        order: [[5, 'asc']] // sort by Order Date by default
    }).buttons().container().appendTo('#sales-table_wrapper .col-md-6:eq(0)');
});
</script>
