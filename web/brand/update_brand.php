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
$editing = false;
$edit_data = [];

// Editing brand
if (isset($_GET['brand_id'])) {
    $editing = true;
    $brand_id = intval($_GET['brand_id']);
    $edit_query = mysqli_query($conn, "SELECT * FROM brands WHERE brand_id = $brand_id");
    if ($edit_query && mysqli_num_rows($edit_query) > 0) {
        $edit_data = mysqli_fetch_assoc($edit_query);
    } else {
        $editing = false;
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = $_POST['brand_name'];
    $description = $_POST['description'];
    $user_id     = $_SESSION['user_id'] ?? null;

    // Handle file upload for logo (if provided)
    $logo = null;
   if (!empty($_FILES['logo']['name'])) {
    $upload_dir = __DIR__ . '/../../uploads/brands/';

    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $logo_name = time() . "_" . basename($_FILES['logo']['name']);
    $target_file = $upload_dir . $logo_name;

    if (move_uploaded_file($_FILES['logo']['tmp_name'], $target_file)) {
        $logo = "uploads/brands/" . $logo_name; 
    }
}


    if (isset($_POST['brand_id'])) {
        // UPDATE BRAND
        $brand_id = intval($_POST['brand_id']);
        if ($logo) {
            $stmt = $conn->prepare("UPDATE brands SET name=?, logo=?, description=?, updated_at=NOW(), updated_by=? WHERE brand_id=?");
            $stmt->bind_param("sssii", $name, $logo, $description, $user_id, $brand_id);
        } else {
            $stmt = $conn->prepare("UPDATE brands SET name=?, description=?, updated_at=NOW(), updated_by=? WHERE brand_id=?");
            $stmt->bind_param("ssii", $name, $description, $user_id, $brand_id);
        }

           if ($stmt->execute()) {
    $_SESSION['success'] = "brand updated successfully!";
    header("Location: brand.php");
    exit();
} else {
    $_SESSION['error'] = "Update failed: " . $stmt->error;
    header("Location: brand.php");
    exit();
}
    } else {
        // INSERT BRAND
        $stmt = $conn->prepare("INSERT INTO brands (name, logo, description, created_at, created_by) VALUES (?, ?, ?, NOW(), ?)");
        $stmt->bind_param("sssi", $name, $logo, $description, $user_id);

        if ($stmt->execute()) {
            echo "<script>alert('Brand added successfully!'); window.location.href = 'brand.php';</script>";
            exit();
        } else {
            echo "<script>alert('Insert failed: " . addslashes($stmt->error) . "'); window.location.href = 'brand.php';</script>";
            exit();
        }
    }
}

// Load all brands for table display
$query = "
  SELECT 
    b.*,
    u1.username AS created_by_name,
    u2.username AS updated_by_name
  FROM brands b
  LEFT JOIN users u1 ON b.created_by = u1.user_id
  LEFT JOIN users u2 ON b.updated_by = u2.user_id
";
$result = mysqli_query($conn, $query);
?>


<!DOCTYPE html>
<html lang="en">
<?php require_once(__DIR__ . '/../../head.php'); ?>
 <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
<?php require_once(__DIR__ . '/../../sidebar.php'); ?> 
<?php require_once(__DIR__ . '/../../nav.php'); ?>

  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6"></div>
          <div class="col-sm-6"></div>
        </div>
      </div>
    </div>

    <div class="content">
      <div class="container-fluid">
        <div class="col-12">
          <div class="row">
            <div class="col-lg-4">
              <div class="card card-primary">
                <div class="card-header text-white" 
     style="background: linear-gradient(135deg, #2c3e50, #34495e);">
  <h3 class="card-title mb-0">
    <?= $editing ? 'Update Brand' : 'Add Brand' ?>
  </h3>
</div>

               <form method="POST" action="" enctype="multipart/form-data">
  <div class="card-body">
    <?php if ($editing): ?>
      <input type="hidden" name="brand_id" value="<?= $edit_data['brand_id'] ?>">
    <?php endif; ?>

    <!-- Brand Name -->
    <div class="form-group">
      <label for="name">Brand Name</label>
      <input type="text" name="brand_name" class="form-control" id="name"
             value="<?= $editing ? htmlspecialchars($edit_data['name']) : '' ?>" required>
    </div>

    <!-- Logo Upload -->
    <div class="form-group">
      <label for="logo">Logo</label>
      <input type="file" name="logo" class="form-control-file" id="logo" accept="image/*">
      <?php if ($editing && !empty($edit_data['logo'])): ?>
        <p class="mt-2">Current Logo:</p>
        <img src="/eltwins_agrivet/<?= htmlspecialchars($edit_data['logo']) ?>" 
     alt="Logo" style="max-height: 100px;">

      <?php endif; ?>
    </div>

    <!-- Description -->
    <div class="form-group">
      <label for="description">Description</label>
      <textarea name="description" class="form-control" id="description" rows="3" ><?= $editing ? htmlspecialchars($edit_data['description']) : '' ?></textarea>
    </div>
  </div>

  <div class="card-footer">
    <button type="submit" class="btn btn-success"><?= $editing ? 'Update Brand' : 'Add Brand' ?></button>
  </div>
</form>


              </div>
            </div>

            <div class="col-lg-8">
              <div class="card">
                <div class="card-header">
                  <h3 class="card-title">Brands</h3>
                </div>
                <div class="card-body">
               <?php include_once('brand_table.php'); ?>

                </div>
              </div>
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
