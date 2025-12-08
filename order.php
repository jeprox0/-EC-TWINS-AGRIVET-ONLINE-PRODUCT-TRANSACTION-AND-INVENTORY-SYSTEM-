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
    header("Location: /eltwins_agrivet/customer_dashboard.php");
    exit();
}

// Get user data from session
$user_id = $_SESSION['user_id'] ?? null;
$user_type = $_SESSION['user_type'] ?? '';
$user_branch_id = $_SESSION['branch_id'] ?? null; // ✅ user's assigned branch

// --- Base SQL query ---
$query = "
SELECT 
    o.order_id,
    o.branch_id,
    b.name AS branch_name,
    o.customer_id,
    c.first_name AS customer_first_name,
    c.last_name AS customer_last_name,
    o.total_amount,
    o.address_id,
    o.order_status,
    o.created_at,
    o.updated_at,
    u1.username AS created_by_name,
    u2.username AS updated_by_name,
    CASE 
        WHEN o.created_by IN (SELECT customer_id FROM customers) THEN 'Online'
        ELSE 'Offline'
    END AS order_source
FROM 
    orders o
LEFT JOIN customers c ON o.customer_id = c.customer_id
LEFT JOIN users u1 ON o.created_by = u1.user_id
LEFT JOIN users u2 ON o.updated_by = u2.user_id
LEFT JOIN branches b ON o.branch_id = b.branch_id
";

// ✅ Employees only see orders from their own branch
if ($user_type === 'employee' && $user_branch_id) {
    $query .= " WHERE o.branch_id = " . intval($user_branch_id);
}

// ✅ Owners see all branches — no WHERE clause needed

$query .= "
ORDER BY 
    CASE o.order_status
        WHEN 'To Ship' THEN 1
        WHEN 'Shipped' THEN 2
        WHEN 'Delivered' THEN 3
        WHEN 'Cancelled' THEN 4
        ELSE 5
    END,
    o.created_at DESC
";

// Fetch all active riders
$riderQuery = $conn->query("
    SELECT rider_id, first_name, last_name 
    FROM riders 
    WHERE status = 'Active' 
    ORDER BY first_name ASC
");

// Execute query
$result = mysqli_query($conn, $query);
?>



<!DOCTYPE html>
<html lang="en">
<?php require_once('head.php'); ?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

<title>Orders</title>
<body class="hold-transition sidebar-mini">
  <div class="wrapper">
    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
  <script>
    alert("Order successfully deleted.");
  </script>
<?php endif; ?>

    <?php require_once('nav.php'); ?>
    <?php require_once('sidebar.php'); ?>

    <div class="content-wrapper">
      <div class="content-header">
        <div class="container-fluid">
          <div class="row mb-2">
            
          </div>
        </div>
      </div>

      <div class="content">
  <div class="container-fluid">
    <div class="col-lg-12">
      <div class="card">
        
       <div class="card-body">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div class="card-header d-flex align-items-center">
  <h3 class="card-title mb-0">
    <i class="fas fa-grip-vertical mr-2"></i> <!-- Four dots icon -->
    Order List
  </h3>
</div>
    <div class="d-flex align-items-center">
      <label for="orderSourceFilter" class="me-2 fw-semibold text-dark">
        Order Source:
      </label>
      <select id="orderSourceFilter" class="form-select form-select-sm rounded-pill shadow-sm border-0" style="min-width: 150px;">
        <option value="">All</option>
        <option value="Online" selected>Online</option>
        <option value="Offline">Offline</option>
      </select>
    </div>
  </div>
</div>

         <table id="user-table" class="table table-bordered table-striped">
    <thead class="thead-dark">
        <tr>
            <th>Order ID</th>
            <th>Customer Name</th>
            <th>Branch</th>
            <th>Total Amount</th>
            <th>Order Source</th>
            <th>Order Status</th>
            <th>Order Date</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($result && mysqli_num_rows($result) > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?= htmlspecialchars($row['order_id']) ?></td>
                   <td>
    <?= htmlspecialchars(
        !empty(trim($row['customer_first_name'] . ' ' . $row['customer_last_name'])) 
        ? $row['customer_first_name'] . ' ' . $row['customer_last_name'] 
        : 'Walk-in Customer'
    ) ?>
</td>

                    <td><?= htmlspecialchars($row['branch_name']) ?></td>
                    <td>₱<?= number_format($row['total_amount'], 2) ?></td>

                    <!--  Order Source -->
                    <td>
                        <span class="badge <?= $row['order_source'] === 'Online' ? 'bg-info' : 'bg-dark' ?>">
                            <?= htmlspecialchars($row['order_source']) ?>
                        </span>
                    </td>

                    <!-- Order Status -->
                    <td>
    <?php
    $status = $row['order_status'];
    $badgeClass = match ($status) {
        'To Ship'   => 'badge bg-warning text-dark',
        'Shipped'   => 'badge bg-primary',
        'Delivered' => 'badge bg-success',
        'Cancelled' => 'badge bg-danger',
        default     => 'badge bg-secondary'
    };
    ?>
    <span class="<?= $badgeClass ?>"><?= htmlspecialchars($status) ?></span>
</td>


                    <td><?= htmlspecialchars($row['created_at']) ?></td>

                    <td>

   <!-- ✅ Show Invoice Button Only for Online Orders -->
<?php if (strtolower($row['order_source']) === 'online'): ?>
    <a href="generate_invoice.php?order_id=<?= $row['order_id'] ?>" 
       class="btn btn-dark btn-sm btn-icon" 
       title="Print Invoice" 
       target="_blank">
        <i class="bi bi-printer"></i>
    </a>
<?php endif; ?>


                        
    <button class="btn btn-info btn-sm showAddressBtn"
            data-address-id="<?= $row['address_id'] ?>"
            data-order-id="<?= $row['order_id'] ?>">
        More info
    </button>


  <?php
$disabled = ($row['order_status'] === 'Cancelled' || $row['order_status'] === 'Shipped');
?>
<button type="button" 
    class="btn btn-success btn-sm deliverBtn <?= $disabled ? 'disabled' : '' ?>"
    data-order-id="<?= $row['order_id'] ?>"
    data-order-status="<?= $row['order_status'] ?>"
    data-branch-id="<?= $row['branch_id'] ?>"
    <?= $disabled ? 'disabled' : '' ?>>
    Deliver
</button>


    <a href="delete_order.php?order_id=<?= $row['order_id'] ?>" 
       class="btn btn-danger btn-sm" 
       onclick="return confirm('Are you sure?')">Delete</a>
</td>

                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="8" class="text-center">No orders found.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>


<!-- Delivery Modal -->
<div class="modal fade" id="deliveryModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Schedule Delivery</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="deliveryForm">
          <input type="hidden" name="order_id" id="modalOrderId">

          <div class="mb-3">
    <label for="riderName" class="form-label">Rider Name</label>
    <select class="form-control" name="rider_id" id="riderName" required>
        <option value="" selected disabled>-- Select Rider --</option>
        <?php while ($rider = $riderQuery->fetch_assoc()): ?>
            <option value="<?= $rider['rider_id'] ?>">
                <?= htmlspecialchars($rider['first_name'] . ' ' . $rider['last_name']) ?>
            </option>
        <?php endwhile; ?>
    </select>
</div>

          <div class="d-flex justify-content-end gap-2">
            
            <button type="submit" class="btn btn-success">Confirm</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>


<!-- Address Modal -->
<div class="modal fade" id="addressModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Order Information</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="addressDetails">
                <!-- Address details will be loaded here -->
            </div>
           
        </div>
    </div>
</div>


</div>
      </div>
    </div>
  </div>
</div>


    <?php require_once('footer.php'); ?>
  </div>

  <!-- REQUIRED SCRIPTS -->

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
  // Custom ordering for Order Status column
  $.fn.dataTable.ext.type.order['status-pre'] = function (data) {
    switch (data.trim()) {
      case 'To Ship':   return 1;
      case 'Shipped':   return 2;
      case 'Delivered': return 3;
      case 'Cancelled': return 4;
      default:          return 5;
    }
  };

  $("#user-table").DataTable({
    responsive: true,
    lengthChange: false,
    autoWidth: false,
    buttons: ["csv", "excel", "pdf", "print", "colvis"],
    columnDefs: [
      { targets: 4, type: 'status' } // 👈 Order Status column
    ],
    order: [[0, 'desc']] // 👈 sort by date column (newest first)
  }).buttons().container().appendTo('#user-table_wrapper .col-md-6:eq(0)');
});



 document.querySelectorAll('.showAddressBtn').forEach(button => {
    button.addEventListener('click', function () {
        const addressId = this.dataset.addressId;
        const orderId = this.dataset.orderId;

        fetch(`get_address.php?address_id=${addressId}&order_id=${orderId}`)
            .then(response => response.text())
            .then(data => {
                document.getElementById('addressDetails').innerHTML = data;
                const addressModal = new bootstrap.Modal(document.getElementById('addressModal'));
                addressModal.show();
            });
    });
});

document.addEventListener("DOMContentLoaded", function () {
    const deliveryModalEl = document.getElementById("deliveryModal");
    const deliveryModal = new bootstrap.Modal(deliveryModalEl);
    const deliveryForm = document.getElementById("deliveryForm");
    const modalOrderId = document.getElementById("modalOrderId");
    const riderSelect = document.getElementById("riderName"); //  Rider dropdown

    // Open modal on Deliver click
    document.querySelectorAll(".deliverBtn").forEach(button => {
        button.addEventListener("click", function () {
            const orderId = this.dataset.orderId;
            const status = this.dataset.orderStatus;
            const branchId = this.dataset.branchId; //  Get branch ID

            if (status === "To Ship") {
                modalOrderId.value = orderId;

                // Fetch riders for this branch
                fetch(`fetch_riders.php?branch_id=${branchId}`)
                    .then(res => res.json())
                    .then(data => {
                        // Clear previous options
                        riderSelect.innerHTML = '<option value="" selected disabled>-- Select Rider --</option>';
                        
                        // Populate riders
                        data.forEach(rider => {
                            const option = document.createElement('option');
                            option.value = rider.rider_id;
                            option.textContent = `${rider.first_name} ${rider.last_name}`;
                            riderSelect.appendChild(option);
                        });
                    })
                    .catch(err => {
                        console.error("Error fetching riders:", err);
                        riderSelect.innerHTML = '<option value="" selected disabled>No riders available</option>';
                    });

                deliveryModal.show();

            } else if (status === "Shipped") {
                if (confirm("This order is shipped. Mark as Delivered?")) {
                    updateOrderStatus(orderId, "Delivered");
                }
            } else {
                alert("Order is already delivered or completed.");
            }
        });
    });


    // Submit delivery form
    deliveryForm.addEventListener("submit", function (e) {
        e.preventDefault();
        let formData = new FormData(deliveryForm);
        formData.append("status", "Shipped");

        fetch("update_order_status.php", {
            method: "POST",
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            alert(data.message);
            if (data.success) {
                deliveryModal.hide(); //  Close modal with Bootstrap API
                location.reload();
            }
        })
        .catch(err => console.error("Error:", err));
    });

    function updateOrderStatus(orderId, newStatus) {
        fetch("update_order_status.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: "order_id=" + orderId + "&status=" + newStatus
        })
        .then(res => res.json())
        .then(data => {
            alert(data.message);
            if (data.success) location.reload();
        })
        .catch(err => console.error("Error:", err));
    }
});


//filter 
function applyFilter(defaultFilter = '') {
    const filter = defaultFilter || document.getElementById('orderSourceFilter').value;
    const rows = document.querySelectorAll('#user-table tbody tr');

    rows.forEach(row => {
        const sourceCell = row.querySelector('td:nth-child(5)'); // Order Source column
        if (!filter || sourceCell.textContent.trim() === filter) {
            row.style.display = '';
        } else {
            row.style.display = 'none'; 
        }
    });
}

document.getElementById('orderSourceFilter').addEventListener('change', function () {
    applyFilter();
});

//  Apply "Online" as default on page load
window.addEventListener('DOMContentLoaded', function () {
    applyFilter('Online');
});

  </script>
</body>
</html>
