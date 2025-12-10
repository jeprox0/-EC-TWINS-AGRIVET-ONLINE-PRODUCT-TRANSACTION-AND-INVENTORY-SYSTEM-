<?php
session_start();
include_once "connect.php";

if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'customer') {
    header("Location: customer_dashboard.php");
    exit();
}

// Fetch branches
$branchResult = $conn->query("SELECT branch_id, name FROM branches ORDER BY name ASC");
$branches = [];
while ($b = $branchResult->fetch_assoc()) {
    $branches[] = $b;
}

// Date filters
$startDate = $_GET['start'] ?? date('Y-m-01');
$endDate   = $_GET['end'] ?? date('Y-m-t');
$selectedBranches = $_GET['branch'] ?? [];
if (!is_array($selectedBranches)) $selectedBranches = [$selectedBranches];

$selectedSources = $_GET['source'] ?? [];
if (!is_array($selectedSources)) $selectedSources = [$selectedSources];

$selectedProducts = $_GET['product'] ?? [];
if (!is_array($selectedProducts)) $selectedProducts = [$selectedProducts];


// ✅ Query based on order_items
$sql = "
    SELECT 
        b.name AS branch_name,
        p.name AS product_name,
        CASE 
            WHEN o.customer_id IS NULL THEN 'Offline'
            ELSE 'Online'
        END AS order_source,
        SUM(oi.quantity) AS total_quantity,
        SUM(oi.price * oi.quantity) AS total_sales
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.order_id
    JOIN products p ON oi.product_id = p.product_id
    JOIN branches b ON oi.branch_id = b.branch_id
    WHERE o.order_date BETWEEN ? AND ?
      AND o.order_status NOT IN ('Cancelled', 'To Ship')
";

// Bind parameters
$params = [$startDate, $endDate];
$types = "ss";

// Add branch filter if selected
if (!empty($selectedBranches)) {
    $placeholders = implode(',', array_fill(0, count($selectedBranches), '?'));
    $sql .= " AND oi.branch_id IN ($placeholders)";
    $types .= str_repeat('i', count($selectedBranches));
    $params = array_merge($params, $selectedBranches);
}

// ✅ Filter by source (Online / Offline)
if (!empty($selectedSources)) {
    $sourceConditions = [];
    foreach ($selectedSources as $src) {
        if (strtolower($src) === 'online') {
            $sourceConditions[] = "o.customer_id IS NOT NULL";
        } elseif (strtolower($src) === 'offline') {
            $sourceConditions[] = "o.customer_id IS NULL";
        }
    }
    if (!empty($sourceConditions)) {
        $sql .= " AND (" . implode(" OR ", $sourceConditions) . ")";
    }
}

// ✅ Filter by product
if (!empty($selectedProducts)) {
    $placeholders = implode(',', array_fill(0, count($selectedProducts), '?'));
    $sql .= " AND oi.product_id IN ($placeholders)";
    $types .= str_repeat('i', count($selectedProducts));
    $params = array_merge($params, $selectedProducts);
}


// ✅ Group by branch, product, and source
$sql .= " 
    GROUP BY b.branch_id, p.product_id, order_source
    ORDER BY b.name ASC, p.name ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

// Initialize total variables
$totalSales = 0;
$totalQuantity = 0;

// Fetch rows and accumulate totals
$salesData = [];
while ($row = $result->fetch_assoc()) {
    $salesData[] = $row;
    $totalSales += $row['total_sales'];
    $totalQuantity += $row['total_quantity'];
}

?>

<!DOCTYPE html>
<html lang="en">

<style>
 /* Hide print elements on screen */
.print-only {
  display: none;
}

@media print {

  /* Show print-only elements */
  .print-only {
    display: block !important;
  }

  body * {
    visibility: hidden;
  }

  #print-area, #print-area * {
    visibility: visible;
  }

  #print-area {
    position: absolute;
    left: 0;
    top: 0;
    width: 100%;
  }
}

</style>
  <!-- Bootstrap Icons CDN -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
<title>

Sales Report
</title>

<?php require_once('head.php'); ?>
<body class="hold-transition sidebar-mini">
  <div class="wrapper">
    <?php require_once('nav.php'); ?>
    <?php require_once('sidebar.php'); ?>

    <div class="content-wrapper">
      <div class="content-header">
        <div class="container-fluid">
          <div class="row mb-2">
            <div class="col-sm-12 mb-4">
    <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded shadow-sm">
        <div>
            <h1 class="h3 mb-1"><i class="bi bi-bar-chart-line-fill me-2"></i>Sales Report</h1>
            <small class="text-muted">Showing results from <?= htmlspecialchars($startDate) ?> to <?= htmlspecialchars($endDate) ?></small>
        </div>
        
    </div>
</div>
    
          </div>
        </div>
      </div>
<div class="content">
  <div class="container-fluid">
<!-- Filter Card -->
<div class="card mb-4 p-4 shadow-sm">
  <form method="GET" id="filterForm" class="row g-3">

    <!-- Fixed Top Row: Start, End, and Add Filter -->
    <div class="col-12 d-flex align-items-end flex-wrap justify-content-between gap-3">
      <div class="d-flex flex-wrap gap-3">
        <div>
          <label class="form-label mb-1">Start Date</label>
          <input type="date" class="form-control form-control-sm" name="start"
                 value="<?= htmlspecialchars($_GET['start'] ?? date('Y-m-01')) ?>">
        </div>

        <div>
          <label class="form-label mb-1">End Date</label>
          <input type="date" class="form-control form-control-sm" name="end"
                 value="<?= htmlspecialchars($_GET['end'] ?? date('Y-m-t')) ?>">
        </div>
      </div>

      <div class="d-flex gap-2">
        <button type="button" id="addFilter" class="btn btn-outline-dark btn-sm">+ Add Filter</button>
        <button type="submit" class="btn btn-primary btn-sm">Apply</button>
      </div>
    </div>

    <!-- Filters Section -->
    <div class="col-12 mt-3" id="filtersContainer">
      <div class="filter-group mb-2">
        <div class="row gx-2 gy-0 align-items-end">

          <!-- Filter Type -->
          <div class="col-md-2">
            <label class="form-label mb-1">Field</label>
            <select class="form-select form-select-sm filterType">
              <option value="">Select Type</option>
              <option value="branch">Branch</option>
              <option value="source">Source</option>
              <option value="product">Product</option>
            </select>
          </div>

          <!-- Searchable Input -->
          <div class="col-md-3 position-relative">
            <label class="form-label mb-1">Filter Options</label>
            <input type="text" class="form-control form-control-sm searchFilterInput"
                   placeholder="Type or click to view all..." autocomplete="off">
            <div class="filterDropdown border rounded mt-1 bg-white shadow-sm position-absolute w-100"
                 style="max-height: 200px; overflow-y: auto; display: none; z-index: 10;"></div>
            <div class="selectedInputs"></div>
          </div>

          <!-- Remove Button -->
          <div class="col-md-1 d-flex justify-content-end align-items-end">
            <button type="button" class="btn btn-danger btn-sm removeFilter">×</button>
          </div>

        </div>
      </div>
    </div>

  </form>
</div>

<!-- ✅ Summary Metrics -->
<div class="row mb-4">
  <!-- Total Sales -->
  <div class="col-md-3 mb-3">
    <div class="card text-white bg-primary h-100 shadow-sm">
      <div class="card-body">
        <h5 class="card-title">Total Sales</h5>
        <p class="card-text fs-5">₱<?= number_format($totalSales, 2) ?></p>
      </div>
    </div>
  </div>

  <!-- Total Quantity -->
  <div class="col-md-3 mb-3">
    <div class="card text-white bg-success h-100 shadow-sm">
      <div class="card-body">
        <h5 class="card-title">Total Quantity Sold</h5>
        <p class="card-text fs-5"><?= number_format($totalQuantity ?? 0) ?></p>
      </div>
    </div>
  </div>

  <!-- Average Sale per Product -->
  <div class="col-md-3 mb-3">
    <div class="card text-white bg-warning h-100 shadow-sm">
      <div class="card-body">
        <h5 class="card-title">Average Sale per Product</h5>
        <p class="card-text fs-5">
          ₱<?= $totalQuantity ? number_format($totalSales / $totalQuantity, 2) : 0 ?>
        </p>
      </div>
    </div>
  </div>
<!-- 🏆 Top 5 Products -->
<div class="col-md-3 mb-3">
  <div class="card text-white bg-danger h-100 shadow-sm">
    <div class="card-body">
      <h5 class="card-title mb-3">Top 5 Products</h5>

      <?php
      // ✔️ Query for Top 5 Products by Quantity Sold
      $topProductsQuery = "
          SELECT p.name, SUM(oi.quantity) AS total_sold
          FROM order_items oi
          JOIN orders o ON oi.order_id = o.order_id
          JOIN products p ON oi.product_id = p.product_id
          WHERE o.order_date BETWEEN ? AND ?
            AND o.order_status NOT IN ('Cancelled', 'To Ship')
          GROUP BY oi.product_id
          ORDER BY total_sold DESC
          LIMIT 5
      ";

      $stmtTop = $conn->prepare($topProductsQuery);
      $stmtTop->bind_param("ss", $startDate, $endDate);
      $stmtTop->execute();
      $topResults = $stmtTop->get_result();
      ?>

      <?php if ($topResults->num_rows > 0): ?>
        <ul class="list-group list-group-flush bg-danger">
          <?php while ($row = $topResults->fetch_assoc()): ?>
            <li class="list-group-item bg-danger text-white py-1 d-flex justify-content-between">
              <span><?= htmlspecialchars($row['name']) ?></span>
              <span class="fw-bold"><?= number_format($row['total_sold']) ?></span>
            </li>
          <?php endwhile; ?>
        </ul>
      <?php else: ?>
        <p class="card-text">No sales in this period</p>
      <?php endif; ?>

    </div>
  </div>
</div>


</div>



          <!-- Sales Table -->
<div class="mb-3 d-flex justify-content-end">
  <button class="btn btn-sm btn-primary" onclick="printSales()">
    <i class="fas fa-print mr-1"></i> Print
  </button>
</div>
<?php
  $firstName = $_SESSION['first_name'] ?? 'Unknown';
  $lastName  = $_SESSION['last_name'] ?? 'User';
  $today = date("F d, Y");
?>

<div id="print-area">

 <!-- PRINT HEADER (HIDDEN ON SCREEN) -->
<div class="print-only mb-4">

  <div style="display:flex; align-items:center; justify-content:space-between; width:100%;">

      <!-- Left: Logo + Company Name -->
      <div style="display:flex; align-items:center;">
        <img src="uploads/eltwins.png" width="80" alt="Company Logo" style="margin-right:10px;">
        <h2 class="mb-0">EC Twins Agrivet</h2>
      </div>

      <!-- Right: Date -->
      <div style="text-align:right; font-size:14px;">
        <strong><?= $today ?></strong>
      </div>
  </div>

  <!-- Centered Title -->
  <h3 style="text-align:center; margin-top:10px;">Sales Report</h3>

</div>


  <div class="card shadow-sm">
    <div class="card-body">

      <table id="sales-table" class="table table-bordered table-striped table-hover">
        <thead class="table-dark">
          <tr>
            <th>Branch</th>
            <th>Product</th>
            <th>Source</th>
            <th>Total Quantity</th>
            <th>Total Sales</th>
          </tr>
        </thead>
        <tbody>
          <?php 
          $overallTotalSales = 0;
          foreach ($salesData as $row):
            $overallTotalSales += $row['total_sales'];
          ?>
          <tr>
            <td><?= htmlspecialchars($row['branch_name']) ?></td>
            <td><?= htmlspecialchars($row['product_name']) ?></td>
            <td>
              <span class="badge <?= $row['order_source'] === 'Online' ? 'bg-info text-dark' : 'bg-dark' ?>">
                <?= htmlspecialchars($row['order_source']) ?>
              </span>
            </td>
            <td><?= number_format($row['total_quantity']) ?></td>
            <td>₱<?= number_format($row['total_sales'], 2) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <div class="d-flex justify-content-end mt-3">
        <div class="text-end">
          <span class="fw-bold fs-5 text-secondary">Overall Total Sales:</span>
          <span class="fw-bold fs-4" style="color:#6a0f18;">
            ₱<?= number_format($overallTotalSales, 2) ?>
          </span>
        </div>
      </div>

      <!-- PRINT FOOTER (HIDDEN ON SCREEN) -->
      <div class="print-only mt-5">
        <hr>
        <p><strong>Printed By:</strong> <?= htmlspecialchars($firstName . " " . $lastName) ?></p>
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
//table
$(function () {
    $("#sales-table").DataTable({
        responsive: true,
        lengthChange: false,
        autoWidth: false,
        buttons: ["csv", "excel", "pdf", "print", "colvis"],
        columnDefs: [
            { 
                targets: 4, // Status column
                type: 'string', 
                render: function (data, type) {
                    if (type === 'sort' || type === 'type') {
                        return data.replace(/<[^>]+>/g, '').trim(); 
                    }
                    return data; 
                }
            }
        ],
        order: [[5, 'asc']] // sort by Order Date by default
    }).buttons().container().appendTo('#sales-table_wrapper .col-md-6:eq(0)');
});


document.addEventListener("DOMContentLoaded", function() {
  const branches = <?= json_encode($branches) ?>;
  const products = <?= json_encode($conn->query("SELECT product_id, name FROM products ORDER BY name ASC")->fetch_all(MYSQLI_ASSOC)) ?>;
  const sources = [{id: 'online', name: 'Online'}, {id: 'offline', name: 'Offline'}];

  const filtersContainer = document.getElementById("filtersContainer");
  const addFilterBtn = document.getElementById("addFilter");

  function createFilterGroup() {
    const filterGroup = document.createElement("div");
    filterGroup.classList.add("filter-group", "mb-2");
    filterGroup.innerHTML = `
      <div class="row gx-2 gy-0 align-items-end">
        <div class="col-md-2">
          <label class="form-label mb-1">Field</label>
          <select class="form-select form-select-sm filterType">
            <option value="">Select Type</option>
            <option value="branch">Branch</option>
            <option value="source">Source</option>
            <option value="product">Product</option>
          </select>
        </div>

        <div class="col-md-3 position-relative">
          <label class="form-label mb-1">Filter Options</label>
          <input type="text" class="form-control form-control-sm searchFilterInput"
                 placeholder="Type or click to view all..." autocomplete="off">
          <div class="filterDropdown border rounded mt-1 bg-white shadow-sm position-absolute w-100"
               style="max-height: 200px; overflow-y: auto; display: none; z-index: 10;"></div>
          <div class="selectedInputs"></div>
        </div>

        <div class="col-md-1 d-flex justify-content-end align-items-end">
          <button type="button" class="btn btn-danger btn-sm removeFilter">×</button>
        </div>
      </div>
    `;
    attachFilterLogic(filterGroup);
    filtersContainer.appendChild(filterGroup);
  }

  function attachFilterLogic(filterGroup) {
    const filterType = filterGroup.querySelector(".filterType");
    const searchInput = filterGroup.querySelector(".searchFilterInput");
    const dropdown = filterGroup.querySelector(".filterDropdown");
    const selectedInputs = filterGroup.querySelector(".selectedInputs");
    let currentData = [];
    let selectedValues = new Map();

    function renderDropdown(list) {
      dropdown.innerHTML = "";
      list.forEach(item => {
        const id = item.branch_id || item.product_id || item.id;
        const name = item.name;
        const optionDiv = document.createElement("div");
        optionDiv.className = "p-2 hover:bg-light cursor-pointer";
        optionDiv.textContent = name;
        optionDiv.dataset.id = id;
        optionDiv.dataset.name = name;

        if (selectedValues.has(id)) optionDiv.classList.add("bg-dark", "text-white");

        optionDiv.addEventListener("click", function() {
          const id = this.dataset.id;
          const name = this.dataset.name;
          if (selectedValues.has(id)) selectedValues.delete(id);
          else selectedValues.set(id, name);
          updateInputDisplay();
          renderDropdown(currentData);
        });

        dropdown.appendChild(optionDiv);
      });
    }

    function updateInputDisplay() {
      searchInput.value = Array.from(selectedValues.values()).join(", ");
      selectedInputs.innerHTML = "";
      selectedValues.forEach((name, id) => {
        const hidden = document.createElement("input");
        hidden.type = "hidden";
        hidden.value = id;
        if (filterType.value === "branch") hidden.name = "branch[]";
        if (filterType.value === "source") hidden.name = "source[]";
        if (filterType.value === "product") hidden.name = "product[]";
        selectedInputs.appendChild(hidden);
      });
    }

    searchInput.addEventListener("focus", function() {
      if (currentData.length > 0) {
        renderDropdown(currentData);
        dropdown.style.display = "block";
      }
    });

    searchInput.addEventListener("input", function() {
      const searchText = this.value.toLowerCase();
      const filtered = currentData.filter(item => item.name.toLowerCase().includes(searchText));
      renderDropdown(filtered);
      dropdown.style.display = "block";
    });

    document.addEventListener("click", function(e) {
      if (!e.target.closest(".filterDropdown") && !e.target.closest(".searchFilterInput")) {
        dropdown.style.display = "none";
      }
    });

    filterType.addEventListener("change", function() {
      selectedValues.clear();
      if (this.value === "branch") currentData = branches;
      else if (this.value === "source") currentData = sources;
      else if (this.value === "product") currentData = products;
      else currentData = [];
      searchInput.value = "";
      selectedInputs.innerHTML = "";
      dropdown.style.display = "none";
    });

    filterGroup.querySelector(".removeFilter").addEventListener("click", () => filterGroup.remove());
  }

  addFilterBtn.addEventListener("click", createFilterGroup);
  attachFilterLogic(document.querySelector(".filter-group"));
});

function printSales() {
    window.print();
}

  </script>
</body>
</html>
