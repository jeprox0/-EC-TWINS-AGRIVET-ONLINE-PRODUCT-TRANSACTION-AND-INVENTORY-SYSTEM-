<?php
session_start();

if (!isset($_SESSION['flash'])) {
    $_SESSION['flash'] = [];
}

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

if (isset($_GET['user_id'])) {
  $editing = true;
  $user_id = intval($_GET['user_id']);
  $edit_query = mysqli_query($conn, "SELECT * FROM users WHERE user_id = $user_id");
  if ($edit_query && mysqli_num_rows($edit_query) > 0) {
    $edit_data = mysqli_fetch_assoc($edit_query);
  } else {
    $editing = false;
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username']);
  $password = isset($_POST['password']) && $_POST['password'] !== '' 
                ? password_hash(trim($_POST['password']), PASSWORD_DEFAULT)
                : null; // password optional in update
  $first_name = trim($_POST['first_name']);
  $last_name  = trim($_POST['last_name']);
  $status     = $_POST['status'];
  $address    = trim($_POST['address']);
  $user_type  = $_POST['user_type'];
  $branch_id  = intval($_POST['branch_id']); // ✅ added
  $session_user_id = $_SESSION['user_id'] ?? null;

  if (isset($_POST['user_id'])) {
    // UPDATE existing user
    $user_id = intval($_POST['user_id']);
    
    if ($password) {
      $stmt = $conn->prepare("
        UPDATE users 
        SET username = ?, password = ?, first_name = ?, last_name = ?, status = ?, address = ?, user_type = ?, branch_id = ?, updated_at = NOW(), updated_by = ? 
        WHERE user_id = ?
      ");
      $stmt->bind_param("sssssssiii", $username, $password, $first_name, $last_name, $status, $address, $user_type, $branch_id, $session_user_id, $user_id);
    } else {
      $stmt = $conn->prepare("
        UPDATE users 
        SET username = ?, first_name = ?, last_name = ?, status = ?, address = ?, user_type = ?, branch_id = ?, updated_at = NOW(), updated_by = ? 
        WHERE user_id = ?
      ");
      $stmt->bind_param("ssssssiii", $username, $first_name, $last_name, $status, $address, $user_type, $branch_id, $session_user_id, $user_id);
    }

if ($stmt->execute()) {
    $_SESSION['flash']['success'] = isset($user_id) ? "User updated successfully!" : "User added successfully!";
    header("Location: home.php");
    exit();
} else {
    $_SESSION['flash']['error'] = "Operation failed: " . $stmt->error;
    header("Location: home.php");
    exit();
}

  } else {
    // INSERT new user
    $stmt = $conn->prepare("
      INSERT INTO users (
        username, password, first_name, last_name, status, address, user_type, branch_id, created_at, created_by
      ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)
    ");
    $stmt->bind_param("sssssssii", $username, $password, $first_name, $last_name, $status, $address, $user_type, $branch_id, $session_user_id);

    if ($stmt->execute()) {
      echo "<script>alert('User added successfully!'); window.location.href = 'users.php';</script>";
      exit();
    } else {
      echo "<script>alert('Insert failed: " . addslashes($stmt->error) . "'); window.location.href = 'users.php';</script>";
      exit();
    }
  }
}


// Fetch all users with joins
$query = "
  SELECT 
    u.user_id,
    u.username,
    u.first_name,
    u.last_name,
    u.status,
    u.address,
    u.user_type,
    u.branch_id,
    b.name AS branch_name,         -- ✅ branch name instead of just ID
    u.created_at,
    u.updated_at,
    creator.username AS created_by_name,
    updater.username AS updated_by_name
  FROM users u
  LEFT JOIN branches b ON u.branch_id = b.branch_id   -- ✅ join with branches
  LEFT JOIN users creator ON u.created_by = creator.user_id
  LEFT JOIN users updater ON u.updated_by = updater.user_id
  ORDER BY u.created_at DESC
";

$result = mysqli_query($conn, $query);

// Fetch branches for dropdown
$branches = $conn->query("SELECT branch_id, name FROM branches ORDER BY name ASC");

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
                <h1 class="m-0">Update User</h1>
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
                   
                    <!-- /.card-header -->
                    <!-- form start -->

                <form method="POST" action="" class="shadow-lg border-0 rounded-3 overflow-hidden">

  <!-- Header -->
  <div class="card-header text-white"
       style="background: linear-gradient(135deg, #2c3e50, #34495e);">
    <h5 class="mb-0"><?= $editing ? 'Update User' : 'Add New User' ?></h5>
  </div>

  <!-- Body -->
  <div class="card-body" style="background-color: #f9fafb;">

    <?php if ($editing): ?>
      <input type="hidden" name="user_id" value="<?= $edit_data['user_id'] ?>">
    <?php endif; ?>

    <div class="row g-3">

      <!-- Username -->
      <div class="col-md-6">
        <label for="username" class="form-label fw-semibold">Username</label>
        <input type="text" name="username" id="username" class="form-control border-0 shadow-sm"
               required value="<?= $editing ? htmlspecialchars($edit_data['username']) : '' ?>">
      </div>


      <!-- Password -->
      <div class="col-md-6">
        <label for="password" class="form-label fw-semibold">
          Password <?= $editing ? '(Leave blank to keep current)' : '' ?>
        </label>
        <input type="password" name="password" id="password"
               class="form-control border-0 shadow-sm" <?= $editing ? '' : 'required' ?>>
      </div>

      <!-- First Name -->
      <div class="col-md-6">
        <label for="first_name" class="form-label fw-semibold">First Name</label>
        <input type="text" name="first_name" id="first_name"
               class="form-control border-0 shadow-sm" required
               value="<?= $editing ? htmlspecialchars($edit_data['first_name']) : '' ?>">
      </div>

      <!-- Last Name -->
      <div class="col-md-6">
        <label for="last_name" class="form-label fw-semibold">Last Name</label>
        <input type="text" name="last_name" id="last_name"
               class="form-control border-0 shadow-sm" required
               value="<?= $editing ? htmlspecialchars($edit_data['last_name']) : '' ?>">
      </div>

      <!-- Status -->
      <div class="col-md-6">
        <label for="status" class="form-label fw-semibold">Status</label>
        <select name="status" id="status" class="form-select border-0 shadow-sm" required>
          <option value="">-- Select Status --</option>
          <option value="active" <?= $editing && $edit_data['status'] === 'active' ? 'selected' : '' ?>>Active</option>
          <option value="inactive" <?= $editing && $edit_data['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>
      </div>


      <!-- User Type -->
      <div class="col-md-6">
        <label for="user_type" class="form-label fw-semibold">User Type</label>
        <select name="user_type" id="user_type" class="form-select border-0 shadow-sm" required>
          <option value="">-- Select User Type --</option>
          <option value="owner" <?= $editing && $edit_data['user_type'] === 'owner' ? 'selected' : '' ?>>Owner</option>
          <option value="admin" <?= $editing && $edit_data['user_type'] === 'admin' ? 'selected' : '' ?>>Admin</option>
          <option value="employee" <?= $editing && $edit_data['user_type'] === 'employee' ? 'selected' : '' ?>>Employee</option>
        </select>
      </div>
<!-- Branch -->
<div class="col-md-6">
  <label for="branch_id" class="form-label fw-semibold">Branch</label>
  <select name="branch_id" id="branch_id" class="form-select border-0 shadow-sm" >
    <option value="">-- Select Branch --</option>
    <?php while ($b = $branches->fetch_assoc()): ?>
      <option value="<?= $b['branch_id'] ?>" 
        <?= $editing && $edit_data['branch_id'] == $b['branch_id'] ? 'selected' : '' ?>>
        <?= htmlspecialchars($b['name']) ?>
      </option>
    <?php endwhile; ?>
  </select>
</div> <!-- ✅ closes the branch column -->


      <!-- Address -->
      <div class="col-12">
        <label for="address" class="form-label fw-semibold">Address</label>
        <textarea name="address" id="address" rows="2"
                  class="form-control border-0 shadow-sm" required><?= $editing ? htmlspecialchars($edit_data['address']) : '' ?></textarea>
      </div>
    </div>
  </div>

  <!-- Footer -->
  <div class="card-footer text-end" style="background-color: #f4f6f9;">
    <button type="submit" class="btn btn-<?= $editing ? 'warning' : 'success' ?> px-4 shadow-sm">
      <?= $editing ? 'Update User' : 'Submit' ?>
    </button>
  </div>

</form>



                  </div>
                  <!-- /.card -->
                </div>
                <div class="col-lg-8">
                  <div class="card">
                    <div class="card-header">
                      <h3 class="card-title">User</h3>
                    </div>
                    <!-- /.card-header -->
                    <div class="card-body">
                      <?php include_once('user_table.php'); ?>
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

    <?php require_once(__DIR__ . '/../../footer.php'); ?>

    </div>
    
  </body>
  </html>
