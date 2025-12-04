<?php
session_start();
include_once __DIR__ . '/../../connect.php';

// Restrict access to logged-in non-customer users
if (!isset($_SESSION['username']) || (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'customer')) {
  header("Location: /eltwins_agrivet/customer_dashboard.php");
  exit();
}

$success = "";
$error = "";
$editing = false;
$edit_data = [];

// --- FETCH SUPPLIER DATA IF EDITING ---
if (isset($_GET['supplier_id'])) {
  $editing = true;
  $supplier_id = intval($_GET['supplier_id']);
  $edit_query = mysqli_query($conn, "SELECT * FROM suppliers WHERE supplier_id = $supplier_id");
  if ($edit_query && mysqli_num_rows($edit_query) > 0) {
    $edit_data = mysqli_fetch_assoc($edit_query);
  } else {
    $editing = false;
  }
}

// --- FORM SUBMISSION HANDLING ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $supplier_name  = trim($_POST['supplier_name']);
  $contact_person = trim($_POST['contact_person']);
  $email          = trim($_POST['email']);
  $phone_number   = trim($_POST['phone_number']);
  $address        = trim($_POST['address']);
  $status         = $_POST['status'];
  $session_user_id = $_SESSION['user_id'] ?? null;

  // --- UPDATE EXISTING SUPPLIER ---
  if (isset($_POST['supplier_id'])) {
    $supplier_id = intval($_POST['supplier_id']);
    $stmt = $conn->prepare("
      UPDATE suppliers 
      SET supplier_name = ?, contact_person = ?, email = ?, phone_number = ?, 
          address = ?, status = ?, updated_at = NOW() 
      WHERE supplier_id = ?
    ");
    $stmt->bind_param("ssssssi", $supplier_name, $contact_person, $email, $phone_number, $address, $status, $supplier_id);

if ($stmt->execute()) {
    $_SESSION['success'] = "supplier updated successfully!";
    header("Location: supplier.php");
    exit();
} else {
    $_SESSION['error'] = "Update failed: " . $stmt->error;
    header("Location: supplier.php");
    exit();
}

  // --- INSERT NEW SUPPLIER ---
  } else {
    $stmt = $conn->prepare("
      INSERT INTO suppliers (supplier_name, contact_person, email, phone_number, address, status, created_at)
      VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->bind_param("ssssss", $supplier_name, $contact_person, $email, $phone_number, $address, $status);

    if ($stmt->execute()) {
      echo "<script>alert('Supplier added successfully!'); window.location.href = 'supplier.php';</script>";
      exit();
    } else {
      echo "<script>alert('Insert failed: " . addslashes($stmt->error) . "'); window.location.href = 'supplier.php';</script>";
      exit();
    }
  }
}

// --- FETCH ALL SUPPLIERS ---
$query = "
  SELECT supplier_id, supplier_name, contact_person, email, phone_number, address, status, created_at, updated_at
  FROM suppliers
  ORDER BY created_at DESC
";

$result = mysqli_query($conn, $query);
?>


  <!DOCTYPE html>
  <!--
  This is a starter template page. Use this page to start your new project from
  scratch. This page gets rid of all links and provides the needed markup only.
  -->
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
                <h1 class="m-0">Update Supplier</h1>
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
                   
                    <!-- /.card-header -->
                    <!-- form start -->

   <form method="POST" action="" class="shadow-lg border-0 rounded-3 overflow-hidden">

  <!-- Header -->
  <div class="card-header text-white"
       style="background: linear-gradient(135deg, #2c3e50, #34495e);">
    <h5 class="mb-0"><?= $editing ? 'Update Supplier' : 'Add New Supplier' ?></h5>
  </div>

  <!-- Body -->
  <div class="card-body" style="background-color: #f9fafb;">

    <?php if ($editing): ?>
      <input type="hidden" name="supplier_id" value="<?= $edit_data['supplier_id'] ?>">
    <?php endif; ?>

    <div class="row g-3">

      <!-- Supplier Name -->
      <div class="col-md-6">
        <label for="supplier_name" class="form-label fw-semibold">Supplier Name</label>
        <input type="text" name="supplier_name" id="supplier_name"
               class="form-control border-0 shadow-sm"
               required value="<?= $editing ? htmlspecialchars($edit_data['supplier_name']) : '' ?>">
      </div>

      <!-- Contact Person -->
      <div class="col-md-6">
        <label for="contact_person" class="form-label fw-semibold">Contact Person</label>
        <input type="text" name="contact_person" id="contact_person"
               class="form-control border-0 shadow-sm"
               required value="<?= $editing ? htmlspecialchars($edit_data['contact_person']) : '' ?>">
      </div>

      <!-- Email -->
      <div class="col-md-6">
        <label for="email" class="form-label fw-semibold">Email</label>
        <input type="email" name="email" id="email"
               class="form-control border-0 shadow-sm"
               required value="<?= $editing ? htmlspecialchars($edit_data['email']) : '' ?>">
      </div>

      <!-- Phone Number -->
      <div class="col-md-6">
        <label for="phone_number" class="form-label fw-semibold">Phone Number</label>
        <input type="text" name="phone_number" id="phone_number"
               class="form-control border-0 shadow-sm"
               required value="<?= $editing ? htmlspecialchars($edit_data['phone_number']) : '' ?>">
      </div>

      <!-- Address -->
      <div class="col-12">
        <label for="address" class="form-label fw-semibold">Address</label>
        <textarea name="address" id="address" rows="2"
                  class="form-control border-0 shadow-sm" required><?= $editing ? htmlspecialchars($edit_data['address']) : '' ?></textarea>
      </div>

      <!-- Status -->
      <div class="col-md-6">
        <label for="status" class="form-label fw-semibold">Status</label>
        <select name="status" id="status" class="form-select border-0 shadow-sm" required>
          <option value="">-- Select Status --</option>
          <option value="active" <?= $editing && $edit_data['status'] === 'active' ? 'selected' : '' ?>>Active</option>
          <option value="inactive" <?= $editing && $edit_data['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>
      </div>

    </div>
  </div>

  <!-- Footer -->
  <div class="card-footer text-end" style="background-color: #f4f6f9;">
    <button type="submit" class="btn btn-<?= $editing ? 'warning' : 'success' ?> px-4 shadow-sm">
      <?= $editing ? 'Update Supplier' : 'Submit' ?>
    </button>
  </div>

</form>

                  </div>
                  <!-- /.card -->
                </div>
                <div class="col-lg-8">
                  <div class="card">
                    <div class="card-header">
                      <h3 class="card-title">Supplier</h3>
                    </div>
                    <!-- /.card-header -->
                    <div class="card-body">
                      <?php include_once('supplier_table.php'); ?>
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
