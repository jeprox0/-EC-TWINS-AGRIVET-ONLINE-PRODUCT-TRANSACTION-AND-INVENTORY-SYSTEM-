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
    } 
}

// Get user data from session
$user_id = $_SESSION['user_id'] ?? null;
$user_type = $_SESSION['user_type'] ?? '';

// SQL to fetch riders with branch names
$query = "
SELECT 
    r.rider_id,
    r.first_name,
    r.last_name,
    r.phone,
    r.branch_id,
    r.status,
    r.created_at,
    r.updated_at,
    b.name AS branch_name
FROM riders r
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


    <?php require_once(__DIR__ . '/../../nav.php'); ?>
    <?php require_once(__DIR__ . '/../../sidebar.php'); ?>

 <div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="d-flex justify-content-between align-items-center mb-3">

        <!-- Left: Title + icon -->
        <div class="d-flex align-items-center">
          <i class="fas fa-th-large mr-2"></i> 
          <h4 class="m-0">COURIERS</h4>
        </div>

        <!-- Right: Add Courier Button -->
        <a href="insert_rider.php" 
           class="btn mb-0"
           style="background:#4B5A3B; color:#FFFFFF; font-weight:bold;">
          + Courier
        </a>

      </div>
    </div>
  </div>

  <div class="content">
    <div class="container-fluid">
      <div class="col-lg-12">
        <div class="card">
          <div class="card-body">
            <?php include_once('rider_table.php'); ?>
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
