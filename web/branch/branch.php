<?php
session_start();
include_once __DIR__ . '/../../connect.php';

// Ensure the user is logged in
if (!isset($_SESSION['username'])) {
  header("Location: index.php");
  exit();
}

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


// Get user data from session
$user_id = $_SESSION['user_id'] ?? null;
$user_type = $_SESSION['user_type'] ?? '';

// SQL to fetch branches with creator/updater names
$query = "
SELECT 
  b.branch_id,
  b.name,
  b.location,
  b.status,
  b.created_at,
  b.updated_at,
  u1.username AS created_by_name,
  u2.username AS updated_by_name
FROM 
  branches b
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

    <?php require_once(__DIR__ . '/../../nav.php'); ?>
    <?php require_once(__DIR__ . '/../../sidebar.php'); ?>

  <div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="d-flex justify-content-between align-items-center mb-3">

        <!-- Left: Title + icon -->
        <div class="d-flex align-items-center">
          <i class="fas fa-th-large mr-2"></i> 
          <h4 class="m-0">BRANCHES</h4>
        </div>

        <!-- Right: Add Branch Button -->
        <a href="insert_branch.php" 
           class="btn mb-0"
           style="background:#4B5A3B; color:#FFFFFF; font-weight:bold;">
          + Add Branch
        </a>

      </div>
    </div>
  </div>

  <div class="content">
    <div class="container-fluid">
      <div class="col-lg-12">
        <div class="card">
          <div class="card-body">
            <?php include_once('branch_table.php'); ?>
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
