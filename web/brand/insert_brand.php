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
    $brand_name = trim($_POST['brand_name']);
    $description = trim($_POST['description']);
    $created_by = $_SESSION['user_id'] ?? null;

    // Logo upload handling
    $logo = null;
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../../uploads/brands/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $fileName = basename($_FILES['logo']['name']);
        $targetFile = $uploadDir . time() . '_' . $fileName;
        $relativePath = str_replace('../../', '', $targetFile); // Store relative path

        if (move_uploaded_file($_FILES['logo']['tmp_name'], $targetFile)) {
            $logo = $relativePath;
        }
    }

    // Check if brand already exists
    $check_stmt = $conn->prepare("SELECT * FROM brands WHERE name = ?");
    $check_stmt->bind_param("s", $brand_name);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result->num_rows > 0) {
        echo "<script>
            alert('Brand name already exists.');
            window.location.href = 'brand.php';
        </script>";
        exit();
    }

    // Insert new brand
    $stmt = $conn->prepare("
        INSERT INTO brands (
            name,
            description,
            logo,
            created_at,
            created_by
        ) VALUES (?, ?, ?, NOW(), ?)
    ");
    $stmt->bind_param("sssi", $brand_name, $description, $logo, $created_by);

  if ($stmt->execute()) {
    $_SESSION['success'] = "brand added successfully!";
    header("Location:  brand.php");
    exit();
} else {
    $_SESSION['error'] = "Insert failed: " . $stmt->error;
    header("Location: brand.php");
    exit();
}
}

// Load all brands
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
  <h3 class="card-title mb-0">Add Brand</h3>
</div>

                  <!-- /.card-header -->
                  <!-- form start -->
<form method="POST" action="" enctype="multipart/form-data">
  <div class="card-body">
    <?php if ($success): ?>
      <div class="alert alert-success"><?php echo $success; ?></div>
    <?php elseif ($error): ?>
      <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <!-- Brand Name -->
    <div class="form-group">
      <label for="name">Brand Name</label>
      <input type="text" name="brand_name" class="form-control" id="name" required>
    </div>

    <!-- Description -->
    <div class="form-group">
      <label for="description">Description</label>
      <textarea name="description" class="form-control" id="description" rows="3" placeholder="Optional"></textarea>
    </div>

    <!-- Logo -->
    <div class="form-group">
      <label for="logo">Brand Logo (optional)</label>
      <input type="file" name="logo" class="form-control-file" id="logo" accept="image/*">
      <small class="form-text text-muted">Upload a brand logo image (JPG, PNG, etc.).</small>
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
                    <h3 class="card-title">Brands</h3>
                  </div>
                  <!-- /.card-header -->
                  <div class="card-body">
                   <?php include_once('brand_table.php'); ?>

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
    <!-- SweetAlert2 Messages -->
  <?php if (isset($_GET['msg'])): 
      $msg = $_GET['msg']; 
      $count = isset($_GET['count']) ? intval($_GET['count']) : 0;
  ?>
  <script>
    let swalOptions = {};
    switch ("<?= $msg ?>") {
        case 'deleted':
            swalOptions = {icon: 'success', title: 'Deleted!', text: 'Brand has been deleted successfully.', timer: 2000, showConfirmButton: false};
            break;
        case 'delete_error':
            swalOptions = {icon: 'error', title: 'Error!', text: 'Failed to delete brand.', timer: 2000, showConfirmButton: false};
            break;
        case 'brand_in_use':
            swalOptions = {icon: 'warning', title: 'Cannot delete!', text: 'Brand is still used in <?= $count ?> product(s).', timer: 2500, showConfirmButton: false};
            break;
        case 'not_found':
            swalOptions = {icon: 'error', title: 'Not found!', text: 'Brand does not exist.', timer: 2000, showConfirmButton: false};
            break;
        case 'invalid_request':
            swalOptions = {icon: 'error', title: 'Invalid!', text: 'Invalid request.', timer: 2000, showConfirmButton: false};
            break;
    }

    if (Object.keys(swalOptions).length > 0) {
        Swal.fire(swalOptions);

        // Remove query params from URL to prevent alert on refresh
        if (window.history.replaceState) {
            const url = window.location.origin + window.location.pathname;
            window.history.replaceState({}, document.title, url);
        }
    }
  </script>
  <?php endif; ?>
</body>
</html>
