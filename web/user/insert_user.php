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
    $username   = trim($_POST['username']);
    $password   = password_hash(trim($_POST['password']), PASSWORD_DEFAULT); // Securely hash password
    $first_name = trim($_POST['first_name']);
    $last_name  = trim($_POST['last_name']);
    $status     = $_POST['status']; // 'active' or 'inactive'
    $address    = trim($_POST['address']);
    $user_type  = $_POST['user_type']; // 'owner' or 'employee'
    $branch_id  = !empty($_POST['branch_id']) ? intval($_POST['branch_id']) : null;
    $created_by = $_SESSION['user_id'] ?? null;

    // ✅ Check if username already exists
    $check_stmt = $conn->prepare("SELECT 1 FROM users WHERE username = ?");
    $check_stmt->bind_param("s", $username);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

   if ($check_result->num_rows > 0) {
    $_SESSION['error'] = "Username already exists.";
    header("Location: home.php");
    exit();
}


    // ✅ Insert new user (with branch_id)
    $stmt = $conn->prepare("
        INSERT INTO users (
            username,
            password,
            first_name,
            last_name,
            status,
            address,
            user_type,
            branch_id,
            created_at,
            created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)
    ");
    $stmt->bind_param(
        "sssssssii",
        $username,
        $password,
        $first_name,
        $last_name,
        $status,
        $address,
        $user_type,
        $branch_id,
        $created_by
    );

 if ($stmt->execute()) {
    $_SESSION['success'] = "User added successfully!";
    header("Location: home.php");
    exit();
} else {
    $_SESSION['error'] = "Insert failed: " . $stmt->error;
    header("Location: home.php");
    exit();
}

}


// Fetch all users for listing
$query = "
SELECT 
    u.user_id,
    u.username,
    u.first_name,
    u.last_name,
    u.status,
    u.address,
    u.user_type,
    b.name AS branch_name,
    u.created_at,
    u.updated_at,
    creator.username AS created_by_name,
    updater.username AS updated_by_name
FROM users u
LEFT JOIN branches b ON u.branch_id = b.branch_id
LEFT JOIN users creator ON u.created_by = creator.user_id
LEFT JOIN users updater ON u.updated_by = updater.user_id
ORDER BY u.created_at DESC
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
                 
                  <!-- /.card-header -->
                  <!-- form start -->
<form method="POST" action="" class="shadow-lg border-0 rounded-3 overflow-hidden">

  <!-- Header -->
  <div class="card-header text-white" 
       style="background: linear-gradient(135deg, #2c3e50, #34495e);">
    <h5 class="mb-0">User Registration</h5>
  </div>

  <!-- Body -->
  <div class="card-body" style="background-color: #f9fafb;">
    
  
    <div class="row g-3">

      <!-- Username -->
      <div class="col-md-6 mb-3">
        <label for="username" class="form-label fw-semibold mb-1 text-gray-800 text-base d-block">
          Username
        </label>
        <input type="text" name="username" id="username" 
               class="form-control border-0 shadow-sm text-base py-2 px-3 rounded-lg 
                      focus:ring-2 focus:ring-green-500 focus:outline-none w-100"
               required>
      </div>

      <!-- Password -->
      <div class="col-md-6 mb-3">
        <label for="password" class="form-label fw-semibold mb-1 text-gray-800 text-base d-block">
          Password
        </label>
        <input type="password" name="password" id="password" 
               class="form-control border-0 shadow-sm text-base py-2 px-3 rounded-lg 
                      focus:ring-2 focus:ring-green-500 focus:outline-none w-100"
               required>
      </div>

      <!-- First Name -->
      <div class="col-md-6 mb-3">
        <label for="first_name" class="form-label fw-semibold mb-1 text-gray-800 text-base d-block">
          First Name
        </label>
        <input type="text" name="first_name" id="first_name" 
               class="form-control border-0 shadow-sm text-base py-2 px-3 rounded-lg 
                      focus:ring-2 focus:ring-green-500 focus:outline-none w-100"
               required>
      </div>

      <!-- Last Name -->
      <div class="col-md-6 mb-3">
        <label for="last_name" class="form-label fw-semibold mb-1 text-gray-800 text-base d-block">
          Last Name
        </label>
        <input type="text" name="last_name" id="last_name" 
               class="form-control border-0 shadow-sm text-base py-2 px-3 rounded-lg 
                      focus:ring-2 focus:ring-green-500 focus:outline-none w-100"
               required>
      </div>

      <!-- Status -->
      <div class="col-md-6 mb-3">
        <label for="status" class="form-label fw-semibold mb-1 text-gray-800 text-base d-block">
          Status
        </label>
        <select name="status" id="status" 
                class="form-select border-0 shadow-sm text-base py-2 px-3 rounded-lg 
                       focus:ring-2 focus:ring-green-500 focus:outline-none w-100" required>
          <option value="">-- Select Status --</option>
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
        </select>
      </div>

      <!-- User Type -->
      <div class="col-md-6 mb-3">
        <label for="user_type" class="form-label fw-semibold mb-1 text-gray-800 text-base d-block">
          User Type
        </label>
        <select name="user_type" id="user_type" 
                class="form-select border-0 shadow-sm text-base py-2 px-3 rounded-lg 
                       focus:ring-2 focus:ring-green-500 focus:outline-none w-100" required>
          <option value="">-- Select User Type --</option>
          <option value="owner">Admin</option>
          <option value="employee">Employee</option>
        </select>
      </div>

      <!-- Branch -->
      <div class="col-md-6 mb-3">
        <label for="branch_id" class="form-label fw-semibold mb-1 text-gray-800 text-base d-block">
          Branch
        </label>
        <select name="branch_id" id="branch_id" 
                class="form-select border-0 shadow-sm text-base py-2 px-3 rounded-lg 
                       focus:ring-2 focus:ring-green-500 focus:outline-none w-100">
          <option value="">-- Select Branch --</option>
          <?php
          $branches = mysqli_query($conn, "SELECT * FROM branches ORDER BY name ASC");
          while ($branch = mysqli_fetch_assoc($branches)): ?>
            <option value="<?= $branch['branch_id'] ?>">
              <?= htmlspecialchars($branch['name']) ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>

      <!-- Address -->
      <div class="col-12 mb-3">
        <label for="address" class="form-label fw-semibold mb-1 text-gray-800 text-base d-block">
          Address
        </label>
        <textarea name="address" id="address" rows="2" 
                  class="form-control border-0 shadow-sm text-base py-2 px-3 rounded-lg 
                         focus:ring-2 focus:ring-green-500 focus:outline-none w-100"
                  required></textarea>
      </div>

    </div>
  </div>

  <!-- Footer -->
  <div class="card-footer text-end" style="background-color: #f4f6f9;">
    <button type="submit" class="btn btn-success px-4 shadow-sm rounded-lg">
      Submit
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
