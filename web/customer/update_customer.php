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

if (isset($_GET['customer_id'])) {
  $editing = true;
  $customer_id = intval($_GET['customer_id']);
  $edit_query = mysqli_query($conn, "SELECT * FROM customers WHERE customer_id = $customer_id");
  if ($edit_query && mysqli_num_rows($edit_query) > 0) {
    $edit_data = mysqli_fetch_assoc($edit_query);
  } else {
    $editing = false;
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  $password = !empty($_POST['password']) ? password_hash($_POST['password'], PASSWORD_BCRYPT) : null;
  $first_name = $_POST['first_name'];
  $last_name = $_POST['last_name'];

  $email = $_POST['email'];
  $date_birth = $_POST['date_birth'];
  $user_id = $_SESSION['user_id'] ?? null;

  if (isset($_POST['customer_id'])) {
    $customer_id = intval($_POST['customer_id']);

    if ($password) {
      $stmt = $conn->prepare("UPDATE customers SET  password=?, first_name=?, last_name=?,email=?, date_birth=?, updated_at=NOW(), updated_by=? WHERE customer_id=?");
      $stmt->bind_param("ssssssi", $password, $first_name, $last_name, $email, $date_birth, $user_id, $customer_id);
    } else {
      $stmt = $conn->prepare("UPDATE customers SET  first_name=?, last_name=?,  email=?, date_birth=?, updated_at=NOW(), updated_by=? WHERE customer_id=?");
      $stmt->bind_param("sssssi",  $first_name, $last_name, $email, $date_birth, $user_id, $customer_id);
    }

if ($stmt->execute()) {
    $_SESSION['success'] = "Customer updated successfully!";
    header("Location: customer.php");
    exit();
} else {
    $_SESSION['error'] = "Update failed: " . $stmt->error;
    header("Location: customer.php");
    exit();
}

  } else {
    $stmt = $conn->prepare("INSERT INTO customers ( password, first_name, last_name,  email, date_birth, created_at, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?)");
    $stmt->bind_param("sssssssi",  $password, $first_name, $last_name,  $email, $date_birth, $user_id);

    if ($stmt->execute()) {
      echo "<script>alert('Customer added successfully!'); window.location.href = 'customer.php';</script>";
      exit();
    } else {
      echo "<script>alert('Insert failed: " . addslashes($stmt->error) . "'); window.location.href = 'customer.php';</script>";
      exit();
    }
  }
}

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
<html lang="en">
<?php require_once(__DIR__ . '/../../head.php');
 ?>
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
    <?= $editing ? 'Update Customer' : 'Add Customer' ?>
  </h3>
</div>

                <form method="POST" action="">
                  <div class="card-body">
                    <?php if ($editing): ?>
                      <input type="hidden" name="customer_id" value="<?= $edit_data['customer_id'] ?>">
                    <?php endif; ?>

                    

                    <div class="form-group">
                      <label for="password"><?= $editing ? 'New Password (leave blank to keep current)' : 'Password' ?></label>
                      <input type="password" name="password" class="form-control" id="password" <?= $editing ? '' : 'required' ?>>
                    </div>

                    <div class="form-group">
                      <label for="first_name">Firstname</label>
                      <input type="text" name="first_name" class="form-control" value="<?= $editing ? htmlspecialchars($edit_data['first_name']) : '' ?>" required>
                    </div>

                    <div class="form-group">
                      <label for="last_name">Lastname</label>
                      <input type="text" name="last_name" class="form-control" value="<?= $editing ? htmlspecialchars($edit_data['last_name']) : '' ?>" required>
                    </div>

                   

                    <div class="form-group">
                      <label for="email">Email</label>
                      <input type="email" name="email" class="form-control" value="<?= $editing ? htmlspecialchars($edit_data['email']) : '' ?>">
                    </div>

                    <div class="form-group">
                      <label for="date_birth">Date of Birth</label>
                      <input type="date" name="date_birth" class="form-control" value="<?= $editing ? $edit_data['date_birth'] : '' ?>">
                    </div>
                  </div>

                  <div class="card-footer">
                    <button type="submit" class="btn btn-success"><?= $editing ? 'Update' : 'Submit' ?></button>
                  </div>
                </form>
              </div>
            </div>

            <div class="col-lg-8">
              <div class="card">
                <div class="card-header">
                  <h3 class="card-title">Customer</h3>
                </div>
                <div class="card-body">
                  <?php include_once('customer_table.php'); ?>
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


</body>
</html>
