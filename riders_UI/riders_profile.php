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

// Fetch current rider info
$sql = "SELECT first_name, last_name, username FROM riders WHERE rider_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $rider_id);
$stmt->execute();
$result = $stmt->get_result();
$rider = $result->fetch_assoc();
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
                <h1 class="h3 mb-3">Profile</h1>
            </div>
        </div>

        <div class="content">
            <div class="container-fluid">
<div class="container mt-4" style="max-width: 500px;">
  <h3>Update Profile</h3>
  <form action="update_rider.php" method="POST">
    <input type="hidden" name="rider_id" value="<?= htmlspecialchars($rider_id) ?>">

    <div class="mb-3">
      <label for="first_name" class="form-label">First Name</label>
      <input type="text" class="form-control" id="first_name" name="first_name" 
             value="<?= htmlspecialchars($rider['first_name']) ?>" required>
    </div>

    <div class="mb-3">
      <label for="last_name" class="form-label">Last Name</label>
      <input type="text" class="form-control" id="last_name" name="last_name" 
             value="<?= htmlspecialchars($rider['last_name']) ?>" required>
    </div>

    <div class="mb-3">
      <label for="password" class="form-label">New Password (leave blank to keep current)</label>
      <input type="password" class="form-control" id="password" name="password">
    </div>

    <button type="submit" class="btn btn-primary">Update Profile</button>
  </form>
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
