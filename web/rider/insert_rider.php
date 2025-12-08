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
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name  = trim($_POST['last_name']);
    $phone      = trim($_POST['phone']);
    $username   = trim($_POST['username']); // use manual username
    $branch_id  = intval($_POST['branch_id']);
    $status     = $_POST['status'] ?? 'Active';
    $created_by = $_SESSION['user_id'] ?? null;

    // Default password
    $defaultPassword = 'default123';
    $hashedPassword  = password_hash($defaultPassword, PASSWORD_DEFAULT);

    // Check if phone OR username already exists
    $check_stmt = $conn->prepare("SELECT rider_id FROM riders WHERE phone = ? OR username = ?");
    $check_stmt->bind_param("ss", $phone, $username);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result->num_rows > 0) {
        echo "<script>
            alert('Phone or username already exists.');
            window.location.href = 'rider.php';
        </script>";
        exit();
    }

    // Insert new rider
    $stmt = $conn->prepare("
        INSERT INTO riders (
            first_name,
            last_name,
            username,
            phone,
            password,
            branch_id,
            status,
            created_at,
            created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?)
    ");

    $stmt->bind_param(
        "sssssisi",
        $first_name,
        $last_name,
        $username,
        $phone,
        $hashedPassword,
        $branch_id,
        $status,
        $created_by
    );

    if ($stmt->execute()) {
        $_SESSION['success'] = "Rider added successfully! Username: $username | Password: default123";
        header("Location: rider.php");
        exit();
    } else {
        $_SESSION['error'] = "Insert failed: " . $stmt->error;
        header("Location: rider.php");
        exit();
    }
}

// Load all riders
$query = "
    SELECT 
        r.rider_id,
        r.first_name,
        r.last_name,
        r.phone,
        r.status,
        r.branch_id,
        b.name AS branch_name,
        r.created_at,
        r.updated_at
    FROM 
        riders r
    LEFT JOIN branches b ON r.branch_id = b.branch_id
    ORDER BY r.created_at DESC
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
                 <div class="card-header text-white" 
     style="background: linear-gradient(135deg, #2c3e50, #34495e);">
  <h3 class="card-title mb-0">Add Rider</h3>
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

    <!-- First Name -->
    <div class="form-group">
      <label for="first_name">First Name</label>
      <input type="text" name="first_name" class="form-control" id="first_name" required>
    </div>

    <!-- Last Name -->
    <div class="form-group">
      <label for="last_name">Last Name</label>
      <input type="text" name="last_name" class="form-control" id="last_name" required>
    </div>
    <!-- Username -->
<div class="form-group">
  <label for="username">Username</label>
  <input type="text" name="username" class="form-control" id="username" required>
</div>


    <!-- Phone -->
    <div class="form-group">
      <label for="phone">Phone</label>
      <input type="text" name="phone" class="form-control" id="phone" required>
    </div>

    <!-- Branch -->
    <div class="form-group">
      <label for="branch_id">Branch</label>
      <select name="branch_id" class="form-control" id="branch_id" required>
        <option value="">-- Select Branch --</option>
        <?php
        $branchesResult = $conn->query("SELECT branch_id, name FROM branches ORDER BY name ASC");
        while ($branch = $branchesResult->fetch_assoc()): ?>
          <option value="<?= $branch['branch_id'] ?>"><?= htmlspecialchars($branch['name']) ?></option>
        <?php endwhile; ?>
      </select>
    </div>

    <!-- Status -->
    <div class="form-group">
      <label for="status">Status</label>
      <select name="status" class="form-control" id="status">
        <option value="Active" selected>Active</option>
       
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
                    <h3 class="card-title">Riders</h3>
                  </div>
                  <!-- /.card-header -->
                  <div class="card-body">
                   <?php include_once('rider_table.php'); ?>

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
