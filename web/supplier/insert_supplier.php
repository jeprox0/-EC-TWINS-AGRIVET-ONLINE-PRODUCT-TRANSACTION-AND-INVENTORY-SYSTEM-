<?php
session_start();
include_once __DIR__ . '/../../connect.php';

// Restrict access to customers (only admin/authorized users can access)
if (!isset($_SESSION['username']) || (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'customer')) {
    header("Location: /eltwins_agrivet/customer_dashboard.php");
    exit();
}

$success = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $supplier_name  = trim($_POST['supplier_name']);
    $contact_person = trim($_POST['contact_person']);
    $email          = trim($_POST['email']);
    $phone_number   = trim($_POST['phone_number']);
    $address        = trim($_POST['address']);
    $status         = $_POST['status']; // 'active' or 'inactive'

    // ✅ Check if supplier already exists (by name or email)
    $check_stmt = $conn->prepare("SELECT 1 FROM suppliers WHERE supplier_name = ? OR email = ?");
    $check_stmt->bind_param("ss", $supplier_name, $email);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result->num_rows > 0) {
        echo "<script>
            alert('Supplier already exists.');
            window.location.href = 'supplier.php';
        </script>";
        exit();
    }

    // ✅ Insert new supplier
    $stmt = $conn->prepare("
        INSERT INTO suppliers (
            supplier_name,
            contact_person,
            email,
            phone_number,
            address,
            status,
            created_at,
            updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())
    ");
    $stmt->bind_param(
        "ssssss",
        $supplier_name,
        $contact_person,
        $email,
        $phone_number,
        $address,
        $status
    );

if ($stmt->execute()) {
    $_SESSION['success'] = "supplier added successfully!";
    header("Location: supplier.php");
    exit();
} else {
    $_SESSION['error'] = "Insert failed: " . $stmt->error;
    header("Location: supplier.php");
    exit();
}
}

// ✅ Fetch all suppliers for listing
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

$result = mysqli_query($conn, $query);
?>



<!DOCTYPE html>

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
    <h5 class="mb-0">Supplier Registration</h5>
  </div>

  <!-- Body -->
  <div class="card-body" style="background-color: #f9fafb;">
    
    <!-- Alerts -->
    <?php if ($success): ?>
      <div class="alert alert-success shadow-sm"><?= $success; ?></div>
    <?php elseif ($error): ?>
      <div class="alert alert-danger shadow-sm"><?= $error; ?></div>
    <?php endif; ?>

    <div class="row g-3">

      <!-- Supplier Name -->
      <div class="col-md-6 mb-3">
        <label for="supplier_name" class="form-label fw-semibold mb-1 text-gray-800 text-base d-block">
          Supplier Name
        </label>
        <input type="text" name="supplier_name" id="supplier_name"
               class="form-control border-0 shadow-sm text-base py-2 px-3 rounded-lg 
                      focus:ring-2 focus:ring-green-500 focus:outline-none w-100"
               required>
      </div>

      <!-- Contact Person -->
      <div class="col-md-6 mb-3">
        <label for="contact_person" class="form-label fw-semibold mb-1 text-gray-800 text-base d-block">
          Contact Person
        </label>
        <input type="text" name="contact_person" id="contact_person"
               class="form-control border-0 shadow-sm text-base py-2 px-3 rounded-lg 
                      focus:ring-2 focus:ring-green-500 focus:outline-none w-100"
               required>
      </div>

      <!-- Email -->
      <div class="col-md-6 mb-3">
        <label for="email" class="form-label fw-semibold mb-1 text-gray-800 text-base d-block">
          Email
        </label>
        <input type="email" name="email" id="email"
               class="form-control border-0 shadow-sm text-base py-2 px-3 rounded-lg 
                      focus:ring-2 focus:ring-green-500 focus:outline-none w-100">
      </div>

      <!-- Phone Number -->
      <div class="col-md-6 mb-3">
        <label for="phone_number" class="form-label fw-semibold mb-1 text-gray-800 text-base d-block">
          Phone Number
        </label>
        <input type="text" name="phone_number" id="phone_number"
               class="form-control border-0 shadow-sm text-base py-2 px-3 rounded-lg 
                      focus:ring-2 focus:ring-green-500 focus:outline-none w-100">
      </div>

      <!-- Address -->
      <div class="col-12 mb-3">
        <label for="address" class="form-label fw-semibold mb-1 text-gray-800 text-base d-block">
          Address
        </label>
        <textarea name="address" id="address" rows="2"
                  class="form-control border-0 shadow-sm text-base py-2 px-3 rounded-lg 
                         focus:ring-2 focus:ring-green-500 focus:outline-none w-100"
                  required></textarea>
      </div>

      <!-- Status -->
      <div class="col-md-6 mb-3">
        <label for="status" class="form-label fw-semibold mb-1 text-gray-800 text-base d-block">
          Status
        </label>
        <select name="status" id="status"
                class="form-select border-0 shadow-sm text-base py-2 px-3 rounded-lg 
                       focus:ring-2 focus:ring-green-500 focus:outline-none w-100" required>
          <option value="">-- Select Status --</option>
          <option value="active">Active</option>
          <option value="inactive">Inactive</option>
        </select>
      </div>

    </div>
  </div>

  <!-- Footer -->
  <div class="card-footer text-end" style="background-color: #f4f6f9;">
    <button type="submit" class="btn btn-success px-4 shadow-sm rounded-lg">
      Submit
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
