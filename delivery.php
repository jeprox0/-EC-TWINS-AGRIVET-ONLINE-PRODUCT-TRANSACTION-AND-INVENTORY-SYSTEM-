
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

$user_id   = $_SESSION['user_id'] ?? null;
$user_type = $_SESSION['user_type'] ?? '';

// ✅ SQL to fetch deliveries with rider + creator/updater names + delivered_at
$query = "
    SELECT 
        d.delivery_id,
        d.order_id,
        d.rider_id,
        r.first_name,
        r.last_name,
        d.status,
        d.delivered_at,
        d.created_at,
        d.updated_at,
        o.address_id,
        a.address_line1,
        a.city
    FROM deliveries d
    LEFT JOIN riders r ON d.rider_id = r.rider_id
    LEFT JOIN orders o ON d.order_id = o.order_id
    LEFT JOIN customer_address a ON o.address_id = a.address_id
    ORDER BY d.created_at DESC
";



$result = mysqli_query($conn, $query);
if (!$result) {
    die("Query Failed: " . mysqli_error($conn));
}
?>


<!DOCTYPE html>
<html lang="en">
<?php require_once('head.php'); ?>
<body class="hold-transition sidebar-mini">
  <div class="wrapper">
    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
  <script>
    alert("Branch successfully deleted.");
  </script>
<?php endif; ?>

    <?php require_once('nav.php'); ?>
    <?php require_once('sidebar.php'); ?>

 <div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="d-flex justify-content-between align-items-center mb-3">

        <!-- Left: Title + icon -->
        <div class="d-flex align-items-center">
          <i class="fas fa-th-large mr-2"></i> 
          <h4 class="m-0">DELIVERIES</h4>
        </div>

        <!-- Right: Add Delivery Button -->
        <a href="insert_delivery.php" 
           class="btn mb-0"
           style="background:#4B5A3B; color:#FFFFFF; font-weight:bold;">
          + Delivery
        </a>

      </div>
    </div>
  </div>

  <div class="content">
    <div class="container-fluid">
      <div class="col-lg-12">
        <div class="card">
          <div class="card-body">

            <table id="user-table" class="table table-bordered table-striped">
              <thead class="thead-dark">
                <tr>
                  <th>Order ID</th>
                  <th>Rider</th>
                  <th>Address</th>
                  <th>Status</th>
                  <th>Shipped At</th>
                  <th>Delivered At</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($result && mysqli_num_rows($result) > 0): ?>
                  <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                      <td><?= htmlspecialchars($row['order_id']) ?></td>
                      <td>
                        <?= !empty($row['rider_id']) 
                            ? htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) 
                            : '' ?>
                      </td>
                      <td>
                        <?= htmlspecialchars($row['address_line1'] ?? '') ?>
                        <?= !empty($row['city']) ? ', ' . htmlspecialchars($row['city']) : '' ?>
                      </td>
                      <td>
                        <?php
                        $status = $row['status'];
                        $badgeClass = match ($status) {
                            'Shipped'   => 'badge bg-primary',
                            'Delivered' => 'badge bg-success',
                            default     => 'badge bg-secondary'
                        };
                        ?>
                        <span class="<?= $badgeClass ?>"><?= htmlspecialchars($status) ?></span>
                      </td>
                      <td>
                        <?= !empty($row['created_at']) ? date('Y-m-d H:i', strtotime($row['created_at'])) : '-' ?>
                      </td>
                      <td>
                        <?= !empty($row['delivered_at']) ? date('Y-m-d H:i', strtotime($row['delivered_at'])) : '-' ?>
                      </td>
                     <td>

  <!-- Update Rider Button -->
  <button type="button" 
          class="btn btn-primary btn-sm updateDeliveryBtn mb-1"
          data-delivery-id="<?= $row['delivery_id'] ?>"
          data-order-id="<?= $row['order_id'] ?>"
          data-rider-id="<?= $row['rider_id'] ?? '' ?>">
    Update
  </button>

  <?php if ($row['status'] === 'Shipped'): ?>
    <!-- Mark Delivered Button -->
    <button type="button"
            class="btn btn-success btn-sm deliverBtn"
            data-order-id="<?= $row['order_id'] ?>"
            data-rider-id="<?= $row['rider_id'] ?>"
    >
      Delivered
    </button>
  <?php else: ?>
    <button class="btn btn-secondary btn-sm" disabled>
      Completed
    </button>
  <?php endif; ?>

</td>

                    </tr>
                  <?php endwhile; ?>
                <?php else: ?>
                  <tr><td colspan="7" class="text-center">No deliveries found.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>

            <!-- Update Delivery Modal -->
            <div class="modal fade" id="updateDeliveryModal" tabindex="-1" aria-hidden="true">
              <div class="modal-dialog">
                <div class="modal-content">
                  <form id="updateDeliveryForm">
                    <div class="modal-header">
                      <h5 class="modal-title">Update Delivery</h5>
                      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                      <input type="hidden" name="delivery_id" id="modalDeliveryId">
                      <div class="mb-3">
                        <label for="modalRider" class="form-label">Delivery Rider</label>
                        <select name="rider_id" id="modalRider" class="form-control" required>
                          <option value="">-- Select Rider --</option>
                        </select>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="submit" class="btn btn-success">Save</button>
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

    // Mark as Delivered
document.querySelectorAll(".deliverBtn").forEach(button => {
  button.addEventListener("click", function () {

    let orderId = this.dataset.orderId;
    let riderId = this.dataset.riderId || 0;

    if (!confirm("Mark this order as Delivered?")) return;

    fetch("update_order_status.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded"
      },
      body: new URLSearchParams({
        order_id: orderId,
        rider_id: riderId,
        status: "Delivered"
      })
    })
    .then(res => res.json())
    .then(data => {
      alert(data.message);
      if (data.success) location.reload();
    })
    .catch(err => console.error("Error:", err));
  });
});

   $(function () {
  // Custom ordering for Delivery Status column
  $.fn.dataTable.ext.type.order['delivery-status-pre'] = function (data) {
    let text = data.replace(/<[^>]+>/g, '').trim(); // strip HTML tags
    switch (text) {
      case 'Shipped':   return 1;
      case 'Delivered': return 2;
      default:          return 3;
    }
  };

  $("#user-table").DataTable({
    responsive: true,
    lengthChange: false,
    autoWidth: false,
    buttons: ["csv", "excel", "pdf", "print", "colvis"],
    columnDefs: [
      { 
        targets: 3, // Status column
        type: 'delivery-status',
        render: function (data, type) {
          if (type === 'sort' || type === 'type') {
            return data.replace(/<[^>]+>/g, '').trim(); // return only text for sorting
          }
          return data; // display HTML normally
        }
      }
    ],
    order: [[3, 'asc']] // sort by Status column
  }).buttons().container().appendTo('#user-table_wrapper .col-md-6:eq(0)');
});


//update rider name

    document.addEventListener("DOMContentLoaded", function () {
  const updateModal = new bootstrap.Modal(document.getElementById("updateDeliveryModal"));
  const modalDeliveryId = document.getElementById("modalDeliveryId");
  const modalRider = document.getElementById("modalRider");
  const modalStatus = document.getElementById("modalStatus");

  // Open modal on Update button click
  document.querySelectorAll(".updateDeliveryBtn").forEach(button => {
    button.addEventListener("click", function () {
     modalDeliveryId.value = this.dataset.deliveryId;
const orderId = this.dataset.orderId;
const currentRiderId = this.dataset.riderId;

modalRider.innerHTML = '<option value="">Loading...</option>';

// Fetch riders for this order’s branch
fetch("fetch_riders_by_branch.php", {
  method: "POST",
  headers: { "Content-Type": "application/x-www-form-urlencoded" },
  body: "order_id=" + encodeURIComponent(orderId)
})
.then(res => res.json())
.then(data => {
  modalRider.innerHTML = '<option value="">-- Select Rider --</option>';
  if (data.length > 0) {
    data.forEach(rider => {
      const option = document.createElement("option");
      option.value = rider.rider_id;
      option.textContent = rider.name;
      if (rider.rider_id === currentRiderId) {
        option.selected = true; // Preselect if same rider
      }
      modalRider.appendChild(option);
    });
  } else {
    modalRider.innerHTML = '<option value="">No active riders in this branch</option>';
  }

  updateModal.show();
})
.catch(err => {
  console.error("Error fetching riders:", err);
  modalRider.innerHTML = '<option value="">Error loading riders</option>';
});

    });
  });

  // Handle form submit
  document.getElementById("updateDeliveryForm").addEventListener("submit", function (e) {
    e.preventDefault();
    let formData = new FormData(this);

    fetch("update_delivery.php", {
      method: "POST",
      body: formData
    })
    .then(res => res.json())
    .then(data => {
      alert(data.message);
      if (data.success) {
        updateModal.hide();
        location.reload();
      }
    })
    .catch(err => console.error("Error:", err));
  });
});


  </script>
</body>
</html>