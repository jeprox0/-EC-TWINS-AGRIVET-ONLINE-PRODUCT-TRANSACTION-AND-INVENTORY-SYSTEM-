<?php
session_start();
include_once "connect.php";
// Restrict access to non-customers only
if (!isset($_SESSION['username']) || (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'customer')) {
  header("Location: customer_dashboard.php");
  exit();
}
$success = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $expense = $_POST['expense'];
  $purchased_date = $_POST['purchased_date'];
  $supplier = $_POST['supplier'];
  $created_by = $_SESSION['user_id'] ?? null;

  // Optional: Check for duplicate entry (e.g., same supplier and date)
  $check_stmt = $conn->prepare("SELECT * FROM cash_flow WHERE supplier = ? AND purchased_date = ?");
  $check_stmt->bind_param("ss", $supplier, $purchased_date);
  $check_stmt->execute();
  $check_result = $check_stmt->get_result();

  if ($check_result->num_rows > 0) {
    echo "<script>
      alert('A cash flow record for this supplier and date already exists.');
      window.location.href = 'cash_flow.php';
    </script>";
    exit();
  }

  // Insert into cash_flow table
  $stmt = $conn->prepare("INSERT INTO cash_flow (expense, purchased_date, supplier, created_at, created_by) VALUES (?, ?, ?, NOW(), ?)");
  $stmt->bind_param("sssi", $expense, $purchased_date, $supplier, $created_by);

  if ($stmt->execute()) {
    echo "<script>
      alert('Cash flow entry added successfully!');
      window.location.href = 'cash_flow.php';
    </script>";
    exit();
  } else {
    echo "<script>
      alert('Insert failed: " . addslashes($stmt->error) . "');
      window.location.href = 'cash_flow.php';
    </script>";
    exit();
  }
}

// Load all cash_flow entries for listing
$query = "
  SELECT 
    cf.*,
    u1.username AS created_by_name,
    u2.username AS updated_by_name
  FROM cash_flow cf
  LEFT JOIN users u1 ON cf.created_by = u1.user_id
  LEFT JOIN users u2 ON cf.updated_by = u2.user_id
";
$result = mysqli_query($conn, $query);
?>


<!DOCTYPE html>
<!--
This is a starter template page. Use this page to start your new project from
scratch. This page gets rid of all links and provides the needed markup only.
-->
<html lang="en">
<?php require_once ('head.php');?>
<body class="hold-transition sidebar-mini">
  <div class="wrapper">
    <?php require_once ('sidebar.php');?>
    <?php require_once ('nav.php');?>

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
      <!-- Content Header (Page header) -->
      <div class="content-header">
        <div class="container-fluid">
          <div class="row mb-2">
            <div class="col-sm-6">
             
            </div><!-- /.col -->
            <div class="col-sm-6">
              
            </div><!-- /.col -->
          </div><!-- /.row -->
        </div><!-- /.container-fluid -->
      </div>
      <!-- Main content -->
      <div class="content">
        <div class="container-fluid">
          <div class="col-12">
            <div class="row">
              <div class="col-lg-4">
                <div class="card card-primary">
                  <div class="card-header">
                    <h3 class="card-title">Record Cash Flow </h3>
                  </div>
                  <!-- /.card-header -->
                  <!-- form start -->

                    <form method="POST" action="">
  <div class="card-body">
    <?php if ($success): ?>
      <div class="alert alert-success"><?php echo $success; ?></div>
    <?php elseif ($error): ?>
      <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <div class="form-group">
      <label for="expense">Expense (₱)</label>
      <input type="number" step="0.01" name="expense" class="form-control" id="expense" required>
    </div>

    <div class="form-group">
      <label for="purchased_date">Purchased Date</label>
      <input type="date" name="purchased_date" class="form-control" id="purchased_date" required>
    </div>

    <div class="form-group">
      <label for="supplier">Supplier</label>
      <input type="text" name="supplier" class="form-control" id="supplier" required>
    </div>
  </div>

  <div class="card-footer">
    <button type="submit" class="btn btn-success">Submit</button>
  </div>
</form>

                </div>
                <!-- /.card -->
              </div>
              <div class="col-lg-8">
                <div class="card">
                  <div class="card-header">
                    <h3 class="card-title">Cash flow</h3>
                  </div>
                  <!-- /.card-header -->
                  <div class="card-body">
                   <table id="user-table" class="table table-bordered table-striped">
  <thead>
    <tr>
      <th>Expense (₱)</th>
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
          <td><?= htmlspecialchars($row['created_at']) ?></td>
          <td><?= htmlspecialchars($row['created_by_name'] ?? 'N/A') ?></td>
         <td><?= htmlspecialchars($row['updated_at'] ?? '') ?></td>

          <td><?= htmlspecialchars($row['updated_by_name'] ?? 'N/A') ?></td>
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
                  <!-- /.card-body -->
                </div>
                <!-- /.card -->
              </div>
              <!-- /.col -->
            </div>
          </div>
          <!-- /.row -->
        </div><!-- /.container-fluid -->
      </div>
      <!-- /.content -->
    </div>
    <!-- /.content-wrapper -->

    <?php require_once ('footer.php');?>

  </div>
  <!-- ./wrapper -->

  <!-- REQUIRED SCRIPTS -->

  <!-- jQuery -->
  <script src="plugins/jquery/jquery.min.js"></script>
  <!-- Bootstrap 4 -->
  <script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
  <!-- AdminLTE App -->
  <script src="dist/js/adminlte.min.js"></script>
  <!-- DataTables  & Plugins -->
  <script src="plugins/datatables/jquery.dataTables.min.js"></script>
  <script src="plugins/datatables-bs4/js/dataTables.bootstrap4.min.js"></script>
  <script src="plugins/datatables-responsive/js/dataTables.responsive.min.js"></script>
  <script src="plugins/datatables-responsive/js/responsive.bootstrap4.min.js"></script>
  <script src="plugins/datatables-buttons/js/dataTables.buttons.min.js"></script>
  <script src="plugins/datatables-buttons/js/buttons.bootstrap4.min.js"></script>
  <script src="plugins/jszip/jszip.min.js"></script>
  <script src="plugins/pdfmake/pdfmake.min.js"></script>
  <script src="plugins/pdfmake/vfs_fonts.js"></script>
  <script src="plugins/datatables-buttons/js/buttons.html5.min.js"></script>
  <script src="plugins/datatables-buttons/js/buttons.print.min.js"></script>
  <script src="plugins/datatables-buttons/js/buttons.colVis.min.js"></script>
  <!-- Page specific script -->
  <script>
    $(function () {
      $("#user-table").DataTable({
        "responsive": true, "lengthChange": false, "autoWidth": false,
        "buttons": ["csv", "excel", "pdf", "print", "colvis"]
      }).buttons().container().appendTo('#user-table_wrapper .col-md-6:eq(0)');
    });
  </script>
</body>
</html>
