<?php
session_start();
include_once __DIR__ . '/../../connect.php';

// Block access if not logged in
if (!isset($_SESSION['username'])) {
  header("Location: index.php");
  exit();
}

// Block customers from accessing
if ($_SESSION['user_type'] === 'customer') {
  header("Location: /eltwins_agrivet/customer_dashboard.php");
  exit();
}

$editing = false;
$edit_category = null;

// Handle POST form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $name = mysqli_real_escape_string($conn, $_POST['category_name']);
  $description = mysqli_real_escape_string($conn, $_POST['description']);

  if (isset($_POST['category_id'])) {
    // Update category
    $category_id = intval($_POST['category_id']);
    $stmt = $conn->prepare("UPDATE categories SET name = ?, description = ? WHERE category_id = ?");
    $stmt->bind_param("ssi", $name, $description, $category_id);
    
           if ($stmt->execute()) {
    $_SESSION['success'] = "category updated successfully!";
    header("Location: category.php");
    exit();
} else {
    $_SESSION['error'] = "Update failed: " . $stmt->error;
    header("Location: category.php");
    exit();
}
}

else {
    // Insert new category
    $stmt = $conn->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
    $stmt->bind_param("ss", $name, $description);

 
  if ($stmt->execute()) {
    $_SESSION['success'] = "category added successfully!";
    header("Location:  category.php");
    exit();
} else {
    $_SESSION['error'] = "Insert failed: " . $stmt->error;
    header("Location: category.php");
    exit();
}
}

}
// If editing, fetch the category data
if (isset($_GET['category_id'])) {
  $editing = true;
  $id = intval($_GET['category_id']);
  $result = mysqli_query($conn, "SELECT * FROM categories WHERE category_id = $id");
  if ($result && mysqli_num_rows($result) > 0) {
    $edit_category = mysqli_fetch_assoc($result);
  } else {
    $editing = false;
  }
}

// Fetch all categories
$result = mysqli_query($conn, "SELECT * FROM categories");

?>


<!DOCTYPE html>
<html lang="en">

<?php require_once(__DIR__ . '/../../head.php'); ?>
<head>
  <style type="text/css">
    
    .bg-green-500 { background-color: #28a745; }
.bg-green-600 { background-color: #218838; } /* slightly darker on hover */
  </style>
</head>
<body class="hold-transition sidebar-mini">
  <div class="wrapper">

  <?php require_once(__DIR__ . '/../../nav.php'); ?>
<?php require_once(__DIR__ . '/../../sidebar.php'); ?>
   <div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        
      </div>
    </div>
  </div>

  <div class="content">
    <div class="container-fluid">
      <div class="row">
        <!-- Left: Form -->
        <div class="col-lg-4">
          <div class="card card-primary">
            <div class="card-header text-white" style="background: linear-gradient(135deg, #2c3e50, #34495e);">
              <h3 class="card-title mb-0">Add Category</h3>
            </div>

            <form method="POST" action="">
              <div class="card-body">
                <?php if ($editing): ?>
                  <input type="hidden" name="category_id" value="<?= $edit_category['category_id'] ?>">
                <?php endif; ?>

                <div class="form-group">
                  <label for="name">Category Name</label>
                  <input type="text" name="category_name" class="form-control"
                    value="<?= $editing ? htmlspecialchars($edit_category['name']) : '' ?>" required>
                </div>

                <div class="form-group">
                  <label for="description">Description</label>
                  <textarea name="description" class="form-control" rows="3"><?= $editing ? htmlspecialchars($edit_category['description']) : '' ?></textarea>
                </div>
              </div>

              <div class="card-footer">
                <button type="submit" name="<?= $editing ? 'update' : 'submit' ?>" 
                    class="w-full bg-green-500 text-white py-2 rounded-md hover:bg-green-600 transition">
                    <?= $editing ? 'Submit' : 'Submit' ?>
                </button>
              </div>
            </form>
          </div>
        </div>

        <!-- Right: Table -->
        <div class="col-lg-8">
          <div class="card">
            <div class="card-header d-flex align-items-center">
  <h3 class="card-title mb-0">
    <i class="fas fa-grip-vertical mr-2"></i> <!-- Four dots icon -->
    Category List
  </h3>
</div>
 
            <div class="card-body">
              <table id="category-table" class="table table-bordered table-striped">
                <thead class="thead-dark">
                  <tr>
                    <th>Category Name</th>
                    <th>Description</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  if ($result && mysqli_num_rows($result) > 0) {
                    while ($row = mysqli_fetch_assoc($result)) {
                      echo "<tr>
                        <td>" . htmlspecialchars($row['name']) . "</td>
                        <td>" . htmlspecialchars($row['description']) . "</td>
                        <td>
                          <a href='category.php?category_id=" . $row['category_id'] . "' class='btn btn-primary btn-sm'>Update</a>
                          <a href='delete_category.php?category_id=" . $row['category_id'] . "' class='btn btn-danger btn-sm' onclick='return confirm(\"Are you sure you want to delete this category?\")'>Delete</a>
                        </td>
                      </tr>";
                    }
                  } else {
                    echo "<tr><td colspan='3'>No categories found.</td></tr>";
                  }
                  ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

      </div> <!-- /.row -->
    </div> <!-- /.container-fluid -->
  </div> <!-- /.content -->
</div> <!-- /.content-wrapper -->


<?php require_once(__DIR__ . '/../../footer.php'); ?>
  </div>
  
 <!-- REQUIRED SCRIPTS -->
<script src="<?= BASE_URL ?>plugins/jquery/jquery.min.js"></script>
<!-- Bootstrap 4 -->
<script src="<?= BASE_URL ?>plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="<?= BASE_URL ?>dist/js/adminlte.min.js"></script>
<!-- DataTables & Plugins -->
<script src="<?= BASE_URL ?>plugins/datatables/jquery.dataTables.min.js"></script>
<script src="<?= BASE_URL ?>plugins/datatables-bs4/js/dataTables.bootstrap4.min.js"></script>
<script src="<?= BASE_URL ?>plugins/datatables-responsive/js/dataTables.responsive.min.js"></script>
<script src="<?= BASE_URL ?>plugins/datatables-responsive/js/responsive.bootstrap4.min.js"></script>
<script src="<?= BASE_URL ?>plugins/datatables-buttons/js/dataTables.buttons.min.js"></script>
<script src="<?= BASE_URL ?>plugins/datatables-buttons/js/buttons.bootstrap4.min.js"></script>
<script src="<?= BASE_URL ?>plugins/jszip/jszip.min.js"></script>
<script src="<?= BASE_URL ?>plugins/pdfmake/pdfmake.min.js"></script>
<script src="<?= BASE_URL ?>plugins/pdfmake/vfs_fonts.js"></script>
<script src="<?= BASE_URL ?>plugins/datatables-buttons/js/buttons.html5.min.js"></script>
<script src="<?= BASE_URL ?>plugins/datatables-buttons/js/buttons.print.min.js"></script>
<script src="<?= BASE_URL ?>plugins/datatables-buttons/js/buttons.colVis.min.js"></script>


  <script>
    $(function () {
      $("#category-table").DataTable({
        "responsive": true,
        "lengthChange": false,
        "autoWidth": false,
        "buttons": [ "excel", "pdf", "print", "colvis"]
      }).buttons().container().appendTo('#category-table_wrapper .col-md-6:eq(0)');
    });
  </script>
</body>
</html>