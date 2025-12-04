<?php
session_start();
include_once __DIR__ . '/../../connect.php';

// Restrict access: customers cannot perform transfers
if (!isset($_SESSION['username']) || (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'customer')) {
    header("Location: /eltwins_agrivet/customer_dashboard.php");
    exit();
}

$editing = false;
$edit_data = [];

$success = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $from_inventory_id = intval($_POST['from_inventory_id']);
    $to_inventory_id   = intval($_POST['to_inventory_id']);
    $quantity          = intval($_POST['quantity']);
    $notes             = $_POST['notes'] ?? null;
    $created_by        = $_SESSION['user_id'] ?? null;
    $user_role         = $_SESSION['user_type'] ?? 'staff';

    // Determine initial status based on user role
    $status = ($user_role === 'admin' || $user_role === 'manager') ? 'Completed' : 'Pending';

    // Validate inventory IDs
    if ($from_inventory_id === $to_inventory_id) {
        echo "<script>
            alert('Source and destination inventories cannot be the same.');
            window.location.href = 'transfers.php';
        </script>";
        exit();
    }

    // 🔍 Fetch product_id and available stock from source inventory
    $checkInv = $conn->prepare("
        SELECT product_id, quantity 
        FROM inventory 
        WHERE inventory_id = ?
    ");
    $checkInv->bind_param("i", $from_inventory_id);
    $checkInv->execute();
    $resultInv = $checkInv->get_result();
    $invRow = $resultInv->fetch_assoc();

    if (!$invRow) {
        echo "<script>
            alert('Source inventory not found.');
            window.location.href = 'transfers.php';
        </script>";
        exit();
    }

    $product_id = intval($invRow['product_id']);
    $available_qty = intval($invRow['quantity']);

    // Check available quantity
    if ($available_qty < $quantity) {
        echo "<script>
            alert('Not enough stock in source inventory.');
            window.location.href = 'transfers.php';
        </script>";
        exit();
    }

    // 🧩 Verify that destination inventory matches the same product
    $checkToInv = $conn->prepare("SELECT product_id FROM inventory WHERE inventory_id = ?");
    $checkToInv->bind_param("i", $to_inventory_id);
    $checkToInv->execute();
    $toInvRow = $checkToInv->get_result()->fetch_assoc();

    if (!$toInvRow) {
        echo "<script>
            alert('Destination inventory not found.');
            window.location.href = 'transfers.php';
        </script>";
        exit();
    }

    if (intval($toInvRow['product_id']) !== $product_id) {
        echo "<script>
            alert('Cannot transfer — destination inventory must be for the same product.');
            window.location.href = 'transfers.php';
        </script>";
        exit();
    }

    // Start transaction
    $conn->begin_transaction();

    try {
        // 1️⃣ Insert into transfers table
        $stmt = $conn->prepare("
            INSERT INTO transfers (
                from_inventory_id, to_inventory_id, product_id, quantity, notes, 
                status, created_by, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->bind_param("iiiissi", 
            $from_inventory_id, 
            $to_inventory_id, 
            $product_id, 
            $quantity, 
            $notes, 
            $status, 
            $created_by
        );
        $stmt->execute();
        $transfer_id = $conn->insert_id;

        // 2️⃣ If admin/manager → immediately process transfer
        if ($status === 'Completed') {
            // Deduct from source inventory
            $updateSource = $conn->prepare("
                UPDATE inventory 
                SET quantity = quantity - ?, updated_at = NOW()
                WHERE inventory_id = ?
            ");
            $updateSource->bind_param("ii", $quantity, $from_inventory_id);
            $updateSource->execute();

            // Add to destination inventory
            $updateDest = $conn->prepare("
                UPDATE inventory 
                SET quantity = quantity + ?, updated_at = NOW()
                WHERE inventory_id = ?
            ");
            $updateDest->bind_param("ii", $quantity, $to_inventory_id);
            $updateDest->execute();

            // Insert STOCK-OUT log for source
            $logOut = $conn->prepare("
                INSERT INTO inventory_log (
                    inventory_id, quantity, transaction_type, transaction_qty, action_timestamp, action_by
                ) VALUES (?, 
                    (SELECT quantity FROM inventory WHERE inventory_id = ?), 
                    'STOCK-OUT (TRANSFER)', ?, NOW(), ?)
            ");
            $logOut->bind_param("iiii", $from_inventory_id, $from_inventory_id, $quantity, $created_by);
            $logOut->execute();

            // Insert STOCK-IN log for destination
            $logIn = $conn->prepare("
                INSERT INTO inventory_log (
                    inventory_id, quantity, transaction_type, transaction_qty, action_timestamp, action_by
                ) VALUES (?, 
                    (SELECT quantity FROM inventory WHERE inventory_id = ?), 
                    'STOCK-IN (TRANSFER)', ?, NOW(), ?)
            ");
            $logIn->bind_param("iiii", $to_inventory_id, $to_inventory_id, $quantity, $created_by);
            $logIn->execute();
        }

        // Commit transaction
        $conn->commit();

        $_SESSION['flash']['success'] = "Transfer request created successfully!";
header("Location: transfers.php");
exit();


    } catch (Exception $e) {
        $conn->rollback();
        echo "<script>
            alert('Error: " . addslashes($e->getMessage()) . "');
            window.location.href = 'transfers.php';
        </script>";
        exit();
    }
}


// Load transfer list for display
$query = "
SELECT 
    t.transfer_id,
    t.quantity,
    t.status,
    t.notes,
    p.name AS product_name,
    u.username AS created_by_name,
    u2.username AS approved_by_name,
    i_from.inventory_id AS from_inv_id,
    i_to.inventory_id AS to_inv_id,
    b_from.name AS from_branch_name,
    b_to.name AS to_branch_name,
    t.created_at,
    t.approved_at
FROM transfers t
LEFT JOIN inventory i_from ON t.from_inventory_id = i_from.inventory_id
LEFT JOIN branches b_from ON i_from.branch_id = b_from.branch_id
LEFT JOIN inventory i_to ON t.to_inventory_id = i_to.inventory_id
LEFT JOIN branches b_to ON i_to.branch_id = b_to.branch_id
LEFT JOIN products p ON t.product_id = p.product_id
LEFT JOIN users u ON t.created_by = u.user_id
LEFT JOIN users u2 ON t.approved_by = u2.user_id
ORDER BY t.created_at DESC
";


$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">

<head>
  
</head>
<?php require_once(__DIR__ . '/../../head.php'); ?>
<body class="hold-transition sidebar-mini">
  <div class="wrapper">
<?php require_once(__DIR__ . '/../../nav.php'); ?>
<?php require_once(__DIR__ . '/../../sidebar.php'); ?>
    <div class="content-wrapper">
      <div class="content-header">
        <div class="container-fluid">
          <div class="row mb-2">
  
</div>

<div class="content">
  <div class="container-fluid">
    <div class="col-12">
      <div class="row">
        
        <!-- Full-width Landscape Form -->
       <div class="col-lg-12">
  <div class="card shadow-lg border-0" style="border-radius: 6px;">
<form method="POST" action="" id="transferForm">

  <!-- Header -->
  <div class="card-header text-white"
       style="background: linear-gradient(135deg, #2c3e50, #34495e); border-radius: 6px 6px 0 0;">
    <h5 class="mb-0"><?= $editing ? 'Update Transfer' : 'Request Product Transfer' ?></h5>
  </div>


              <!-- Inventory Selection Modal -->
<div class="modal fade" id="inventoryModal" tabindex="-1" aria-labelledby="inventoryModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title" id="inventoryModalLabel">Select Inventory</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body">
        <table id="inventory-table" class="table table-bordered table-striped align-middle">
          <thead class="table-dark">
            <tr>
              <th>#</th>
              <th>Branch</th>
              <th>Product</th>
              <th>Unit Type</th>
              <th>Qty (Units)</th>
              <th>Qty per Unit</th>
              <th>Total Stock</th>
              <th>Exp. Date</th>
             
              <th>Action</th>
            </tr>
          </thead>
          <tbody id="inventory-table-body">
            <tr><td colspan="12" class="text-center">Select a branch to load inventory...</td></tr>
          </tbody>
        </table>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

  <!-- Body -->
  <div class="card-body" style="background-color: #f9fafb;">
    <div class="row g-3">

      <!-- Select Branch (Filter) -->
      <div class="col-md-6 col-lg-4">
        <label for="branch_id" class="form-label fw-semibold">From Branch</label>
        <select name="branch_id" id="branch_id" class="form-select border-0 shadow-sm" required>
          <option value="">-- Select Branch --</option>
          <?php
          $branch_query = mysqli_query($conn, "SELECT branch_id, name FROM branches WHERE status = 'Active'");
          while ($branch = mysqli_fetch_assoc($branch_query)): ?>
            <option value="<?= $branch['branch_id'] ?>"><?= htmlspecialchars($branch['name']) ?></option>
          <?php endwhile; ?>
        </select>
      </div>

    <!-- From Inventory (modal picker) -->
<div class="col-md-6 col-lg-4">
  <label for="from_inventory_display" class="form-label fw-semibold">From Inventory</label>
  <div class="input-group">
    <input type="text" id="from_inventory_display" 
           class="form-control border-0 shadow-sm" 
           placeholder="Select from inventory..." readonly required>
    <button type="button" class="btn btn-outline-secondary" 
            data-bs-toggle="modal" data-bs-target="#inventoryModal" id="openInventoryModal">
      Select
    </button>
  </div>
  <!-- Hidden inputs for actual form values -->
  <input type="hidden" name="from_inventory_id" id="from_inventory_id">
  <input type="hidden" name="product_id" id="product_id">
</div>


     <!-- To Inventory -->
<div class="col-md-6 col-lg-4">
  <label for="to_inventory_id" class="form-label fw-semibold">To Branch Inventory</label>
  <select name="to_inventory_id" id="to_inventory_id" class="form-select border-0 shadow-sm" required>
    <option value="">-- Select From Branch First --</option>
  </select>
</div>


      <!-- Product (auto-filled later if you want) -->
      <input type="hidden" name="product_id" id="product_id">

      <!-- Quantity -->
      <div class="col-md-6 col-lg-4">
        <label for="quantity" class="form-label fw-semibold">Quantity</label>
        <input type="number" min="1" name="quantity" class="form-control border-0 shadow-sm" required>
      </div>

      <!-- Notes -->
      <div class="col-12">
        <label for="notes" class="form-label fw-semibold">Reason for transfer (Optional)</label>
        <textarea name="notes" id="notes" class="form-control border-0 shadow-sm" rows="2"></textarea>
      </div>

    </div>
  </div>

  <!-- Footer -->
  <div class="card-footer text-end" style="background-color: #f4f6f9; border-radius: 0 0 6px 6px;">
    <button type="submit" class="btn btn-success px-4 shadow-sm">
      <?= $editing ? 'Update Transfer' : 'Submit' ?>
    </button>
  </div>
</form>



  </div>
</div>

        
      </div>
    </div>
  </div>
</div>
                </div>
              </div>

              <div class="col-12">
                <div class="card">
                   <div class="card-header d-flex align-items-center">
  <h3 class="card-title mb-0">
    <i class="fas fa-grip-vertical mr-2"></i> <!-- Four dots icon -->
    Transfer List
  </h3>
</div>
                  <div class="card-header">
                   
                  </div>
                  <div class="card-body">
                  <table id="transfer-table" class="table table-bordered table-striped align-middle">
  <thead class="thead-dark">
    <tr>
      <th>From Branch</th>
      <th>To Branch</th>
      <th>Product</th>
      <th>Quantity</th>
      <th>Status</th>
      <th>Requested By</th>
      <th>Approved By</th>
      <th>Reason for transfer</th>
      <th>Date & Time</th>
      <th>Action</th>
    </tr>
  </thead>
  <tbody>
    <?php
    // ✅ Get logged-in user info
    $current_user_type = $_SESSION['user_type'] ?? 'employee';

    if ($result && mysqli_num_rows($result) > 0):
      while ($row = mysqli_fetch_assoc($result)):

       // Determine status display and badge class
$statusText = $row['status'] ?: 'Rejected'; // If status is blank, show 'Rejected'

$statusClass = match ($statusText) {
    'Pending'    => 'badge bg-warning text-dark',
    'In-Transit' => 'badge bg-info text-dark',
    'Completed'  => 'badge bg-primary',
    'Rejected'   => 'badge bg-danger',
    'Cancelled'  => 'badge bg-secondary',
    default      => 'badge bg-light text-dark'
};

// Only owners can act
$canAct = ($current_user_type === 'owner');

echo "<tr>
  <td>" . htmlspecialchars($row['from_branch_name'] ?? '') . "</td>
  <td>" . htmlspecialchars($row['to_branch_name'] ?? '') . "</td>
  <td>" . htmlspecialchars($row['product_name']) . "</td>
  <td>" . intval($row['quantity']) . "</td>
  <td><span class='$statusClass'>" . htmlspecialchars($statusText) . "</span></td>
  <td>" . htmlspecialchars($row['created_by_name'] ?? '—') . "</td>
  <td>" . htmlspecialchars($row['approved_by_name'] ?? '—') . "</td>
  <td>" . htmlspecialchars($row['notes'] ?? '') . "</td>
  <td>" . htmlspecialchars(date('Y-m-d h:i A', strtotime($row['created_at']))) . "</td>
  <td>";


        // ✅ Show buttons depending on status
        if ($row['status'] === 'Pending') {
            if ($canAct) {
                echo "
<a href='approve_transfer.php?action=accept&transfer_id=" . intval($row['transfer_id']) . "' 
   class='btn btn-sm btn-success me-1 approve-transfer'>
   Approve
</a>
<a href='approve_transfer.php?action=reject&transfer_id=" . intval($row['transfer_id']) . "' 
   class='btn btn-sm btn-danger reject-transfer'>
   Reject
</a>
                ";
            } else {
                echo "
                  <button class='btn btn-sm btn-success me-1' disabled title='Only owners can perform actions'>Approve</button>
                  <button class='btn btn-sm btn-danger' disabled title='Only owners can perform actions'>Reject</button>
                ";
            }
        } elseif ($row['status'] === 'In-Transit') {
            if ($canAct) {
               echo "
<a href='approve_transfer.php?action=complete&transfer_id=" . intval($row['transfer_id']) . "' 
   class='btn btn-sm btn-primary me-1 complete-transfer'>
   Complete
</a>
<a href='approve_transfer.php?action=cancel&transfer_id=" . intval($row['transfer_id']) . "' 
   class='btn btn-sm btn-danger cancel-transfer'>
   Cancel
</a>
                ";
            } else { 
                echo "
                  <button class='btn btn-sm btn-primary me-1' disabled title='Only owners can perform actions'>Complete</button>
                  <button class='btn btn-sm btn-danger' disabled title='Only owners can perform actions'>Cancel</button>
                ";
            }
        } else {
            // ✅ Completed / Cancelled / Rejected → icons
            if ($row['status'] === 'Completed') {
                echo "<span class='text-success fw-bold' title='Transfer completed'>&#10004;</span>";
            } else {
                echo "<span class='text-danger fw-bold' title='No action available'>&#10060;</span>";
            }
        }

        echo "</td></tr>";

      endwhile;
    else:
      echo "<tr><td colspan='10' class='text-center'>No transfer records found.</td></tr>";
    endif;
    ?>
  </tbody>
</table>






                  </div>
                </div>
              </div>
            </div>

 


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
<!-- Bootstrap 5 CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- Bootstrap 5 Bundle JS (includes Popper) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>


  <script>
   $(function () {
      $("#transfer-table").DataTable({
        "responsive": true,
        "lengthChange": false,
        "autoWidth": false,
        "buttons": ["csv", "excel", "pdf", "print", "colvis"]
      }).buttons().container().appendTo('#transfer-table_wrapper .col-md-6:eq(0)');
    });


  </script>

  <script>
document.getElementById('branch_id').addEventListener('change', function() {
  const branchId = this.value;
  const fromInventorySelect = document.getElementById('from_inventory_id');

  fromInventorySelect.innerHTML = '<option>Loading...</option>';

  if (!branchId) {
    fromInventorySelect.innerHTML = '<option value="">-- Select Branch First --</option>';
    return;
  }

  fetch('get_inventories.php?branch_id=' + branchId)
    .then(response => response.json())
    .then(data => {
      fromInventorySelect.innerHTML = '<option value="">-- Select Inventory --</option>';
      data.forEach(inv => {
        const option = document.createElement('option');
        option.value = inv.inventory_id;
        option.textContent = `${inv.product_name} (Qty: ${inv.quantity})`;
        option.dataset.productId = inv.product_id; // save product_id for later
        fromInventorySelect.appendChild(option);
      });
    })
    .catch(err => {
      console.error(err);
      fromInventorySelect.innerHTML = '<option value="">Error loading inventory</option>';
    });
});

// Optional: auto-set hidden product_id when selecting from inventory
document.getElementById('from_inventory_id').addEventListener('change', function() {
  const selectedOption = this.options[this.selectedIndex];
  document.getElementById('product_id').value = selectedOption.dataset.productId || '';
});


const branchSelect = document.getElementById('branch_id');
const inventoryTableBody = document.getElementById('inventory-table-body');

branchSelect.addEventListener('change', () => {
  const branchId = branchSelect.value;
  inventoryTableBody.innerHTML = '<tr><td colspan="12" class="text-center">Loading...</td></tr>';

  if (!branchId) {
    inventoryTableBody.innerHTML = '<tr><td colspan="12" class="text-center">Select a branch first.</td></tr>';
    return;
  }

  fetch('get_branch_inventory_table.php?branch_id=' + branchId)
    .then(response => response.json())
    .then(data => {
      if (!data.length) {
        inventoryTableBody.innerHTML = '<tr><td colspan="12" class="text-center">No inventory records found for this branch.</td></tr>';
        return;
      }

      inventoryTableBody.innerHTML = '';
      data.forEach((inv, index) => {
  const unitLabel = inv.unit_type === 'sack' ? 'kg' : 'pcs';
  const row = `
    <tr>
      <td>${inv.inventory_id}</td>
      <td>${inv.branch_name}</td>
      <td>${inv.product_name}</td>
      <td>${inv.unit_type}</td>
      <td>${inv.quantity}</td>
      <td>${inv.qty_per_unit} ${unitLabel}</td>
      <td>${inv.total_stock} ${unitLabel}</td>
      <td>${inv.expiration_date || 'N/A'}</td>
    
      <td>
        <button type="button" class="btn btn-success btn-sm select-inventory"
          data-id="${inv.inventory_id}"
          data-name="${inv.product_name}"
          data-product="${inv.product_id}"
          data-bs-dismiss="modal">Select</button>
      </td>
    </tr>`;
  inventoryTableBody.insertAdjacentHTML('beforeend', row);
});

    })
    .catch(err => {
      console.error(err);
      inventoryTableBody.innerHTML = '<tr><td colspan="12" class="text-center">Error loading inventory.</td></tr>';
    });
});

// Handle selecting inventory
document.addEventListener('click', (e) => {
  if (e.target.classList.contains('select-inventory')) {
    const invId = e.target.dataset.id;
    const productName = e.target.dataset.name;
    const productId = e.target.dataset.product;

    document.getElementById('from_inventory_id').value = invId;
    document.getElementById('product_id').value = productId;
    document.getElementById('from_inventory_display').value = productName;

    // Optional feedback
    console.log('Selected inventory:', invId, productName);
  }
});

document.addEventListener('DOMContentLoaded', () => {
  const branchSelect = document.getElementById('branch_id');
  const toInventorySelect = document.getElementById('to_inventory_id');

  branchSelect.addEventListener('change', () => {
    const branchId = branchSelect.value;

    if (!branchId) {
      toInventorySelect.innerHTML = '<option value="">-- Select From Branch First --</option>';
      return;
    }

    fetch(`fetch_inventories_except_branch.php?branch_id=${branchId}`)
      .then(res => res.json())
      .then(data => {
        toInventorySelect.innerHTML = '';

        if (data.length === 0) {
          toInventorySelect.innerHTML = '<option value="">No available inventories</option>';
          return;
        }

        data.forEach(inv => {
          const opt = document.createElement('option');
          opt.value = inv.inventory_id;
          opt.textContent = `${inv.branch_name} - ${inv.product_name}`;
          toInventorySelect.appendChild(opt);
        });
      })
      .catch(err => {
        console.error('Error loading inventories:', err);
        toInventorySelect.innerHTML = '<option value="">Error fetching data</option>';
      });
  });
});

document.querySelectorAll('.approve-transfer').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.preventDefault();
        const url = this.href;
        Swal.fire({
            title: 'Approve this transfer?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes',
            cancelButtonText: 'Cancel',
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = url;
            }
        });
    });
});

document.querySelectorAll('.reject-transfer').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.preventDefault();
        const url = this.href;
        Swal.fire({
            title: 'Reject this transfer request?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, reject',
            cancelButtonText: 'Cancel',
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = url;
            }
        });
    });
});

document.querySelectorAll('.complete-transfer').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.preventDefault();
        const url = this.href;
        Swal.fire({
            title: 'Complete this transfer?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, complete',
            cancelButtonText: 'Cancel',
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = url;
            }
        });
    });
});

document.querySelectorAll('.cancel-transfer').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.preventDefault();
        const url = this.href;
        Swal.fire({
            title: 'Cancel this in-transit transfer?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, cancel',
            cancelButtonText: 'Keep',
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = url;
            }
        });
    });
});
</script>

</body>
</html>