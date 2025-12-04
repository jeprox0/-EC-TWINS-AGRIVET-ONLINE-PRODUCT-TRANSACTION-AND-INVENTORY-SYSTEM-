<?php
session_start();
include_once "connect.php";

// Ensure the user is logged in
if (!isset($_SESSION['username'])) {
  header("Location: index.php");
  exit();
}

// Prevent customers from accessing this page
if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'customer') {
  header("Location: customer_dashboard.php"); // or just: exit();
  exit();
}

// Get user data from session
$user_id = $_SESSION['user_id'] ?? null;
$user_type = $_SESSION['user_type'] ?? '';

// SQL to fetch cash flow entries with creator/updater names
$query = "
SELECT 
  cf.cf_id,
  cf.expense,
  cf.purchased_date,
  cf.supplier,
  cf.created_at,
  cf.updated_at,
  u1.username AS created_by_name,
  u2.username AS updated_by_name
FROM 
  cash_flow cf
LEFT JOIN users u1 ON cf.created_by = u1.user_id
LEFT JOIN users u2 ON cf.updated_by = u2.user_id
";

$result = mysqli_query($conn, $query);
?>


<!DOCTYPE html>
<html lang="en">
<?php require_once('head.php'); ?>
<body class="hold-transition sidebar-mini">
  <div class="wrapper">
    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
  <script>
    alert("Cash flow successfully deleted.");
  </script>
<?php endif; ?>

    <?php require_once('nav.php'); ?>
    <?php require_once('sidebar.php'); ?>

    <div class="content-wrapper">
      <div class="content-header">
        <div class="container-fluid">
          <div class="row mb-2">
            <div class="col-sm-6">
              <h1 class="m-0">Cash Flow</h1>
            </div>
          </div>
        </div>
      </div>

      <div class="content">
        <div class="container-fluid">
          <a href="insert_cashflow.php" class="btn btn-success mb-3">+ Record Cash Flow</a>

          <div class="col-lg-12">
            <div class="card">
              <div class="card-header">
                <h3 class="card-title">Records</h3>
              </div>
              <div class="card-body">
                <table id="user-table" class="table table-bordered table-striped">
  <thead>
    <tr>
      <th>Expense</th>
      <th>Purchased Date</th>
      <th>Supplier</th>
      <th>Created At</th>
      <th>Created By</th>
      <th>Updated At</th>
      <th>Updated By</th>
      <th>Action</th>
    </tr>
  </thead>
  <tbody>
    <?php if ($result && mysqli_num_rows($result) > 0): ?>
      <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr>
          <td><?= htmlspecialchars(number_format($row['expense'], 2)) ?></td>
          <td><?= date('F j, Y', strtotime($row['purchased_date'])) ?></td>

          <td><?= htmlspecialchars($row['supplier']) ?></td>
          <td><?= $row['created_at'] ?></td>
          <td><?= $row['created_by_name'] ?? 'N/A' ?></td>
          <td><?= $row['updated_at'] ?></td>
          <td><?= $row['updated_by_name'] ?? 'N/A' ?></td>
          <td>
            <a href='update_cashflow.php?cf_id=<?= $row['cf_id'] ?>' class='btn btn-primary btn-sm'>Update</a>
            <a href='delete_cashflow.php?cf_id=<?= $row['cf_id'] ?>' class='btn btn-danger btn-sm' onclick="return confirm('Are you sure?')">Delete</a>
          </td>
        </tr>
      <?php endwhile; ?>
    <?php else: ?>
      <tr><td colspan="8">No cash flow records found.</td></tr>
    <?php endif; ?>
  </tbody>
</table>

              </div>
            </div>
          </div>

        </div>
      </div>
    </div>

    <?php require_once('footer.php'); ?>
  </div>

  <!-- REQUIRED SCRIPTS -->
  <script src="plugins/jquery/jquery.min.js"></script>
  <script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="dist/js/adminlte.min.js"></script>
  <script src="plugins/datatables/jquery.dataTables.min.js"></script>
  <script src="plugins/datatables-bs4/js/dataTables.bootstrap4.min.js"></script>
  <script src="plugins/datatables-responsive/js/dataTables.responsive.min.js"></script>
  <script src="plugins/datatables-buttons/js/dataTables.buttons.min.js"></script>
  <script src="plugins/datatables-buttons/js/buttons.bootstrap4.min.js"></script>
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
