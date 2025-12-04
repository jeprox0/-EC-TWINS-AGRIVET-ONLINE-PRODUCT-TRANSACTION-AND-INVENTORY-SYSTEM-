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
 
  $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
  $first_name = $_POST['first_name'];
  $last_name = $_POST['last_name'];

  $email = $_POST['email'];
  $date_birth = $_POST['date_birth'];
  $created_by = $_SESSION['user_id'] ?? null;

  // Check if email already exists
  $check_stmt = $conn->prepare("SELECT * FROM customers WHERE email = ?");
  $check_stmt->bind_param("s", $email);
  $check_stmt->execute();
  $check_result = $check_stmt->get_result();

  if ($check_result->num_rows > 0) {
    echo "<script>
      alert('Email already exists. Please use a different one.');
      window.location.href = 'customer.php';
    </script>";
    exit();
  }

// If email is unique, insert the customer
$stmt = $conn->prepare("
    INSERT INTO customers 
        (password, first_name, last_name, email, date_birth, created_at, created_by) 
    VALUES (?, ?, ?, ?, ?, NOW(), ?)
");
$stmt->bind_param("sssssi", $password, $first_name, $last_name, $email, $date_birth, $created_by);



if ($stmt->execute()) {
    $_SESSION['success'] = "Customer added successfully!";
    header("Location: customer.php");
    exit();
} else {
    $_SESSION['error'] = "Insert failed: " . $stmt->error;
    header("Location: customer.php");
    exit();
}
}


// Load all customers for listing
$query = "
  SELECT 
    c.*,
    u1.username AS created_by_name,
    u2.username AS updated_by_name
  FROM customers c
  LEFT JOIN users u1 ON c.created_by = u1.user_id
  LEFT JOIN users u2 ON c.updated_by = u2.user_id
";
$result = mysqli_query($conn, $query);
?>


<!DOCTYPE html>
<!--
This is a starter template page. Use this page to start your new project from
scratch. This page gets rid of all links and provides the needed markup only.
-->
<html lang="en">
<?php require_once(__DIR__ . '/../../head.php');
 ?>
<body class="hold-transition sidebar-mini">
  <div class="wrapper">
<?php require_once(__DIR__ . '/../../sidebar.php');
 ?>
 <?php require_once(__DIR__ . '/../../nav.php');
 ?>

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
  <h3 class="card-title mb-0">Add Customer</h3>
</div>

                  <!-- /.card-header -->
                  <!-- form start -->

                   <form method="POST" action="">
  <div class="card-body">
    <?php if ($success): ?>
      <div class="alert alert-success"><?php echo $success; ?></div>
    <?php elseif ($error): ?>
      <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <div class="form-group">
      <label for="password">Password</label>
      <input type="password" name="password" class="form-control" id="password" required>
    </div>

    <div class="form-group">
      <label for="first_name">Firstname</label>
      <input type="text" name="first_name" class="form-control" id="first_name" required>
    </div>

    <div class="form-group">
      <label for="last_name">Lastname</label>
      <input type="text" name="last_name" class="form-control" id="last_name" required>
    </div>

    <!-- ✅ Email field -->
    <div class="form-group">
      <label for="email">Email</label>
      <input type="email" name="email" class="form-control" id="email" required>
      <small id="email-error" class="text-danger d-none"></small> <!-- error message here -->
    </div>

    <div class="form-group">
      <label for="date_birth">Date of Birth</label>
      <input type="date" name="date_birth" class="form-control" id="date_birth" required>
    </div>
  </div>

  <div class="card-footer">
    <button type="submit" id="submit-btn" class="btn btn-success">Submit</button>
  </div>
</form>

                </div>
                <!-- /.card -->
              </div>
              <div class="col-lg-8">
                <div class="card">
                  <div class="card-header">
                    <h3 class="card-title">Customer</h3>
                  </div>
                  <!-- /.card-header -->
                  <div class="card-body">
                    <?php include_once('customer_table.php'); ?>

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

<?php require_once(__DIR__ . '/../../footer.php');
 ?>

  </div>
  <!-- ./wrapper -->

  <!-- REQUIRED SCRIPTS -->
  <script>
document.getElementById("email").addEventListener("blur", function () {
    let email = this.value.trim();
    let errorMsg = document.getElementById("email-error");
    let submitBtn = document.getElementById("submit-btn");

    if (email === "") {
        errorMsg.textContent = "";
        errorMsg.classList.add("d-none");
        submitBtn.disabled = false;
        return;
    }

    // AJAX request to validate_email.php
    fetch("validate_email.php?email=" + encodeURIComponent(email))
        .then(response => response.json())
        .then(data => {
            if (data.exists) {
                errorMsg.textContent = "This email is already registered.";
                errorMsg.classList.remove("d-none");
                submitBtn.disabled = true;
            } else {
                errorMsg.textContent = "";
                errorMsg.classList.add("d-none");
                submitBtn.disabled = false;
            }
        })
        .catch(err => {
            console.error("Error checking email:", err);
            submitBtn.disabled = false;
        });
});
</script>


  <!-- jQuery -->

  <!-- Page specific script -->

</body>
</html>
