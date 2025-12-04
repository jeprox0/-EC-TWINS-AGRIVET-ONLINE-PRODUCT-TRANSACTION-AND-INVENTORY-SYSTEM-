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


// Safely get session values
$user_id = $_SESSION['user_id'] ?? null;
$user_type = $_SESSION['user_type'] ?? '';

// Define your SQL query to include ALL users (including yourself)
$query = "
SELECT 
    u.user_id,
    u.username,
    u.first_name,
    u.last_name,
    u.status,
    u.address,
    u.user_type,
    b.name AS branch_name,        -- ✅ Branch name
    u.created_at,
    u.updated_at,
    c.username AS created_by_name,
    u2.username AS updated_by_name
FROM users u
LEFT JOIN branches b ON u.branch_id = b.branch_id   -- ✅ Join to branches
LEFT JOIN users c ON u.created_by = c.user_id
LEFT JOIN users u2 ON u.updated_by = u2.user_id
ORDER BY u.created_at DESC
";

$result = $conn->query($query);

if (!$result) {
    die("Query failed: " . $conn->error);
}

?>
<!DOCTYPE html>
<html lang="en">

    <?php require_once(__DIR__ . '/../../head.php'); ?>
 

    <title>Users</title>
    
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
          <h4 class="m-0">USERS</h4>
        </div>

        <!-- Right: Add User Button -->
        <a href="insert_user.php" 
           class="btn mb-0"
           style="background:#4B5A3B; color:#FFFFFF; font-weight:bold;">
          + Add User
        </a>

      </div>
    </div>
  </div>

  <div class="content">
    <div class="container-fluid">
      <div class="col-lg-12">
        <div class="card">
          <div class="card-body">
            <?php include_once('user_table.php'); ?>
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
