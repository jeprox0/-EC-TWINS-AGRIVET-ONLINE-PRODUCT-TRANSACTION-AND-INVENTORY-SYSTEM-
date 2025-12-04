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
    header("Location: /eltwins_agrivet/customer_dashboard.php");
    exit();
}


// Get user data from session
$user_id = $_SESSION['user_id'] ?? null;
$user_type = $_SESSION['user_type'] ?? '';

$query = "
SELECT 
    i.inventory_id,
    i.branch_id,
    b.name AS branch_name,
    i.supplier_id,
    s.supplier_name,       -- ✅ fetch supplier name
    i.product_id,
    p.name AS product_name,
    p.unit_type,           
    i.stock_in_date,       
    i.expiration_date,
    i.quantity,            
    p.qty_per_unit,        
    (i.quantity * p.qty_per_unit) AS total_stock, 
    i.quantity_reserved,
    i.quantity_sold,
    i.created_at,
    i.updated_at,
    u1.username AS created_by_name,
    u2.username AS updated_by_name
FROM 
    inventory i
LEFT JOIN branches b ON i.branch_id = b.branch_id
LEFT JOIN suppliers s ON i.supplier_id = s.supplier_id  -- ✅ join suppliers table
LEFT JOIN products p ON i.product_id = p.product_id
LEFT JOIN users u1 ON i.created_by = u1.user_id
LEFT JOIN users u2 ON i.updated_by = u2.user_id
ORDER BY i.created_at DESC
";



$result = mysqli_query($conn, $query);


?>

<!DOCTYPE html>
<html lang="en">
  <?php require_once(__DIR__ . '/../../head.php'); ?>
  <title>Inventory</title>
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
          <h4 class="m-0">INVENTORY</h4>
        </div>

        <!-- Right: Stock In Button -->
        <a href="insert_inventory.php" 
           class="btn mb-0"
           style="background:#4B5A3B; color:#FFFFFF; font-weight:bold;">
          + Stock in
        </a>

      </div>
    </div>
  </div>

  <div class="content">
    <div class="container-fluid">
      <div class="col-lg-12">
        <div class="card">
          <div class="card-body">
            <?php include_once('inventory_table.php'); ?>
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
