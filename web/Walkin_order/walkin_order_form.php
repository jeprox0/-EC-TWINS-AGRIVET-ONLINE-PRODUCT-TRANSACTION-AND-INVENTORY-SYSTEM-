<?php
session_start();
include_once __DIR__ . '/../../connect.php';

// enable error reporting while debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Only employees/owners can encode walk-in orders
if (!isset($_SESSION['user_type']) || !in_array($_SESSION['user_type'], ['employee', 'owner'])) {
    header("Location: /eltwins_agrivet/customer_dashboard.php");
    exit();
}

// --- Ensure we have a branch_id for the logged-in user ---
// Try from session first
$user_branch_id = isset($_SESSION['branch_id']) && $_SESSION['branch_id'] !== '' ? (int)$_SESSION['branch_id'] : null;

// If not present, fetch from DB using user_id (and persist to session)
if (!$user_branch_id && isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT branch_id FROM users WHERE user_id = ? LIMIT 1");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $stmt->bind_result($db_branch_id);
    if ($stmt->fetch()) {
        $user_branch_id = (int)$db_branch_id;
        $_SESSION['branch_id'] = $user_branch_id; // store for future requests
    }
    $stmt->close();
}

// Helper: get branch name (used if we want to show disabled input)
function getBranchName($conn, $branch_id) {
    $stmt = $conn->prepare("SELECT name FROM branches WHERE branch_id = ? LIMIT 1");
    $stmt->bind_param("i", $branch_id);
    $stmt->execute();
    $stmt->bind_result($name);
    $result = null;
    if ($stmt->fetch()) $result = $name;
    $stmt->close();
    return $result;
}

// Fetch branches (for the select options)
$branches = $conn->query("SELECT branch_id, name FROM branches ORDER BY name");
if (!$branches) {
    // helpful during debugging
    die("DB error fetching branches: " . $conn->error);
}

// Fetch products with inventory (same as your query)
$products = $conn->query("
    SELECT 
        i.branch_id,
        i.product_id,
        p.name,
        p.price,
        p.price_per_qty,
        p.unit_type,
        p.qty_per_unit,
        i.quantity,
        i.expiration_date,
        c.name AS category_name
    FROM inventory i
    INNER JOIN products p ON i.product_id = p.product_id
    LEFT JOIN categories c ON p.category_id = c.category_id
    INNER JOIN (
        SELECT 
            branch_id, 
            product_id, 
            MIN(COALESCE(expiration_date, '9999-12-31')) AS nearest_exp
        FROM inventory
        WHERE quantity > 0
        GROUP BY branch_id, product_id
    ) sub 
      ON sub.branch_id = i.branch_id 
     AND sub.product_id = i.product_id 
     AND COALESCE(i.expiration_date, '9999-12-31') = sub.nearest_exp
    WHERE i.quantity > 0
    ORDER BY i.branch_id, p.name
");


if (!$products) {
    die("DB error fetching products: " . $conn->error);
}

// Build a JS-friendly map if you want to use it client-side (optional)
$productsByBranch = [];
while ($row = $products->fetch_assoc()) {
    $productsByBranch[(int)$row['branch_id']][] = $row;
}
$productsByBranchJson = json_encode($productsByBranch);
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <style type="text/css">
    
.receipt-container {
  background: #fff;
  border-radius: 10px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.08);
  max-width: 600px;
  margin: 0 auto;
  font-family: "Poppins", sans-serif;
}

.receipt-container table td,
.receipt-container table th {
  padding: 0.5rem;
}

.receipt-container hr {
  border-top: 2px solid #198754;
  opacity: 0.6;
}

.modal-header.bg-dark {
  background: linear-gradient(135deg, #000000, #1c1c1c);
  border-bottom: 3px solid #28a745; /* subtle green accent */
}


  </style>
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
        </div>
      </div>

      <div class="content">
        <div class="container-fluid">
         

          <div class="col-lg-12">
            <div class="card">
              
              <div class="card-body">
                <meta charset="UTF-8">
  <title>Walk-in Order Form</title>
  
</head>
<body>
  <div class="col-lg-12">
  <div class="card shadow-sm border-0">
    <div class="card-header" style="background: linear-gradient(90deg, #28a745, #f4a300); color: white;">
      <h4 class="mb-0"><i class="fas fa-seedling"></i> Record Walk-in Order</h4>
    </div>
    <div class="card-body" style="background-color: #f9fff5;">
  <form id="orderForm" onsubmit="submitOrder(event)">
  <!-- Branch Selection (auto-select but allow switching) -->
<div class="mb-3">
  <label for="branch_id" class="form-label fw-bold text-success">Branch</label>
  <select id="branch_id" name="branch_id" class="form-select border-success" required onchange="updateProducts()">
    <option value="">-- Select Branch --</option>
    <?php while ($b = $branches->fetch_assoc()): ?>
      <?php if ($_SESSION['user_type'] === 'employee' && (int)$b['branch_id'] !== (int)$user_branch_id): ?>
        <?php continue; // skip other branches ?>
      <?php endif; ?>

      <option value="<?= (int)$b['branch_id'] ?>"
        <?= ($user_branch_id == (int)$b['branch_id']) ? 'selected' : '' ?>>
        <?= htmlspecialchars($b['name']) ?>
      </option>
    <?php endwhile; ?>
  </select>
</div>


  <!-- Order Items Table -->
  <div class="mb-3">
    <h5 class="fw-bold text-warning"><i class="fas fa-shopping-basket"></i> Order Items</h5>
    <div class="table-responsive">
      <table class="table table-bordered align-middle text-center" id="orderItemsTable">
        <thead class="table-dark">
          <tr>
            <th>Product</th>
            <th>Unit</th>
            <th>Qty per Unit</th>
            <th>Order Type</th>
            <th>Quantity(kg/pc)</th>
            <th>Price per Unit (₱)</th>
            <th>Total (₱)</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody id="items"></tbody>
        <tfoot>
          <tr>
            <th colspan="6" class="text-end">Grand Total:</th>
            <th id="grandTotal">₱0.00</th>
            <th></th>
          </tr>
        </tfoot>
      </table>
    </div>
    <button type="button" class="btn btn-success" onclick="addItemRow()">
      <i class="fas fa-plus"></i> Add Item
    </button>
  </div>

  <!-- Submit -->
  <div class="text-end">
    <button type="submit" class="btn text-white px-4" style="background-color:#f4a300;">
      <i class="fas fa-check"></i> Submit
    </button>
  </div>
</form>
    </div>
  </div>
</div>

<!-- Receipt Modal -->
<div class="modal fade" id="receiptModal" tabindex="-1" aria-labelledby="receiptModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      
      <!-- Header with black background -->
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title fw-semibold" id="receiptModalLabel">Order Receipt</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <!-- Body -->
      <div class="modal-body" id="receiptContent">
        <!-- Receipt details will be inserted here -->
      </div>

      <!-- Footer -->
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" onclick="printReceipt()">Print Receipt</button>
      </div>
    </div>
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
let productsData = <?php echo json_encode($productsByBranch); ?>;

function updateProducts(selectElement) {
  const branchId = document.getElementById("branch_id").value;
  if (!selectElement) return; // safety check

  selectElement.innerHTML = "<option value=''>-- Select Product --</option>";

  if (productsData[branchId]) {
    productsData[branchId].forEach(p => {
      const option = document.createElement("option");
      option.value = p.product_id;
      option.textContent = `${p.name} [${p.category_name}] (Stock: ${p.quantity})`;

      option.dataset.price = p.price;              // price per whole unit
      option.dataset.price_per_qty = p.price_per_qty; // price per kg/pcs
      option.dataset.unit = p.unit_type;           // sack/box
      option.dataset.qty = p.qty_per_unit;

      selectElement.appendChild(option);
    });
  }
}


function addItemRow() {
  const container = document.getElementById("items");
  const rowId = 'item_' + Date.now();
  const row = document.createElement("tr");
  row.id = rowId;

  row.innerHTML = `
    <td>
      <select class="form-select product-select" name="product_id[]" required onchange="updateItemRow('${rowId}', this)">
        <option value="">-- Select Product --</option>
      </select>
    </td>
    <td><input type="text" name="unit[]" class="form-control" readonly></td>
    <td>
      <div class="input-group">
        <input type="number" name="qty_per_unit[]" class="form-control" readonly>
        <span class="input-group-text unit-label"></span>
      </div>
    </td>
    <td>
      <select name="order_type[]" class="form-select" onchange="updateRowTotal('${rowId}')">
        <option value="partial">Partial Unit</option>
        <option value="whole">Whole Unit</option>
      </select>
    </td>
    <td><input type="number" name="quantity[]" class="form-control" min="0.01" step="0.01" required oninput="updateRowTotal('${rowId}')"></td>
    <td><input type="number" name="price[]" class="form-control" step="0.01" required readonly></td>
    <td class="row-total">₱0.00</td>
    <td><button type="button" class="btn btn-danger" onclick="removeItemRow('${rowId}')">Remove</button></td>
  `;

  container.appendChild(row);

  // ✅ Populate products only for this new row
  const newSelect = row.querySelector(".product-select");
  updateProducts(newSelect);
}

 

function updateItemRow(rowId, select) {
  const row = document.getElementById(rowId);
  const option = select.options[select.selectedIndex];

  if (!option.value) return;

  const unitInput = row.querySelector("input[name='unit[]']");
  const qtyInput  = row.querySelector("input[name='qty_per_unit[]']");
  const unitLabel = row.querySelector(".unit-label");
  const priceInput = row.querySelector("input[name='price[]']");
  const orderType = row.querySelector("select[name='order_type[]']").value;

  // Set unit type (sack -> kg, box -> pcs)
  const unitType = option.dataset.unit;
  unitInput.value = unitType;
  unitLabel.textContent = unitType === 'sack' ? 'kg' : 'pcs';

  // Set qty per unit
  qtyInput.value = option.dataset.qty;

  // Set price depending on order type
  if (orderType === 'whole') {
    priceInput.value = option.dataset.price; // price per whole unit
  } else {
    priceInput.value = option.dataset.price_per_qty; // price per kg or per pc
  }

  // Update total
  updateRowTotal(rowId);
}

document.addEventListener("DOMContentLoaded", function () {
  addItemRow(); // automatically add 1 row on page load

  // ✅ When branch changes, refresh product dropdowns
  document.getElementById("branch_id").addEventListener("change", function () {
    document.querySelectorAll(".product-select").forEach(select => {
      updateProducts(select);
    });
  });
});


function updateRowTotal(rowId) {
  const row = document.getElementById(rowId);
  const quantity = parseFloat(row.querySelector("input[name='quantity[]']").value) || 0;
  const price = parseFloat(row.querySelector("input[name='price[]']").value) || 0;
  const orderType = row.querySelector("select[name='order_type[]']").value;
  const option = row.querySelector("select.product-select").selectedOptions[0];

  if (option) {
    row.querySelector("input[name='price[]']").value = orderType === 'whole' ? option.dataset.price : option.dataset.price_per_qty;
  }

  row.querySelector(".row-total").textContent = `₱${(quantity * parseFloat(row.querySelector("input[name='price[]']").value || 0)).toFixed(2)}`;
  updateGrandTotal();
}

function removeItemRow(rowId) {
  document.getElementById(rowId).remove();
  updateGrandTotal();
}

function updateGrandTotal() {
  let grandTotal = 0;
  document.querySelectorAll(".row-total").forEach(cell => {
    const value = parseFloat(cell.textContent.replace('₱','')) || 0;
    grandTotal += value;
  });
  document.getElementById("grandTotal").textContent = `₱${grandTotal.toFixed(2)}`;
}

async function submitOrder(event) {
  event.preventDefault();

  const branchSelect = document.getElementById("branch_id");
  const branch_id = branchSelect.value;
  const branch_name = branchSelect.selectedOptions[0].text;

  const rows = document.querySelectorAll("#items > tr");
  if (rows.length === 0) {
    alert("Please add at least one item before submitting.");
    return;
  }

  const items = [];
  let total = 0;
  let receiptRows = "";

  rows.forEach(row => {
    const productSelect = row.querySelector("select[name='product_id[]']");
    const product_id = productSelect.value;
    const product_name = productSelect.selectedOptions[0].text.split("(Stock:")[0].trim();
    const order_type = row.querySelector("select[name='order_type[]']").value;
    const quantity = parseFloat(row.querySelector("input[name='quantity[]']").value) || 0;
    const price = parseFloat(row.querySelector("input[name='price[]']").value) || 0;
    const totalItem = quantity * price;

    if (product_id && quantity > 0 && price > 0) {
      items.push({ product_id: parseInt(product_id), order_type, quantity, price });
      total += totalItem;

      receiptRows += `
        <tr>
          <td>${product_name}</td>
          <td>${quantity}</td>
          <td>₱${price.toFixed(2)}</td>
          <td>₱${totalItem.toFixed(2)}</td>
        </tr>
      `;
    }
  });

  if (items.length === 0) {
    alert("Please fill out all product fields properly.");
    return;
  }

  // ✅ 1. Submit order to backend first
  const orderData = { branch_id: parseInt(branch_id), items };

  try {
    const response = await fetch("walkin_order.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(orderData)
    });

    const result = await response.json();

    if (result.success) {
      // ✅ 2. Show receipt only after successful order submission
     const receiptHTML = `
  <div class="receipt-container p-4">
    <div class="text-center mb-3">
      <h3 class="fw-bold mb-0 text-center" style="color: #000; letter-spacing: 1px;">
  EL TWINS AGRIVET
</h3>

      <p class="text-muted mb-1">Your Trusted Partner in Livestock Care</p>
      <p class="small mb-0">Branch: <strong>${branch_name}</strong></p>
      <p class="small text-secondary">${new Date().toLocaleString()}</p>
      <hr class="mt-2 mb-3">
    </div>

    <table class="table table-sm table-borderless align-middle">
      <thead class="border-bottom fw-semibold">
        <tr>
          <td>Product</td>
          <td class="text-center">Qty</td>
          <td class="text-end">Price</td>
          <td class="text-end">Total</td>
        </tr>
      </thead>
      <tbody>
        ${receiptRows}
      </tbody>
      <tfoot class="border-top">
        <tr>
          <td colspan="3" class="text-end fw-semibold">Subtotal:</td>
          <td class="text-end">₱${total.toFixed(2)}</td>
        </tr>
        <tr>
          <td colspan="3" class="text-end fw-bold fs-5">Grand Total:</td>
          <td class="text-end fw-bold fs-5 text-success">₱${total.toFixed(2)}</td>
        </tr>
      </tfoot>
    </table>

    <div class="text-center mt-4">
      <p class="small text-secondary mb-1">Thank you for your purchase!</p>
      <p class="small text-muted mb-0">Please keep this receipt for your records.</p>
    </div>
  </div>
`;


      document.getElementById("receiptContent").innerHTML = receiptHTML;

      const modal = new bootstrap.Modal(document.getElementById("receiptModal"));
      modal.show();

      // ✅ Reset form after submission
      document.getElementById("orderForm").reset();
      document.getElementById("items").innerHTML = "";
      updateGrandTotal();

    } else {
      alert(result.message || "Failed to submit order.");
    }
  } catch (error) {
    console.error("Error submitting order:", error);
    alert("Something went wrong while submitting the order.");
  }
}

function printReceipt() {
  const content = document.getElementById("receiptContent").innerHTML;
  const printWindow = window.open("", "", "width=800,height=600");

  printWindow.document.write(`
    <html>
      <head>
        <title>Order Receipt</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
      </head>
      <body class="p-4">${content}</body>
    </html>
  `);
  printWindow.document.close();

  // Wait for the content to load before printing
  printWindow.onload = function () {
    printWindow.focus();
    printWindow.print();

    // Fallback: close when the user returns focus (e.g. after cancel)
    const closeTimer = setInterval(() => {
      if (printWindow.closed) {
        clearInterval(closeTimer);
      } else if (printWindow.document.hasFocus()) {
        printWindow.close();
        clearInterval(closeTimer);
      }
    }, 500);

    // Also close after printing completes
    printWindow.onafterprint = function () {
      printWindow.close();
    };
  };
}



</script>

</body>
</html>
