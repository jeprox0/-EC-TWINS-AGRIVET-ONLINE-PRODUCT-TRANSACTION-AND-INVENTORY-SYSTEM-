<?php
session_start();
include_once __DIR__ . '/../../connect.php';


// Ensure the user is logged in
if (!isset($_SESSION['username'])) {
  header("Location: index.php");
  exit();
}

// Prevent customers from accessing this page
if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'customer') {
  header("Location: /eltwins_agrivet/customer_dashboard.php"); // or just: exit();
  exit();
}

// Get user data from session
$user_id = $_SESSION['user_id'] ?? null;
$user_type = $_SESSION['user_type'] ?? '';

// SQL to fetch customers with creator/updater names
$query = "
SELECT 
  c.customer_id,
  c.first_name,
  c.last_name,
  c.email,
  c.date_birth,
  c.created_at,
  c.updated_at,
  u1.username AS created_by_name,
  u2.username AS updated_by_name
FROM 
  customers c
LEFT JOIN users u1 ON c.created_by = u1.user_id
LEFT JOIN users u2 ON c.updated_by = u2.user_id
";

$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<?php require_once(__DIR__ . '/../../head.php');
 ?>
 <title>Customers</title>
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
          <h4 class="m-0">CUSTOMERS</h4>
        </div>

        <!-- Right: Add Customer Button -->
        <a href="insert_customer.php" 
           class="btn mb-0"
           style="background:#4B5A3B; color:#FFFFFF; font-weight:bold;">
          + Add Customer
        </a>

      </div>
    </div>
  </div>

  <div class="content">
    <div class="container-fluid">
      <div class="col-lg-12">
        <div class="card">
          <div class="card-body">
            <?php include_once('customer_table.php'); ?>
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
