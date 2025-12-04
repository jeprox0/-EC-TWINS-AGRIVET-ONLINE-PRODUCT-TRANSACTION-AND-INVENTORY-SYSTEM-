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
    // use a root-relative path so the redirect goes to the project root
    header("Location: /eltwins_agrivet/customer_dashboard.php");
    exit();
}


// Safely get session values
$user_id = $_SESSION['user_id'] ?? null;
$user_type = $_SESSION['user_type'] ?? '';

// ✅ SQL query to fetch all suppliers
$query = "
SELECT 
    supplier_id,
    supplier_name,
    contact_person,
    email,
    phone_number,
    address,
    status,
    created_at,
    updated_at
FROM suppliers
ORDER BY created_at DESC
";

$result = $conn->query($query);

if (!$result) {
    die('Query failed: ' . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<?php require_once(__DIR__ . '/../../head.php'); ?>
<title>Suppliers</title>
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
          <h4 class="m-0">SUPPLIERS</h4>
        </div>

        <!-- Right: Add Supplier Button -->
        <a href="insert_supplier.php" 
           class="btn mb-0"
           style="background:#4B5A3B; color:#FFFFFF; font-weight:bold;">
          + Add Supplier
        </a>

      </div>
    </div>
  </div>

  <div class="content">
    <div class="container-fluid">
      <div class="col-lg-12">
        <div class="card">
          <div class="card-body">
            <?php include_once('supplier_table.php'); ?>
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

