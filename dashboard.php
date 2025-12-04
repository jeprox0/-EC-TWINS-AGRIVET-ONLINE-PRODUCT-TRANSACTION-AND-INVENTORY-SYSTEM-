<?php
session_start();
include_once "connect.php";

// Ensure the user is logged in
if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

// Fetch order counts by status (still show cancelled separately if needed)
$orderStatusQuery = $conn->query("
    SELECT order_status, COUNT(*) AS total 
    FROM orders 
    GROUP BY order_status
");

$statuses = ["To Ship" => 0, "Shipped" => 0, "Delivered" => 0, "Cancelled" => 0];
while ($row = $orderStatusQuery->fetch_assoc()) {
    $statuses[$row['order_status']] = $row['total'];
}

// Fetch Sales Summary, excluding cancelled orders
$todaySales = $conn->query("
    SELECT IFNULL(SUM(total_amount),0) AS total 
    FROM orders 
    WHERE DATE(created_at) = CURDATE()
      AND order_status <> 'Cancelled'
")->fetch_assoc()['total'];

$weekSales = $conn->query("
    SELECT IFNULL(SUM(total_amount),0) AS total 
    FROM orders 
    WHERE YEARWEEK(created_at) = YEARWEEK(CURDATE())
      AND order_status <> 'Cancelled'
")->fetch_assoc()['total'];

$monthSales = $conn->query("
    SELECT IFNULL(SUM(total_amount),0) AS total 
    FROM orders 
    WHERE MONTH(created_at) = MONTH(CURDATE()) 
      AND YEAR(created_at) = YEAR(CURDATE())
      AND order_status <> 'Cancelled'
")->fetch_assoc()['total'];

// Low stock products (quantity < 10, but > 0)
$lowStockQuery = $conn->query("
    SELECT COUNT(*) AS total 
    FROM inventory 
    WHERE quantity < 10 AND quantity > 0
");
$lowStockCount = $lowStockQuery->fetch_assoc()['total'];

// Out of stock products (quantity = 0)
$outOfStockQuery = $conn->query("
    SELECT COUNT(*) AS total 
    FROM inventory 
    WHERE quantity = 0
");
$outOfStockCount = $outOfStockQuery->fetch_assoc()['total'];


// Latest Orders with products and quantities (excluding Cancelled)
$latestOrdersQuery = $conn->query("
    SELECT o.order_id, o.order_date, 
           GROUP_CONCAT(CONCAT(p.name, ' (', oi.quantity, ')') SEPARATOR ', ') AS products
    FROM orders o
    LEFT JOIN order_items oi ON o.order_id = oi.order_id
    LEFT JOIN products p ON oi.product_id = p.product_id
    WHERE o.order_status <> 'Cancelled'
    GROUP BY o.order_id
    ORDER BY o.created_at DESC
    LIMIT 5
");



// Recently Added Customers
$recentCustomersQuery = $conn->query("
    SELECT customer_id, first_name, last_name, created_at
    FROM customers
    ORDER BY created_at DESC
    LIMIT 5
");

// Recent Walk-in Orders with products and quantities
$recentWalkinOrdersQuery = $conn->query("
    SELECT o.order_id, o.order_date,
           GROUP_CONCAT(CONCAT(p.name, ' (', oi.quantity, ')') SEPARATOR ', ') AS products
    FROM orders o
    LEFT JOIN order_items oi ON o.order_id = oi.order_id
    LEFT JOIN products p ON oi.product_id = p.product_id
    WHERE o.customer_id IS NULL
    GROUP BY o.order_id
    ORDER BY o.created_at DESC
    LIMIT 5
");



$days = 7; // Last 7 days for prediction

// Fetch past 7 days sales
$salesData = $conn->query("
    SELECT DATE(order_date) as date, IFNULL(SUM(total_amount),0) as total
    FROM orders
    WHERE order_status <> 'Cancelled'
      AND order_date >= DATE_SUB(CURDATE(), INTERVAL $days DAY)
    GROUP BY DATE(order_date)
    ORDER BY DATE(order_date) ASC
");

$dailySales = [];
$total = 0;
$count = 0;
while ($row = $salesData->fetch_assoc()) {
    $dailySales[$row['date']] = $row['total'];
    $total += $row['total'];
    $count++;
}

// Count total customers
$result = $conn->query("SELECT COUNT(*) AS total_customers FROM customers");
$row = $result->fetch_assoc();
$totalCustomers = $row['total_customers'];


?>



<!DOCTYPE html>
<html lang="en">
<?php require_once('head.php'); ?>
<body class="hold-transition sidebar-mini">
<div class="wrapper">

    <?php require_once('nav.php'); ?>
    <?php require_once('sidebar.php'); ?>

    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <h1 class="h3 mb-3">Dashboard</h1>
            </div>
        </div>

        <div class="content">
            <div class="container-fluid">

                <!-- ================== Sales Summary ================== -->
                <div class="row mb-4">
                    <div class="col-lg-4 col-12">
                        <div class="small-box bg-success">
                            <div class="inner">
                                <h3>₱<?= number_format($todaySales, 2) ?></h3>
                                <p>Today’s Sales</p>
                            </div>
                            <div class="icon"><i class="fas fa-calendar-day"></i></div>
                        </div>
                    </div>

                    <div class="col-lg-4 col-12">
                        <div class="small-box bg-info">
                            <div class="inner">
                                <h3>₱<?= number_format($weekSales, 2) ?></h3>
                                <p>This Week’s Sales</p>
                            </div>
                            <div class="icon"><i class="fas fa-calendar-week"></i></div>
                        </div>
                    </div>

                    <div class="col-lg-4 col-12">
                        <div class="small-box bg-primary">
                            <div class="inner">
                                <h3>₱<?= number_format($monthSales, 2) ?></h3>
                                <p>This Month’s Sales</p>
                            </div>
                            <div class="icon"><i class="fas fa-calendar-alt"></i></div>
                        </div>
                    </div>
                </div>

                <!-- ================== Orders Overview ================== -->
                <div class="row mb-4">
                    <div class="col-lg-6 col-12">
                        <div class="card">
                            <div class="card-header bg-gradient-primary text-white">
                                <h3 class="card-title"><i class="fas fa-chart-pie"></i> Orders by Status</h3>
                            </div>
                            <div class="card-body">
                                <canvas id="ordersPieChart" style="height: 300px;"></canvas>
                            </div>
                        </div>
                    </div>
                   <div class="col-lg-4 col-12 mb-3">
  <div class="card bg-light">
    <div class="card-header bg-primary text-white">
      <h5 class="card-title"><i class="fas fa-users"></i> Total Customers</h5>
    </div>
    <div class="card-body">
      <h3><?= number_format($totalCustomers) ?></h3>
      <small class="text-muted">Registered customers in the system</small>
    </div>
  </div>
</div>



                </div>

                <!-- ================== Recent Activity ================== -->
                <div class="row">
                    <div class="col-lg-4 col-12 mb-3">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="card-title">Latest Orders</h5>
                            </div>
                            <div class="card-body p-0">
                                <ul class="list-group list-group-flush">
                                    <?php while($order = $latestOrdersQuery->fetch_assoc()): ?>
                                        <li class="list-group-item">
                                            <strong>Products:</strong> <?= htmlspecialchars($order['products']) ?><br>
                                            <small class="text-muted">Date: <?= date('M d, Y', strtotime($order['order_date'])) ?></small>
                                        </li>
                                    <?php endwhile; ?>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4 col-12 mb-3">
                        <div class="card">
                            <div class="card-header bg-success text-white">
                                <h5 class="card-title">Recently Added Customers</h5>
                            </div>
                            <div class="card-body p-0">
                                <ul class="list-group list-group-flush">
                                    <?php while($customer = $recentCustomersQuery->fetch_assoc()): ?>
                                        <li class="list-group-item">
                                            <?= htmlspecialchars($customer['first_name'].' '.$customer['last_name']) ?> 
                                            <small class="text-muted">(<?= date('M d, Y', strtotime($customer['created_at'])) ?>)</small>
                                        </li>
                                    <?php endwhile; ?>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4 col-12 mb-3">
                        <div class="card">
                            <div class="card-header bg-warning text-dark">
                                <h5 class="card-title">Recent Walk-in Orders</h5>
                            </div>
                            <div class="card-body p-0">
                                <ul class="list-group list-group-flush">
                                    <?php while($walkin = $recentWalkinOrdersQuery->fetch_assoc()): ?>
                                        <li class="list-group-item">
                                            <strong>Products:</strong> <?= htmlspecialchars($walkin['products']) ?><br>
                                            <small class="text-muted">Date: <?= date('M d, Y', strtotime($walkin['order_date'])) ?></small>
                                        </li>
                                    <?php endwhile; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div> <!-- end Recent Activity -->

            </div>
        </div>
    </div>

    <?php require_once('footer.php'); ?>
</div>

  <!-- REQUIRED SCRIPTS -->
  <!-- REQUIRED SCRIPTS -->
<script src="<?= BASE_URL ?>plugins/jquery/jquery.min.js"></script>
<!-- Bootstrap 4 -->
<script src="<?= BASE_URL ?>plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="<?= BASE_URL ?>dist/js/adminlte.min.js"></script>
<!-- DataTables & Plugins -->
<script src="<?= BASE_URL ?>plugins/datatables/jquery.dataTables.min.js"></script>
<script src="<?= BASE_URL ?>plugins/datatables-bs4/js/dataTables.bootstrap4.min.js"></script>
<script src="<?= BASE_URL ?>plugins/datatables-responsive/js/dataTables.responsive.min.js"></script>
<script src="<?= BASE_URL ?>plugins/datatables-responsive/js/responsive.bootstrap4.min.js"></script>
<script src="<?= BASE_URL ?>plugins/datatables-buttons/js/dataTables.buttons.min.js"></script>
<script src="<?= BASE_URL ?>plugins/datatables-buttons/js/buttons.bootstrap4.min.js"></script>
<script src="<?= BASE_URL ?>plugins/jszip/jszip.min.js"></script>
<script src="<?= BASE_URL ?>plugins/pdfmake/pdfmake.min.js"></script>
<script src="<?= BASE_URL ?>plugins/pdfmake/vfs_fonts.js"></script>
<script src="<?= BASE_URL ?>plugins/datatables-buttons/js/buttons.html5.min.js"></script>
<script src="<?= BASE_URL ?>plugins/datatables-buttons/js/buttons.print.min.js"></script>
<script src="<?= BASE_URL ?>plugins/datatables-buttons/js/buttons.colVis.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  document.addEventListener("DOMContentLoaded", function () {
    const ctx = document.getElementById('ordersPieChart').getContext('2d');
    new Chart(ctx, {
      type: 'pie',
      data: {
        labels: ['To Ship', 'Shipped', 'Delivered', 'Cancelled'],
        datasets: [{
          data: [
            <?= $statuses['To Ship'] ?>,
            <?= $statuses['Shipped'] ?>,
            <?= $statuses['Delivered'] ?>,
            <?= $statuses['Cancelled'] ?>
          ],
          backgroundColor: ['#ffc107', '#007bff', '#28a745', '#dc3545'],
        }]
      },
      options: {
        responsive: true,
        plugins: {
          legend: { position: 'bottom' }
        }
      }
    });
  });
</script>

</body>
</html>
