<?php
session_start();
include_once "..//connect.php";

// If not logged in as rider, block access
if (
    !isset($_SESSION['user_type']) || 
    $_SESSION['user_type'] !== 'rider'
) {
    // Optional message
    $_SESSION['error'] = "Access denied. Rider login required.";

    // Redirect to login or dashboard
    header("Location: /eltwins_agrivet/index.php");
    exit();
}

$rider_id = $_SESSION['rider_id'];
 
// Total deliveries
$total = $conn->query("SELECT COUNT(*) AS total FROM deliveries WHERE rider_id = $rider_id")
               ->fetch_assoc()['total'];

// Shipped
$shipped = $conn->query("SELECT COUNT(*) AS total FROM deliveries WHERE rider_id = $rider_id AND status='Shipped'")
                ->fetch_assoc()['total'];

// Delivered
$delivered = $conn->query("SELECT COUNT(*) AS total FROM deliveries WHERE rider_id = $rider_id AND status='Delivered'")
                  ->fetch_assoc()['total'];

// Latest deliveries
$latest = $conn->query("
    SELECT *
    FROM deliveries
    WHERE rider_id = $rider_id
    ORDER BY created_at DESC
    LIMIT 10
");

// Delivered today
$deliveredToday = $conn->query("
    SELECT COUNT(*) AS total 
    FROM deliveries 
    WHERE rider_id = $rider_id 
      AND status = 'Delivered' 
      AND DATE(delivered_at) = CURDATE()
")->fetch_assoc()['total'];

// Delivered this week
$deliveredWeek = $conn->query("
    SELECT COUNT(*) AS total
    FROM deliveries
    WHERE rider_id = $rider_id
      AND status = 'Delivered'
      AND YEARWEEK(delivered_at, 1) = YEARWEEK(CURDATE(), 1)
")->fetch_assoc()['total'];

// Delivered this month
$deliveredMonth = $conn->query("
    SELECT COUNT(*) AS total
    FROM deliveries
    WHERE rider_id = $rider_id
      AND status = 'Delivered'
      AND MONTH(delivered_at) = MONTH(CURDATE())
      AND YEAR(delivered_at) = YEAR(CURDATE())
")->fetch_assoc()['total'];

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

 <div class="row">

    <!-- Total Deliveries -->
    <div class="col-lg-4 col-12">
        <div class="small-box bg-primary">
            <div class="inner">
                <h3><?php echo $total; ?></h3>
                <p>Total Deliveries</p>
            </div>
            <div class="icon">
                <i class="fas fa-box"></i>
            </div>
        </div>
    </div>

    <!-- Shipped -->
    <div class="col-lg-4 col-12">
        <div class="small-box bg-warning">
            <div class="inner">
                <h3><?php echo $shipped; ?></h3>
                <p>Pending (Assigned)</p>
            </div>
            <div class="icon">
                <i class="fas fa-truck-loading"></i>
            </div>
        </div>
    </div>

    <!-- Delivered -->
    <div class="col-lg-4 col-12">
        <div class="small-box bg-success">
            <div class="inner">
                <h3><?php echo $delivered; ?></h3>
                <p>Delivered</p>
            </div>
            <div class="icon">
                <i class="fas fa-check-circle"></i>
            </div>
        </div>
    </div>

</div>
<div class="row mt-4">

    <!-- Delivered Today -->
    <div class="col-lg-4 col-12">
        <div class="small-box bg-info">
            <div class="inner">
                <h3><?= $deliveredToday ?></h3>
                <p>Delivered Today</p>
            </div>
            <div class="icon">
                <i class="fas fa-calendar-day"></i>
            </div>
        </div>
    </div>

    <!-- Delivered This Week -->
    <div class="col-lg-4 col-12">
        <div class="small-box bg-secondary">
            <div class="inner">
                <h3><?= $deliveredWeek ?></h3>
                <p>Delivered This Week</p>
            </div>
            <div class="icon">
                <i class="fas fa-calendar-week"></i>
            </div>
        </div>
    </div>

    <!-- Delivered This Month -->
    <div class="col-lg-4 col-12">
        <div class="small-box bg-purple">
            <div class="inner">
                <h3><?= $deliveredMonth ?></h3>
                <p>Delivered This Month</p>
            </div>
            <div class="icon">
                <i class="fas fa-calendar-alt"></i>
            </div>
        </div>
    </div>

</div>


<!-- Latest Deliveries Table -->
<div class="card mt-4">
    <div class="card-header">
        <h5 class="mb-0">Recent</h5>
    </div>
    <div class="card-body p-0">
        <table class="table table-striped mb-0">
            <thead>
                <tr>
                    <th>Delivery ID</th>
                    <th>Order ID</th>
                    <th>Status</th>
                    <th>Delivered At</th>
                    <th>Created At</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($d = $latest->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $d['delivery_id']; ?></td>
                    <td><?php echo $d['order_id']; ?></td>
                    <td>
                        <?php if ($d['status'] == "Shipped"): ?>
                            <span class="badge bg-warning">Assigned</span>
                        <?php else: ?>
                            <span class="badge bg-success">Delivered</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo $d['delivered_at'] ?: '-'; ?></td>
                    <td><?php echo $d['created_at']; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>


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
