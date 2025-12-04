<?php
session_start();
include_once "connect.php";

// Ensure the user is logged in
if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

// Prevent customers from accessing this page
if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'customer') {
    header("Location: customer_dashboard.php");
    exit();
}

// Get user data from session
$user_id = $_SESSION['user_id'] ?? null;
$user_type = $_SESSION['user_type'] ?? '';

// SQL to fetch order items with product name, customer name, and creator/updater usernames
$query = "
SELECT 
    oi.item_id,
    oi.product_id,
    p.name AS product_name,
    oi.customer_id,
    c.first_name AS customer_first_name,
    c.last_name AS customer_last_name,
    c.address AS customer_address, -- fetch address from customers
    oi.payment_status,
    oi.price,
    oi.quantity,
    oi.created_at,
    oi.updated_at,
    u1.username AS created_by_name,
    u2.username AS updated_by_name
FROM 
    order_items oi
LEFT JOIN products p ON oi.product_id = p.product_id
LEFT JOIN customers c ON oi.customer_id = c.customer_id
LEFT JOIN users u1 ON oi.created_by = u1.user_id
LEFT JOIN users u2 ON oi.updated_by = u2.user_id
ORDER BY oi.created_at DESC
";


$result = mysqli_query($conn, $query);
?>


<!DOCTYPE html>
<html lang="en">
<?php require_once('head.php'); ?>
<body class="hold-transition sidebar-mini">
  <div class="wrapper">
    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
  <script>
    alert("Customer successfully deleted.");
  </script>
<?php endif; ?>

    <?php require_once('nav.php'); ?>
    <?php require_once('sidebar.php'); ?>

    <div class="content-wrapper">
      <div class="content-header">
        <div class="container-fluid">
          <div class="row mb-2">
            <div class="col-sm-6">
              <h1 class="m-0">Orders</h1>
            </div>
          </div>
        </div>
      </div>

      <div class="content">
  <div class="container-fluid">
    <div class="col-lg-12">
      <div class="card">
        <div class="card-header">
          <h3 class="card-title">Order Item Records</h3>
        </div>
        <div class="card-body">
          <table id="user-table" class="table table-bordered table-striped">
    <thead>
        <tr>
         
            <th>Product Name</th>
            <th>Customer Name</th>
            <th>Address</th>
            <th>Payment Status</th>
            <th>Total Price</th>
            <th>Quantity</th>
            <th>Created At</th>
            <th>Created By</th>
            <th>Updated At</th>
            <th>Updated By</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($result && mysqli_num_rows($result) > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                  
                    <td><?= htmlspecialchars($row['product_name']) ?></td>
                    <td><?= htmlspecialchars($row['customer_first_name'] . ' ' . $row['customer_last_name']) ?></td>
                    <td><?= htmlspecialchars($row['customer_address']) ?></td>
                    <td>
                        <?php if ($row['payment_status'] === 'Paid'): ?>
                            <span class="badge badge-success">Paid</span>
                        <?php else: ?>
                            <span class="badge badge-warning">Pending</span>
                        <?php endif; ?>
                    </td>
                    <td>₱<?= number_format($row['price'] * $row['quantity'], 2) ?></td>

                    <td><?= $row['quantity'] ?></td>
                    <td><?= $row['created_at'] ?></td>
                    <td><?= $row['created_by_name'] ?? 'N/A' ?></td>
                    <td><?= $row['updated_at'] ?></td>
                    <td><?= $row['updated_by_name'] ?? 'N/A' ?></td>
                    <td>
                        <a href="update_order_item.php?item_id=<?= $row['item_id'] ?>" class="btn btn-primary btn-sm">Update</a>
                        <a href="delete_order_item.php?item_id=<?= $row['item_id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure?')">Delete</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="12" class="text-center">No order items found.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

</div>
      </div>
    </div>
  </div>
</div>
</div>

    <?php require_once('footer.php'); ?>
  </div>

  <!-- REQUIRED SCRIPTS -->
  <script src="plugins/jquery/jquery.min.js"></script>
  <script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="dist/js/adminlte.min.js"></script>
  <script src="plugins/datatables/jquery.dataTables.min.js"></script>
  <script src="plugins/datatables-bs4/js/dataTables.bootstrap4.min.js"></script>
  <script src="plugins/datatables-responsive/js/dataTables.responsive.min.js"></script>
  <script src="plugins/datatables-buttons/js/dataTables.buttons.min.js"></script>
  <script src="plugins/datatables-buttons/js/buttons.bootstrap4.min.js"></script>
  <script>
    $(function () {
      $("#user-table").DataTable({
        "responsive": true,
        "lengthChange": false,
        "autoWidth": false,
        "buttons": ["csv", "excel", "pdf", "print", "colvis"]
      }).buttons().container().appendTo('#user-table_wrapper .col-md-6:eq(0)');
    });
  </script>
</body>
</html>
