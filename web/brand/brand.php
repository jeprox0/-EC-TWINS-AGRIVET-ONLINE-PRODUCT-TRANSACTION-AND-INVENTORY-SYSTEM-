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

// ✅ Define the SQL query for the brands table
$query = "
SELECT 
    b.brand_id,
    b.name,
    b.description,
    b.logo,
    b.created_at,
    b.updated_at,
    u1.username AS created_by_name,
    u2.username AS updated_by_name
FROM 
    brands b
LEFT JOIN users u1 ON b.created_by = u1.user_id
LEFT JOIN users u2 ON b.updated_by = u2.user_id
ORDER BY b.created_at DESC
";

$result = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="en">
  <?php require_once(__DIR__ . '/../../head.php'); ?>

  <!-- Load SweetAlert2 FIRST -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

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
              <h4 class="m-0">BRAND</h4>
            </div>

            <!-- Right: Add Brand Button -->
            <a href="insert_brand.php" 
               class="btn mb-0"
               style="background:#4B5A3B; color:#FFFFFF; font-weight:bold;">
              + Add Brand
            </a>

          </div>
        </div>
      </div>

      <div class="content">
        <div class="container-fluid">
          <div class="col-lg-12">
            <div class="card">
              <div class="card-body">
                <?php include_once('brand_table.php'); ?>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <?php require_once(__DIR__ . '/../../footer.php'); ?>
  </div>

  <!-- SweetAlert2 Messages -->
  <?php if (isset($_GET['msg'])): 
      $msg = $_GET['msg']; 
      $count = isset($_GET['count']) ? intval($_GET['count']) : 0;
  ?>
<script>
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        timer: 2500,
        timerProgressBar: true,
        showConfirmButton: false
    });

    let toastOptions = {};
    switch ("<?= $msg ?>") {
        case 'deleted':
            toastOptions = { icon: 'success', title: 'Brand has been deleted successfully.' };
            break;
        case 'delete_error':
            toastOptions = { icon: 'error', title: 'Failed to delete brand.' };
            break;
        case 'brand_in_use':
            toastOptions = { icon: 'warning', title: 'Brand is still used in <?= $count ?> product(s).' };
            break;
        case 'not_found':
            toastOptions = { icon: 'error', title: 'Brand does not exist.' };
            break;
        case 'invalid_request':
            toastOptions = { icon: 'error', title: 'Invalid request.' };
            break;
    }

    if (Object.keys(toastOptions).length > 0) {
        Toast.fire(toastOptions);

        // Remove query parameters to prevent repeated toast
        if (window.history.replaceState) {
            const url = window.location.origin + window.location.pathname;
            window.history.replaceState({}, document.title, url);
        }
    }
</script>

  <?php endif; ?>

</body>
</html>
