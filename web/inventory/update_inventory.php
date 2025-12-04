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

if (isset($_GET['inventory_id'])) {
  $editing = true;
  $inventory_id = intval($_GET['inventory_id']);
  $edit_query = mysqli_query($conn, "SELECT * FROM inventory WHERE inventory_id = $inventory_id");
  if ($edit_query && mysqli_num_rows($edit_query) > 0) {
    $edit_data = mysqli_fetch_assoc($edit_query);
  } else {
    $editing = false;
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $branch_id       = intval($_POST['branch_id']);
    $supplier_id     = intval($_POST['supplier_id']); // ✅ Added supplier
    $product_id      = intval($_POST['product_id']);
    $stock_in_date   = $_POST['stock_in_date'] ?? null;
    $expiration_date = !empty($_POST['expiration_date']) ? $_POST['expiration_date'] : null;
    $quantity        = isset($_POST['quantity']) && is_numeric($_POST['quantity']) ? intval($_POST['quantity']) : 0;
    $user_id         = $_SESSION['user_id'] ?? null;

    // Get unit_type from products
    $prod_stmt = $conn->prepare("SELECT unit_type FROM products WHERE product_id = ?");
    $prod_stmt->bind_param("i", $product_id);
    $prod_stmt->execute();
    $prod_res = $prod_stmt->get_result();
    $prod_row = $prod_res->fetch_assoc();
    $unit_type = $prod_row['unit_type'] ?? null;
    $prod_stmt->close();

    if (isset($_POST['inventory_id'])) {
        // --- UPDATE LOGIC ---
        $inventory_id = intval($_POST['inventory_id']);

        // Get current quantity
        $current_qty_query = $conn->prepare("SELECT quantity FROM inventory WHERE inventory_id = ?");
        $current_qty_query->bind_param("i", $inventory_id);
        $current_qty_query->execute();
        $current_qty_result = $current_qty_query->get_result();

        if ($current_qty_result && $current_qty_result->num_rows > 0) {
            $row = $current_qty_result->fetch_assoc();
            $old_quantity = intval($row['quantity']);
            $new_quantity = $quantity;

            // --- Update inventory ---
            $stmt = $conn->prepare("
                UPDATE inventory 
                SET branch_id = ?, 
                    supplier_id = ?,        -- ✅ update supplier
                    product_id = ?, 
                    stock_in_date = ?, 
                    expiration_date = ?, 
                    quantity = ?, 
                    updated_at = NOW(), 
                    updated_by = ? 
                WHERE inventory_id = ?
            ");
            $stmt->bind_param(
                "iiissiii", 
                $branch_id,
                $supplier_id, 
                $product_id, 
                $stock_in_date, 
                $expiration_date, 
                $new_quantity, 
                $user_id, 
                $inventory_id
            );

            if ($stmt->execute()) {
                // Log adjustment into inventory_log
                $adjustment_qty = $new_quantity - $old_quantity;
                $log_stmt = $conn->prepare("
                    INSERT INTO inventory_log (
                        inventory_id, 
                        quantity, 
                        transaction_type, 
                        transaction_qty, 
                        action_timestamp, 
                        action_by
                    ) VALUES (?, ?, 'ADJUSTMENT', ?, NOW(), ?)
                ");
                $log_stmt->bind_param("iiii", 
                    $inventory_id, 
                    $new_quantity,
                    $adjustment_qty,
                    $user_id
                );
                $log_stmt->execute();
                $log_stmt->close();

             $_SESSION['flash']['success'] = 'Inventory record updated successfully!';
header("Location: inventory.php");
exit();

            } else {
               $_SESSION['flash']['error'] = 'Update failed: ' . $stmt->error;
header("Location: inventory.php");
exit();

            }

            $stmt->close();
        }
        $current_qty_query->close();

    } else {
        // --- INSERT LOGIC ---
        $stmt = $conn->prepare("
            INSERT INTO inventory (
                branch_id, supplier_id, product_id, stock_in_date, expiration_date, 
                quantity, quantity_reserved, quantity_sold, created_at, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, 0, 0, NOW(), ?)
        ");
        $stmt->bind_param(
            "iiissii", 
            $branch_id,
            $supplier_id, // ✅ insert supplier
            $product_id, 
            $stock_in_date, 
            $expiration_date, 
            $quantity, 
            $user_id
        );

        if ($stmt->execute()) {
            $inventory_id = $stmt->insert_id;

            // Log adjustment for new insert (inventory_log)
            $log_stmt = $conn->prepare("
                INSERT INTO inventory_log (
                    inventory_id, 
                    quantity, 
                    transaction_type, 
                    transaction_qty, 
                    action_timestamp, 
                    action_by
                ) VALUES (?, ?, 'ADJUSTMENT', ?, NOW(), ?)
            ");
            $log_stmt->bind_param("iiii", 
                $inventory_id, 
                $quantity,
                $quantity,
                $user_id
            );
            $log_stmt->execute();
            $log_stmt->close();

            echo "<script>alert('Inventory record added successfully!'); window.location.href = 'inventory.php';</script>";
            exit();
        } else {
            echo "<script>alert('Insert failed: " . addslashes($stmt->error) . "'); window.location.href = 'inventory.php';</script>";
            exit();
        }

        $stmt->close();
    }
}

// ✅ Fetch inventory with supplier info
$query = "
SELECT 
    i.inventory_id,
    i.branch_id,
    b.name AS branch_name,
    i.supplier_id,
    s.supplier_name,        -- ✅ fetch supplier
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
LEFT JOIN suppliers s ON i.supplier_id = s.supplier_id
LEFT JOIN products p ON i.product_id = p.product_id
LEFT JOIN users u1 ON i.created_by = u1.user_id
LEFT JOIN users u2 ON i.updated_by = u2.user_id
ORDER BY i.created_at DESC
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
    <?= $editing ? 'Update Inventory' : 'Add Inventory' ?>
  </h3>
</div>

<form method="POST" action="">
  <div class="card-body">
    <?php if ($editing): ?>
      <input type="hidden" name="inventory_id" value="<?= $edit_data['inventory_id'] ?>">
    <?php endif; ?>

    <!-- Branch -->
    <div class="form-group">
      <label for="branch_id">Branch</label>
      <select name="branch_id" class="form-control" required>
        <option value="">Select Branch</option>
        <?php
        $branches = mysqli_query($conn, "SELECT * FROM branches");
        while ($b = mysqli_fetch_assoc($branches)):
        ?>
          <option value="<?= $b['branch_id'] ?>" <?= $editing && $edit_data['branch_id'] == $b['branch_id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($b['name']) ?>
          </option>
        <?php endwhile; ?>
      </select>
    </div>

    <!-- Supplier -->
    <div class="form-group">
      <label for="supplier_id">Supplier</label>
      <select name="supplier_id" class="form-control" required>
        <option value="">Select Supplier</option>
        <?php
        $suppliers = mysqli_query($conn, "SELECT * FROM suppliers");
        while ($s = mysqli_fetch_assoc($suppliers)):
        ?>
          <option value="<?= $s['supplier_id'] ?>" <?= $editing && $edit_data['supplier_id'] == $s['supplier_id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($s['supplier_name']) ?>
          </option>
        <?php endwhile; ?>
      </select>
    </div>

    <!-- Product -->
    <div class="form-group">
      <label for="product_id">Product</label>
      <select name="product_id" class="form-control" required>
        <option value="">Select Product</option>
        <?php
        $products = mysqli_query($conn, "SELECT * FROM products");
        while ($p = mysqli_fetch_assoc($products)):
        ?>
          <option value="<?= $p['product_id'] ?>" <?= $editing && $edit_data['product_id'] == $p['product_id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($p['name']) ?>
          </option>
        <?php endwhile; ?>
      </select>
    </div>

    <!-- Stock In Date -->
    <div class="form-group">
      <label for="stock_in_date">Stock In Date</label>
      <input type="date" name="stock_in_date" class="form-control"
             value="<?= $editing ? htmlspecialchars($edit_data['stock_in_date']) : '' ?>" required>
    </div>

    <!-- Expiration Date -->
    <div class="form-group">
      <label for="expiration_date">Expiration Date</label>
      <input type="date" name="expiration_date" class="form-control"
             value="<?= ($editing && !empty($edit_data['expiration_date'])) 
                         ? htmlspecialchars($edit_data['expiration_date']) 
                         : '' ?>">
      <small class="form-text text-muted">Leave blank if not applicable</small>
    </div>

    <!-- Quantity -->
    <div class="form-group">
      <label for="quantity">Quantity</label>
      <input type="number" name="quantity" class="form-control" min="1"
             placeholder="Add quantity (e.g. 5)" 
             value="<?= $editing ? htmlspecialchars($edit_data['quantity']) : '' ?>" required>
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
                  <h3 class="card-title">Inventory</h3>
                </div>
                <div class="card-body">
                 <?php include_once('inventory_table.php'); ?>


                </div>
              </div>
            </div>

          </div>
        </div>
      </div>
    </div>
</div>
  <?php require_once(__DIR__ . '/../../footer.php'); ?></div>

</body>
</html>
