<?php
session_start();
include_once __DIR__ . '/../../connect.php';

// Restrict access to non-customers only
if (!isset($_SESSION['username']) || (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'customer')) {
  header("Location: /eltwins_agrivet/customer_dashboard.php");
  exit();
}

$success = "";
$error = "";
$editing = false;
$edit_data = [];

// Edit mode: fetch rider data if rider_id is provided
if (isset($_GET['rider_id'])) {
  $editing = true;
  $rider_id = intval($_GET['rider_id']);
  $edit_query = mysqli_query($conn, "SELECT * FROM riders WHERE rider_id = $rider_id");
  if ($edit_query && mysqli_num_rows($edit_query) > 0) {
    $edit_data = mysqli_fetch_assoc($edit_query);
  } else {
    $editing = false;
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $first_name = $_POST['first_name'];
  $last_name  = $_POST['last_name'];
  $phone      = $_POST['phone'];
  $branch_id  = intval($_POST['branch_id']);
  $status     = $_POST['status'];
  $user_id    = $_SESSION['user_id'] ?? null;

  if (isset($_POST['rider_id'])) {
    // UPDATE RIDER
    $rider_id = intval($_POST['rider_id']);
    $stmt = $conn->prepare("
  UPDATE riders 
  SET first_name=?, last_name=?, phone=?, branch_id=?, status=?, updated_at=NOW()
  WHERE rider_id=?
");
$stmt->bind_param("sssisi", $first_name, $last_name, $phone, $branch_id, $status, $rider_id);

if ($stmt->execute()) {
    $_SESSION['success'] = "Courier updated successfully!";
    header("Location: rider.php");
    exit();
} else {
    $_SESSION['error'] = "Update failed: " . $stmt->error;
    header("Location: rider.php");
    exit();
}
  } else {
    // INSERT RIDER
    $stmt = $conn->prepare("
      INSERT INTO riders (first_name, last_name, phone, branch_id, status, created_at, created_by)
      VALUES (?, ?, ?, ?, ?, NOW(), ?)
    ");
    $stmt->bind_param("sssisi", $first_name, $last_name, $phone, $branch_id, $status, $user_id);

    if ($stmt->execute()) {
      echo "<script>alert('Rider added successfully!'); window.location.href = 'rider.php';</script>";
      exit();
    } else {
      echo "<script>alert('Insert failed: " . addslashes($stmt->error) . "'); window.location.href = 'rider.php';</script>";
      exit();
    }
  }
}

// Load all riders for table display
$query = "
  SELECT 
    r.*,
    b.name AS branch_name
  FROM riders r
  LEFT JOIN branches b ON r.branch_id = b.branch_id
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
    <?= $editing ? 'Update Courier' : 'Add Courier' ?>
  </h3>
</div>

               <form method="POST" action="">
  <div class="card-body">
    <?php if ($editing): ?>
      <input type="hidden" name="rider_id" value="<?= $edit_data['rider_id'] ?>">
    <?php endif; ?>

    <!-- First Name -->
    <div class="form-group">
      <label for="first_name">First Name</label>
      <input type="text" name="first_name" class="form-control" id="first_name"
             value="<?= $editing ? htmlspecialchars($edit_data['first_name']) : '' ?>" required>
    </div>

    <!-- Last Name -->
    <div class="form-group">
      <label for="last_name">Last Name</label>
      <input type="text" name="last_name" class="form-control" id="last_name"
             value="<?= $editing ? htmlspecialchars($edit_data['last_name']) : '' ?>" required>
    </div>

    <!-- Phone -->
    <div class="form-group">
      <label for="phone">Phone</label>
      <input type="text" name="phone" class="form-control" id="phone"
             value="<?= $editing ? htmlspecialchars($edit_data['phone']) : '' ?>" required>
    </div>

    <!-- Branch -->
    <div class="form-group">
      <label for="branch_id">Branch</label>
      <select name="branch_id" id="branch_id" class="form-control" required>
        <option value="">-- Select Branch --</option>
        <?php
        $branchQuery = mysqli_query($conn, "SELECT branch_id, name FROM branches ORDER BY name ASC");
        while ($branch = mysqli_fetch_assoc($branchQuery)):
        ?>
          <option value="<?= $branch['branch_id'] ?>"
            <?= $editing && $edit_data['branch_id'] == $branch['branch_id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($branch['name']) ?>
          </option>
        <?php endwhile; ?>
      </select>
    </div>

    <!-- Status -->
    <div class="form-group">
      <label for="status">Status</label>
      <select name="status" class="form-control" id="status" required>
        <option value="Active" <?= $editing && $edit_data['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
        <option value="Inactive" <?= $editing && $edit_data['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
        <option value="On Delivery" <?= $editing && $edit_data['status'] === 'On Delivery' ? 'selected' : '' ?>>On Delivery</option>
        <option value="Unavailable" <?= $editing && $edit_data['status'] === 'Unavailable' ? 'selected' : '' ?>>Unavailable</option>
      </select>
    </div>
  </div>

  <div class="card-footer">
    <button type="submit" class="btn btn-success"><?= $editing ? 'Update Rider' : 'Add Rider' ?></button>
  </div>
</form>


              </div>
            </div>

            <div class="col-lg-8">
              <div class="card">
                <div class="card-header">
                  <h3 class="card-title">Riders</h3>
                </div>
                <div class="card-body">
               <?php include_once('rider_table.php'); ?>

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
