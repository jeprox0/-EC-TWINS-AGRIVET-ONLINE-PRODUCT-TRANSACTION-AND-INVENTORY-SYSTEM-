<?php
session_start();
include_once __DIR__ . '/../../connect.php';

// Ensure the user is logged in
if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

// Prevent customers from accessing this page
if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'customer') {
    header("Location: /eltwins_agrivet/customer_dashboard.php");
    exit();
}

// Get user data from session
$user_id = $_SESSION['user_id'] ?? null;
$user_type = $_SESSION['user_type'] ?? '';

/// ✅ Query for inventory_log table (adjusted to include transaction fields)
$query = "
SELECT 
    l.log_id,
    l.inventory_id,
    p.name AS product_name,
    p.unit_type,
    b.name AS branch_name,
    l.quantity,                  -- ✅ remaining quantity after update
    l.transaction_qty,           -- ✅ number of items moved
    l.transaction_type,          -- ✅ STOCK-IN / STOCK-OUT / ADJUSTMENT
    l.action_timestamp,
    u.username AS action_by_name
FROM 
    inventory_log l
LEFT JOIN inventory i ON l.inventory_id = i.inventory_id
LEFT JOIN branches b ON i.branch_id = b.branch_id
LEFT JOIN products p ON i.product_id = p.product_id
LEFT JOIN users u ON l.action_by = u.user_id
ORDER BY l.action_timestamp DESC
";
    




$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
  <?php require_once(__DIR__ . '/../../head.php'); ?>
  <title>Inventory Log</title>
<body class="hold-transition sidebar-mini">
  <div class="wrapper">
    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
  <script>
    alert("Inventory successfully deleted.");
  </script>
<?php endif; ?>

  <?php require_once(__DIR__ . '/../../nav.php'); ?>
  <?php require_once(__DIR__ . '/../../sidebar.php'); ?>

    <div class="content-wrapper">
      <div class="content-header">
        <div class="container-fluid">
          <div class="row mb-2">
            <div class="col-sm-6">
              <h1 class="m-0">Inventory Log</h1>
            </div>
          </div>
        </div>
      </div>

      <div class="content">
        <div class="container-fluid">
          

          <div class="col-lg-12">
            <div class="card">
              <div class="card-header">
                <h3 class="card-title">Inventory</h3>
              </div>
              <div class="card-body">
                <table id="user-table" class="table table-bordered table-striped">
  <thead class="thead-dark">
    <tr>
      <th>Inventory ID</th>
      <th>Branch</th>
      <th>Transaction Type</th>
      <th>Transaction Qty</th>
      <th>Prior Qty</th> <!-- ✅ New Column -->
      <th>Product</th>
      <th>Unit Type</th>
      <th>Total Units Available</th>
      <th>Date/Time</th>
      <th>Action By</th>
    </tr>
  </thead>
  <tbody>
    <?php if ($result && mysqli_num_rows($result) > 0): ?>
      <?php while ($row = mysqli_fetch_assoc($result)): ?>

        <?php
          // Prepare data
          $transactionType = strtolower(trim($row['transaction_type']));
          $transactionQty = (float)$row['transaction_qty'];
          $totalQty = (float)$row['quantity'];
          $oldQty = 0;

          // Determine old quantity
          if ($transactionType === 'stock-in') {
              $oldQty = 0;
          } elseif ($transactionType === 'adjustment') {
              if ($transactionQty >= 0) {
                  $oldQty = $totalQty - $transactionQty;
              } else {
                  $oldQty = $totalQty + abs($transactionQty);
              }
          } elseif ($transactionType === 'stock-out') {
              $oldQty = $totalQty + abs($transactionQty);
          }
        ?>

        <tr>

          <td><?= htmlspecialchars($row['inventory_id']) ?></td>
          <td><?= htmlspecialchars($row['branch_name']) ?></td>
          <td><?= htmlspecialchars($row['transaction_type']) ?></td>
          <td><?= htmlspecialchars($row['transaction_qty']) ?></td>
          <td><?= number_format($oldQty, 0) ?></td> <!-- ✅ Old Quantity -->

          <td><?= htmlspecialchars($row['product_name']) ?></td>
          <td><?= htmlspecialchars($row['unit_type']) ?></td>
          <td><?= htmlspecialchars($row['quantity']) ?></td>
          <td><?= date('Y-m-d H:i:s', strtotime($row['action_timestamp'])) ?></td>
          <td><?= htmlspecialchars($row['action_by_name']) ?></td>
        </tr>

      <?php endwhile; ?>
    <?php else: ?>
      <tr><td colspan="11" class="text-center">No log records found.</td></tr>
    <?php endif; ?>
  </tbody>
</table>


              </div>
            </div>
          </div>

        </div>
      </div>
    </div>

  <?php require_once(__DIR__ . '/../../footer.php'); ?>
  </div>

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


  <script>
    $(function () {
      $("#user-table").DataTable({
        "responsive": true,
        "lengthChange": false,
        "autoWidth": false,
        "buttons": ["csv", "excel", "pdf", "print", "colvis"]
      }).buttons().container().appendTo('#user-table_wrapper .col-md-6:eq(0)');
    });
  </script>
</body>
</html>