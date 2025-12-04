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
    $branch_id       = intval($_POST['branch_id']);
    $product_id      = intval($_POST['product_id']);
    $quantity        = intval($_POST['quantity']);       // number of sacks/boxes
    $stock_in_date   = $_POST['stock_in_date'] ?? date('Y-m-d'); 
    $expiration_date = $_POST['expiration_date'] ?: null; // optional
    $created_by      = $_SESSION['user_id'] ?? null;

    // ✅ Get unit info from products table
    $prod_stmt = $conn->prepare("SELECT unit_type, qty_per_unit FROM products WHERE product_id = ?");
    $prod_stmt->bind_param("i", $product_id);
    $prod_stmt->execute();
    $prod_result = $prod_stmt->get_result();
    $product = $prod_result->fetch_assoc();

    $unit_type    = $product ? $product['unit_type'] : 'sack';
    $qty_per_unit = $product ? intval($product['qty_per_unit']) : 0;

    // ✅ Calculate total (kg if sack, pcs if box)
    $total_qty = $quantity * $qty_per_unit;

    // ✅ Prevent duplicate entry for same product, branch, and expiration date
    $check_stmt = $conn->prepare("
        SELECT 1 
        FROM inventory 
        WHERE product_id = ? 
          AND branch_id = ? 
          AND (expiration_date = ? OR (expiration_date IS NULL AND ? IS NULL))
    ");
    $check_stmt->bind_param("iiss", $product_id, $branch_id, $expiration_date, $expiration_date);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

  if ($check_result->num_rows > 0) {
    $_SESSION['flash']['error'] = "Inventory entry for this product and branch already exists.";
    header("Location: inventory.php");
    exit();
}


// ✅ Insert into inventory
$stmt = $conn->prepare("
    INSERT INTO inventory (
        branch_id,
        supplier_id,
        product_id,
        stock_in_date,
        expiration_date,
        quantity,
        quantity_reserved,
        quantity_sold,
        created_at,
        created_by
    ) VALUES (?, ?, ?, ?, ?, ?, 0, 0, NOW(), ?)
");

    $expiration_date_param = !empty($expiration_date) ? $expiration_date : null;

 $stmt->bind_param(
    "iiissii",
    $branch_id,
    $_POST['supplier_id'],
    $product_id,
    $stock_in_date,
    $expiration_date_param,
    $quantity,
    $created_by
);
if ($stmt->execute()) {
    // ✅ Get the new inventory_id
    $inventory_id = $conn->insert_id;

    // ✅ Log the STOCK-IN transaction
    $log_stmt = $conn->prepare("
        INSERT INTO inventory_log (
            inventory_id,
            quantity,
            transaction_type,
            transaction_qty,
            action_timestamp,
            action_by
        ) VALUES (?, ?, 'STOCK-IN', ?, NOW(), ?)
    ");
    $log_stmt->bind_param("iiii", $inventory_id, $quantity, $quantity, $created_by);
    $log_stmt->execute();
    $log_stmt->close();

    $_SESSION['flash']['success'] = "Inventory entry added and logged successfully!";
    header("Location: inventory.php");
    exit();
} else {
    $_SESSION['flash']['error'] = "Insert failed: " . $stmt->error;
    header("Location: inventory.php");
    exit();
}
}

// Load branches
$branches = mysqli_query($conn, "SELECT branch_id, name FROM branches");

// Load products with unit info
$products = mysqli_query($conn, "
    SELECT product_id, name, unit_type, qty_per_unit 
    FROM products
");

// ✅ Load suppliers
$suppliers = mysqli_query($conn, "
    SELECT supplier_id, supplier_name 
    FROM suppliers
    WHERE status = 'active'  -- optional: only show active ones
    ORDER BY supplier_name ASC
");

// ✅ Define the SQL query using updated inventory schema
$query = "
SELECT 
    i.inventory_id,
    i.branch_id,
    b.name AS branch_name,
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
LEFT JOIN products p ON i.product_id = p.product_id
LEFT JOIN suppliers s ON i.supplier_id = s.supplier_id  -- ✅ join suppliers table
LEFT JOIN users u1 ON i.created_by = u1.user_id
LEFT JOIN users u2 ON i.updated_by = u2.user_id
ORDER BY i.created_at DESC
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
  <h3 class="card-title mb-0">Stock in</h3>
</div>

<!-- form start -->
<form method="POST" action="" enctype="multipart/form-data">
  <div class="card shadow-sm border-0 mb-4">
    <div class="card-body">

      <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
      <?php elseif ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
      <?php endif; ?>

      <div class="row g-3">

        <!-- Branch -->
        <div class="col-md-6 mb-3">
          <label for="branch_id" class="form-label fw-semibold mb-1 text-gray-800 text-base d-block">
            Branch <span class="text-danger">*</span>
          </label>
          <select name="branch_id" id="branch_id"
            class="form-select border-0 shadow-sm text-base py-2 px-3 rounded-lg 
                   focus:ring-2 focus:ring-green-500 focus:outline-none w-100" required>
            <option value="">-- Select Branch --</option>
            <?php while ($branch = mysqli_fetch_assoc($branches)): ?>
              <option value="<?= $branch['branch_id'] ?>"><?= htmlspecialchars($branch['name']) ?></option>
            <?php endwhile; ?>
          </select>
        </div>

        <!-- Supplier -->
        <div class="col-md-6 mb-3">
          <label for="supplier_id" class="form-label fw-semibold mb-1 text-gray-800 text-base d-block">
            Supplier <span class="text-danger">*</span>
          </label>
          <select name="supplier_id" id="supplier_id"
            class="form-select border-0 shadow-sm text-base py-2 px-3 rounded-lg 
                   focus:ring-2 focus:ring-green-500 focus:outline-none w-100" required>
            <option value="">-- Select Supplier --</option>
            <?php while ($supplier = mysqli_fetch_assoc($suppliers)): ?>
              <option value="<?= $supplier['supplier_id'] ?>">
                <?= htmlspecialchars($supplier['supplier_name']) ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <!-- Product -->
        <div class="col-md-6 mb-3">
          <label for="product_id" class="form-label fw-semibold mb-1 text-gray-800 text-base d-block">
            Product <span class="text-danger">*</span>
          </label>
          <select name="product_id" id="product_id"
            class="form-select border-0 shadow-sm text-base py-2 px-3 rounded-lg 
                   focus:ring-2 focus:ring-green-500 focus:outline-none w-100" required>
            <option value="">-- Select Product --</option>
            <?php while ($product = mysqli_fetch_assoc($products)): ?>
              <option value="<?= $product['product_id'] ?>" 
                      data-unit="<?= $product['unit_type'] ?>" 
                      data-qty="<?= $product['qty_per_unit'] ?>">
                <?= htmlspecialchars($product['name']) ?> (<?= $product['unit_type'] ?>)
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <!-- Unit Type -->
        <div class="col-md-6 mb-3">
          <label for="unit_type" class="form-label fw-semibold mb-1 text-gray-800 text-base d-block">Unit Type</label>
          <input type="text" name="unit_type" id="unit_type"
            class="form-control border-0 shadow-sm text-base py-2 px-3 rounded-lg 
                   focus:ring-2 focus:ring-green-500 focus:outline-none w-100"
            readonly>
        </div>

        <!-- Quantity -->
        <div class="col-md-6 mb-3">
          <label for="quantity" class="form-label fw-semibold mb-1 text-gray-800 text-base d-block">
            # of Units (Sacks / Boxes) <span class="text-danger">*</span>
          </label>
          <input type="number" name="quantity" id="quantity"
            class="form-control border-0 shadow-sm text-base py-2 px-3 rounded-lg 
                   focus:ring-2 focus:ring-green-500 focus:outline-none w-100"
            required min="1">
        </div>

        <!-- Qty per Unit -->
        <div class="col-md-6 mb-3">
          <label for="qty_per_unit" class="form-label fw-semibold mb-1 text-gray-800 text-base d-block">
            Quantity per Unit (kg or pcs)
          </label>
          <input type="number" name="qty_per_unit" id="qty_per_unit"
            class="form-control border-0 shadow-sm text-base py-2 px-3 rounded-lg 
                   focus:ring-2 focus:ring-green-500 focus:outline-none w-100"
            readonly>
        </div>

        <!-- Stock In Date -->
        <div class="col-md-6 mb-3">
          <label for="stock_in_date" class="form-label fw-semibold mb-1 text-gray-800 text-base d-block">
            Stock In Date <span class="text-danger">*</span>
          </label>
          <input type="date" name="stock_in_date" id="stock_in_date"
            class="form-control border-0 shadow-sm text-base py-2 px-3 rounded-lg 
                   focus:ring-2 focus:ring-green-500 focus:outline-none w-100"
            required>
        </div>

        <!-- Expiration Date -->
        <div class="col-md-6 mb-3">
          <label for="expiration_date" class="form-label fw-semibold mb-1 text-gray-800 text-base d-block">
            Expiration Date
          </label>
          <input type="date" name="expiration_date" id="expiration_date"
            class="form-control border-0 shadow-sm text-base py-2 px-3 rounded-lg 
                   focus:ring-2 focus:ring-green-500 focus:outline-none w-100"
            min="<?= $today ?>">
          <small class="text-muted">Optional: Leave blank if product has no expiration.</small>
        </div>

      </div>
    </div>

    <div class="card-footer text-end">
      <button type="submit" class="btn btn-success px-4">Submit</button>
    </div>
  </div>
</form>


                </div>
                <!-- /.card -->
              </div>
              <div class="col-lg-8">
                <div class="card">
                  <div class="card-header">
                    <h3 class="card-title">Inventory</h3>
                  </div>
                  <!-- /.card-header -->
                  <div class="card-body">
                   <?php include_once('inventory_table.php'); ?>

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
<script>
document.getElementById('product_id').addEventListener('change', function() {
    let selected = this.options[this.selectedIndex];
    document.getElementById('unit_type').value = selected.getAttribute('data-unit');
    document.getElementById('qty_per_unit').value = selected.getAttribute('data-qty');
});
</script>