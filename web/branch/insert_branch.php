<?php
session_start();
include_once __DIR__ . '/../../connect.php';

// Prevent customers and employees from accessing this page
if (isset($_SESSION['user_type'])) {
    if ($_SESSION['user_type'] === 'customer') {
        header("Location: /eltwins_agrivet/customer_dashboard.php");
        exit();
    } elseif ($_SESSION['user_type'] === 'employee') {
        header("Location: /eltwins_agrivet/dashboard.php");
        exit();
    }
}
$success = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = $_POST['branch_name'];
  $location = $_POST['location'];
  $status = $_POST['status'];
  $created_by = $_SESSION['user_id'] ?? null;

  // Check if branch name already exists
  $check_stmt = $conn->prepare("SELECT * FROM branches WHERE name = ?");
  $check_stmt->bind_param("s", $name);
  $check_stmt->execute();
  $check_result = $check_stmt->get_result();

  if ($check_result->num_rows > 0) {
    echo "<script>
      alert('Branch name already exists.');
      window.location.href = 'branch.php';
    </script>";
    exit();
  }

  // Insert new branch
  $stmt = $conn->prepare("INSERT INTO branches (name, location, status, created_at, created_by) VALUES (?, ?, ?, NOW(), ?)");
  $stmt->bind_param("sssi", $name, $location, $status, $created_by);

  if ($stmt->execute()) {
    $_SESSION['success'] = "Branch added successfully!";
    header("Location:  branch.php");
    exit();
} else {
    $_SESSION['error'] = "Insert failed: " . $stmt->error;
    header("Location: branch.php");
    exit();
}
}

// Load all branches for listing
$query = "
  SELECT 
    b.*,
    u1.username AS created_by_name,
    u2.username AS updated_by_name
  FROM branches b
  LEFT JOIN users u1 ON b.created_by = u1.user_id
  LEFT JOIN users u2 ON b.updated_by = u2.user_id
";
$result = mysqli_query($conn, $query);
?>


<!DOCTYPE html>
<!--
This is a starter template page. Use this page to start your new project from
scratch. This page gets rid of all links and provides the needed markup only.
-->
<html lang="en">
<?php require_once(__DIR__ . '/../../head.php'); ?>
<body class="hold-transition sidebar-mini">
  <div class="wrapper">
<?php require_once(__DIR__ . '/../../sidebar.php'); ?>
<?php require_once(__DIR__ . '/../../nav.php'); ?>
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
                 <div class="card-header text-white" 
     style="background: linear-gradient(135deg, #2c3e50, #34495e);">
  <h3 class="card-title mb-0">Add Branch</h3>
</div>

                  <!-- /.card-header -->
                  <!-- form start -->

                  <form method="POST" action="">
  <div class="card-body">
    <?php if ($success): ?>
      <div class="alert alert-success"><?= $success; ?></div>
    <?php elseif ($error): ?>
      <div class="alert alert-danger"><?= $error; ?></div>
    <?php endif; ?>

    <div class="form-group">
      <label for="branch_name">Branch Name</label>
      <input type="text" name="branch_name" class="form-control" id="branch_name" required>
    </div>

    <div class="form-group">
      <label for="location">Location</label>
      <input type="text" name="location" class="form-control" id="location" required>
    </div>

    <div class="form-group">
      <label for="status">Status</label>
      <select name="status" class="form-control" id="status" required>
        <option value="">-- Select Status --</option>
        <option value="Active">Active</option>
        <option value="Inactive">Inactive</option>
      </select>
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
                    <h3 class="card-title">Branch</h3>
                  </div>
                  <!-- /.card-header -->
                  <div class="card-body">
                           <?php include_once('branch_table.php'); ?>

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

<?php require_once(__DIR__ . '/../../head.php'); ?>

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
