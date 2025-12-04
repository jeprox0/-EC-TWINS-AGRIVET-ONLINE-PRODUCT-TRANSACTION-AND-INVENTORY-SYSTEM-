<?php
session_start();
include_once "connect.php";
// Restrict access to non-customers only
if (!isset($_SESSION['username']) || (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'customer')) {
  header("Location: index.php");
  exit();
}
$success = "";
$error = "";
$editing = false;
$edit_data = [];

if (isset($_GET['cf_id'])) {
  $editing = true;
  $cf_id = intval($_GET['cf_id']);
  $edit_query = mysqli_query($conn, "SELECT * FROM cash_flow WHERE cf_id = $cf_id");
  if ($edit_query && mysqli_num_rows($edit_query) > 0) {
    $edit_data = mysqli_fetch_assoc($edit_query);
  } else {
    $editing = false;
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $expense = $_POST['expense'];
  $purchased_date = $_POST['purchased_date'];
  $supplier = $_POST['supplier'];
  $user_id = $_SESSION['user_id'] ?? null;

  if (isset($_POST['cf_id'])) {
    // UPDATE existing record
    $cf_id = intval($_POST['cf_id']);
    $stmt = $conn->prepare("UPDATE cash_flow SET expense = ?, purchased_date = ?, supplier = ?, updated_at = NOW(), updated_by = ? WHERE cf_id = ?");
    $stmt->bind_param("dssii", $expense, $purchased_date, $supplier, $user_id, $cf_id);

    if ($stmt->execute()) {
      echo "<script>alert('Cash flow record updated successfully!'); window.location.href = 'cash_flow.php';</script>";
      exit();
    } else {
      echo "<script>alert('Update failed: " . addslashes($stmt->error) . "'); window.location.href = 'cash_flow.php';</script>";
      exit();
    }
  } else {
    // INSERT new record
    $stmt = $conn->prepare("INSERT INTO cash_flow (expense, purchased_date, supplier, created_at, created_by) VALUES (?, ?, ?, NOW(), ?)");
    $stmt->bind_param("dssi", $expense, $purchased_date, $supplier, $user_id);

    if ($stmt->execute()) {
      echo "<script>alert('Cash flow record added successfully!'); window.location.href = 'cash_flow.php';</script>";
      exit();
    } else {
      echo "<script>alert('Insert failed: " . addslashes($stmt->error) . "'); window.location.href = 'cash_flow.php';</script>";
      exit();
    }
  }
}

// Fetch all records
$query = "
  SELECT 
    c.*,
    u1.username AS created_by_name,
    u2.username AS updated_by_name
  FROM cash_flow c
  LEFT JOIN users u1 ON c.created_by = u1.user_id
  LEFT JOIN users u2 ON c.updated_by = u2.user_id
";
$result = mysqli_query($conn, $query);
?>


<!DOCTYPE html>
<html lang="en">
<?php require_once('head.php'); ?>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
  <?php require_once('sidebar.php'); ?>
  <?php require_once('nav.php'); ?>

  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6"></div>
          <div class="col-sm-6"></div>
        </div>
      </div>
    </div>

    <div class="content">
      <div class="container-fluid">
        <div class="col-12">
          <div class="row">
            <div class="col-lg-4">
              <div class="card card-primary">
                <div class="card-header">
                  <h3 class="card-title"><?= $editing ? 'Update Cash flow' : 'Add Cash flow' ?></h3>
                </div>
                <form method="POST" action="">
  <div class="card-body">
    <?php if ($editing): ?>
      <input type="hidden" name="cf_id" value="<?= $edit_data['cf_id'] ?>">
    <?php endif; ?>

    <div class="form-group">
      <label for="expense">Expense Amount (₱)</label>
      <input type="number" name="expense" step="0.01" class="form-control" id="expense"
        value="<?= $editing ? htmlspecialchars($edit_data['expense']) : '' ?>" required>
    </div>

    <div class="form-group">
  <label for="purchased_date">Purchased Date</label>
  <input type="date" name="purchased_date" class="form-control"
  value="<?= $editing ? date('Y-m-d', strtotime($edit_data['purchased_date'])) : '' ?>">

</div>

    <div class="form-group">
      <label for="supplier">Supplier</label>
      <input type="text" name="supplier" class="form-control" id="supplier"
        value="<?= $editing ? htmlspecialchars($edit_data['supplier']) : '' ?>" required>
    </div>
  </div>

  <div class="card-footer">
    <button type="submit" class="btn btn-success"><?= $editing ? 'Update' : 'Submit' ?></button>
  </div>
</form>

              </div>
            </div>

            <div class="col-lg-8">
              <div class="card">
                <div class="card-header">
                  <h3 class="card-title">Cash flow</h3>
                </div>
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
          <td><?= $row['created_at'] ?></td>
          <td><?= $row['created_by_name'] ?? 'N/A' ?></td>
          <td><?= $row['updated_at'] ?></td>
          <td><?= $row['updated_by_name'] ?? 'N/A' ?></td>
          <td>
            <a href='cash_flow.php?cf_id=<?= $row['cf_id'] ?>' class='btn btn-primary btn-sm'>Update</a>
            <a href='delete_cashflow.php?cf_id=<?= $row['cf_id'] ?>' class='btn btn-danger btn-sm' onclick="return confirm('Are you sure?')">Delete</a>
          </td>
        </tr>
      <?php endwhile; ?>
    <?php else: ?>
      <tr><td colspan="8">No records found.</td></tr>
    <?php endif; ?>
  </tbody>
</table>

                </div>
              </div>
            </div>

          </div>
        </div>
      </div>
    </div>
</div>
    <?php require_once('footer.php'); ?>
</div>

<script src="plugins/jquery/jquery.min.js"></script>
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="dist/js/adminlte.min.js"></script>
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
