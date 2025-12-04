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
$editing = false;
$edit_data = [];

if (isset($_GET['branch_id'])) {
  $editing = true;
  $branch_id = intval($_GET['branch_id']);
  $edit_query = mysqli_query($conn, "SELECT * FROM branches WHERE branch_id = $branch_id");
  if ($edit_query && mysqli_num_rows($edit_query) > 0) {
    $edit_data = mysqli_fetch_assoc($edit_query);
  } else {
    $editing = false;
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = $_POST['branch_name'];
  $location = $_POST['location'];
  $status = $_POST['status'];
  $user_id = $_SESSION['user_id'] ?? null;

  if (isset($_POST['branch_id'])) {
    // UPDATE BRANCH
    $branch_id = intval($_POST['branch_id']);
    $stmt = $conn->prepare("UPDATE branches SET name=?, location=?, status=?, updated_at=NOW(), updated_by=? WHERE branch_id=?");
    $stmt->bind_param("sssii", $name, $location, $status, $user_id, $branch_id);

   if ($stmt->execute()) {
    $_SESSION['success'] = "Branch updated successfully!";
    header("Location: branch.php");
    exit();
} else {
    $_SESSION['error'] = "Update failed: " . $stmt->error;
    header("Location: branch.php");
    exit();
}
  } else {
    // INSERT BRANCH
    $stmt = $conn->prepare("INSERT INTO branches (name, location, status, created_at, created_by) VALUES (?, ?, ?, NOW(), ?)");
    $stmt->bind_param("sssi", $name, $location, $status, $user_id);

    if ($stmt->execute()) {
      echo "<script>alert('Branch added successfully!'); window.location.href = 'branch.php';</script>";
      exit();
    } else {
      echo "<script>alert('Insert failed: " . addslashes($stmt->error) . "'); window.location.href = 'branch.php';</script>";
      exit();
    }
  }
}

// Load all branches for table display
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
<html lang="en">
<?php require_once(__DIR__ . '/../../head.php'); ?>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
<?php require_once(__DIR__ . '/../../sidebar.php'); ?> 
<?php require_once(__DIR__ . '/../../nav.php'); ?>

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
                <div class="card-header text-white" 
     style="background: linear-gradient(135deg, #2c3e50, #34495e);">
  <h3 class="card-title mb-0">
    <?= $editing ? 'Update Branch' : 'Add Branch' ?>
  </h3>
</div>

               <form method="POST" action="">
  <div class="card-body">
    <?php if ($editing): ?>
      <input type="hidden" name="branch_id" value="<?= $edit_data['branch_id'] ?>">
    <?php endif; ?>

    <div class="form-group">
      <label for="name">Branch Name</label>
      <input type="text" name="branch_name" class="form-control" id="name"
             value="<?= $editing ? htmlspecialchars($edit_data['name']) : '' ?>" required>
    </div>

    <div class="form-group">
      <label for="location">Location</label>
      <input type="text" name="location" class="form-control" id="location"
             value="<?= $editing ? htmlspecialchars($edit_data['location']) : '' ?>" required>
    </div>

    <div class="form-group">
      <label for="status">Status</label>
      <select name="status" class="form-control" id="status" required>
        <option value="Active" <?= $editing && $edit_data['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
        <option value="Inactive" <?= $editing && $edit_data['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
      </select>
    </div>
  </div>

  <div class="card-footer">
    <button type="submit" class="btn btn-success"><?= $editing ? 'Update Branch' : 'Add Branch' ?></button>
  </div>
</form>

              </div>
            </div>

            <div class="col-lg-8">
              <div class="card">
                <div class="card-header">
                  <h3 class="card-title">Branch</h3>
                </div>
                <div class="card-body">
               <?php include_once('branch_table.php'); ?>

                </div>
              </div>
            </div>

          </div>
        </div>
      </div>
    </div>
  </div>

<?php require_once(__DIR__ . '/../../footer.php'); ?>
</div>


</body>
</html>
