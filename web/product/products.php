<?php
session_start();
include_once __DIR__ . '/../../connect.php';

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

$user_id = $_SESSION['user_id'];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $brand_id = isset($_POST['brand_id']) ? intval($_POST['brand_id']) : null;

    $name = mysqli_real_escape_string($conn, $_POST['product_name']);
    $category_id = intval($_POST['category_id']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $price = floatval($_POST['price']); // ✅ Base price (per sack/box)

    // ✅ New fields
    $unit_type = isset($_POST['unit_type']) ? mysqli_real_escape_string($conn, $_POST['unit_type']) : 'sack';
    $qty_per_unit = isset($_POST['qty_per_unit']) ? intval($_POST['qty_per_unit']) : 0; 
    $price_per_qty = isset($_POST['price_per_qty']) ? floatval($_POST['price_per_qty']) : 0.00;



    $uploadDir = 'uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $imagePath = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $imageName = basename($_FILES['image']['name']);
        $newFileName = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "_", $imageName);
        $imagePath = $uploadDir . $newFileName;
        move_uploaded_file($_FILES['image']['tmp_name'], $imagePath);
    }

 // INSERT
if (isset($_POST['submit'])) {
    $stmt = $conn->prepare("INSERT INTO products 
        (name, category_id, brand_id, description, unit_type, price, qty_per_unit, price_per_qty, image, created_by, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");

    $stmt->bind_param("siissddssi", 
        $name, 
        $category_id, 
        $brand_id, 
        $description, 
        $unit_type,         // ✅ Sack or Box
        $price,             // ✅ Price per Sack/Box
        $qty_per_unit,      // ✅ Kilos per Sack OR Pieces per Box
        $price_per_qty,     // ✅ Price per Kilo OR Price per Piece
        $imagePath, 
        $user_id
    );

 if ($stmt->execute()) {
    $_SESSION['success'] = "product added successfully!";
    header("Location: products.php");
    exit();
} else {
    $_SESSION['error'] = "Insert failed: " . $stmt->error;
    header("Location: products.php");
    exit();
}
}


// UPDATE
if (isset($_POST['update'])) {
    $product_id = intval($_POST['product_id']);

    // If no new image uploaded, keep the old one
    if (empty($imagePath)) {
        $res = mysqli_query($conn, "SELECT image FROM products WHERE product_id = $product_id");
        $row = mysqli_fetch_assoc($res);
        $imagePath = $row['image'];
    }

    $stmt = $conn->prepare("UPDATE products 
        SET name=?, 
            category_id=?, 
            brand_id=?, 
            description=?, 
            unit_type=?, 
            price=?, 
            qty_per_unit=?, 
            price_per_qty=?, 
            image=?, 
            updated_by=?, 
            updated_at=NOW() 
        WHERE product_id=?");

    $stmt->bind_param("siissddssii", 
        $name, 
        $category_id, 
        $brand_id, 
        $description, 
        $unit_type,        
        $price,            
        $qty_per_unit,     
        $price_per_qty,    
        $imagePath, 
        $user_id, 
        $product_id
    );

if ($stmt->execute()) {
    $_SESSION['success'] = "product updated successfully!";
    header("Location: products.php");
    exit();
} else {
    $_SESSION['error'] = "Update failed: " . $stmt->error;
    header("Location: products.php");
    exit();
}
}
if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}
}

$query = "
SELECT 
    p.product_id,
    p.name,
    p.description,
    p.image,
    p.unit_type,          -- ✅ Sack or Box
    p.price,              -- Price per Sack/Box
    p.qty_per_unit,       -- ✅ Kilos per Sack OR Pieces per Box
    p.price_per_qty,      -- ✅ Price per Kilo OR Price per Piece
    p.created_at,
    p.updated_at,
    c.name AS category_name,
    b.name AS brand_name, 
    creator.first_name AS creator_first_name,
    creator.last_name AS creator_last_name,
    updater.first_name AS updater_first_name,
    updater.last_name AS updater_last_name
FROM products p
LEFT JOIN categories c ON p.category_id = c.category_id
LEFT JOIN brands b ON p.brand_id = b.brand_id
LEFT JOIN users creator ON p.created_by = creator.user_id
LEFT JOIN users updater ON p.updated_by = updater.user_id
";




$result = mysqli_query($conn, $query);

$editing = false;
$edit_product = null;

if (isset($_GET['product_id'])) {
  $editing = true;
  $edit_id = intval($_GET['product_id']);
  $edit_query = mysqli_query($conn, "SELECT * FROM products WHERE product_id = $edit_id");

  if ($edit_query && mysqli_num_rows($edit_query) > 0) {
    $edit_product = mysqli_fetch_assoc($edit_query);
  } else {
    $editing = false;
  }
}

$category_result = mysqli_query($conn, "SELECT * FROM categories");
$brand_result = mysqli_query($conn, "SELECT * FROM brands");

?>


<!DOCTYPE html>
<html lang="en">
<?php require_once(__DIR__ . '/../../head.php'); ?>

<head>
  <style type="text/css">
    .col-md-6, .col-lg-3, .col-lg-4 {
  margin-bottom: 30px; /* adjust the gap */
}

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

<div class="content">
  <div class="container-fluid">
    <div class="col-12">
      <div class="row">
        
        <!-- Full-width Landscape Form -->
       <div class="col-lg-12">
  <div class="card shadow-lg border-0" style="border-radius: 6px;">
    <form method="POST" action="" enctype="multipart/form-data">
      <?php if ($editing): ?>
  <input type="hidden" name="product_id" value="<?= $edit_product['product_id'] ?>">
<?php endif; ?>

      <!-- Header -->
      <div class="card-header text-white" 
           style="background: linear-gradient(135deg, #2c3e50, #34495e); border-radius: 6px 6px 0 0;">
        <h5 class="mb-0"><?= $editing ? 'Update Product' : 'Add New Product' ?></h5>
      </div>
      
      <!-- Body -->
      <div class="card-body" style="background-color: #f9fafb;">
        <div class="row g-3">
          
          <!-- Product Name -->
          <div class="col-md-6 col-lg-4">
            <label for="name" class="form-label fw-semibold">Product Name</label>
            <input type="text" name="product_name" class="form-control border-0 shadow-sm"
              value="<?= $editing ? htmlspecialchars($edit_product['name']) : '' ?>" required>
          </div>
<!-- Brand -->
<div class="col-md-6 col-lg-3 d-flex flex-column">
  <label for="brand_id" class="form-label fw-semibold mb-1 text-gray-800 text-base d-block">
    Brand
  </label>

  <select name="brand_id" id="brand_id" 
    class="form-select border-0 shadow-sm text-lg py-2 px-3 rounded-lg 
           focus:ring-2 focus:ring-green-500 focus:outline-none w-100" 
    required>
    <option value="" class="text-gray-400 text-sm italic">-- Select Brand --</option>
    <?php while ($brand = mysqli_fetch_assoc($brand_result)): ?>
      <option value="<?= $brand['brand_id'] ?>" 
        <?= ($editing && $edit_product['brand_id'] == $brand['brand_id']) ? 'selected' : '' ?>>
        <?= htmlspecialchars($brand['name']) ?>
      </option>
    <?php endwhile; ?>
  </select>
</div>



       <!-- Category -->
<div class="col-md-6 col-lg-4 d-flex flex-column">
  <label for="category_id" class="form-label fw-semibold mb-1 text-gray-800 text-base d-block">
    Category
  </label>

  <select name="category_id" id="category_id" 
    class="form-select border-0 shadow-sm text-lg py-2 px-3 rounded-lg 
           focus:ring-2 focus:ring-green-500 focus:outline-none w-100" 
    required>
    <option value="" class="text-gray-400 text-sm italic">-- Select Category --</option>
    <?php while ($cat = mysqli_fetch_assoc($category_result)): ?>
      <option value="<?= $cat['category_id'] ?>" 
        <?= ($editing && $edit_product['category_id'] == $cat['category_id']) ? 'selected' : '' ?>>
        <?= htmlspecialchars($cat['name']) ?>
      </option>
    <?php endwhile; ?>
  </select>
</div>

<!-- Unit Type -->
<div class="col-md-6 col-lg-4 d-flex flex-column">
  <label for="unit_type" class="form-label fw-semibold mb-1 text-gray-800 text-base d-block">
    Unit Type
  </label>

  <select name="unit_type" id="unit_type" 
    class="form-select border-0 shadow-sm text-lg py-2 px-3 rounded-lg 
           focus:ring-2 focus:ring-green-500 focus:outline-none w-100" 
    required>
    <option value="" class="text-gray-400 text-sm italic">-- Select Unit Type --</option>
    <option value="sack" <?= ($editing && $edit_product['unit_type'] === 'sack') ? 'selected' : '' ?>>Sack</option>
    <option value="box" <?= ($editing && $edit_product['unit_type'] === 'box') ? 'selected' : '' ?>>Box</option>
  </select>
</div>

          <!-- Price -->
          <div class="col-md-6 col-lg-3">
            <label for="price" class="form-label fw-semibold">Price (₱)</label>
            <input type="number" step="0.01" min="0" name="price" 
              class="form-control border-0 shadow-sm"
              value="<?= $editing ? htmlspecialchars($edit_product['price']) : '' ?>" required>
          </div>

          <!-- Qty per Unit -->
          <div class="col-md-6 col-lg-4">
            <label for="qty_per_unit" class="form-label fw-semibold" id="qtyLabel">
              <?= ($editing && $edit_product['unit_type'] === 'box') ? 'Pieces per Box' : 'Kilos per Sack' ?>
            </label>
            <input type="number" step="1" min="1" name="qty_per_unit" 
              class="form-control border-0 shadow-sm"
              value="<?= $editing ? htmlspecialchars($edit_product['qty_per_unit'] ?? '') : '' ?>">
          </div>

          <!-- Price per Qty -->
          <div class="col-md-6 col-lg-4">
            <label for="price_per_qty" class="form-label fw-semibold" id="priceLabel">
              <?= ($editing && $edit_product['unit_type'] === 'box') ? 'Price per Piece (₱)' : 'Price per Kilo (₱)' ?>
            </label>
            <input type="number" step="0.01" min="0" name="price_per_qty" 
              class="form-control border-0 shadow-sm"
              value="<?= $editing ? htmlspecialchars($edit_product['price_per_qty'] ?? '') : '' ?>">
          </div>

          <!-- Image -->
          <div class="col-md-6 col-lg-4">
            <label for="image" class="form-label fw-semibold">Product Image</label>
            <input type="file" name="image" class="form-control border-0 shadow-sm" accept="image/*" <?= $editing ? '' : 'required' ?>>
            <?php if ($editing && !empty($edit_product['image'])): ?>
              <div class="mt-2">
                <img src="<?= htmlspecialchars($edit_product['image']) ?>" width="120" height="120" class="img-thumbnail shadow-sm">
              </div>
            <?php endif; ?>
          </div>

          <!-- Description -->
          <div class="col-12">
            <label for="description" class="form-label fw-semibold">Description (Optional)</label>
            <textarea name="description" id="description" class="form-control border-0 shadow-sm" rows="2"
              placeholder="Enter product description"><?= $editing ? htmlspecialchars($edit_product['description']) : '' ?></textarea>
          </div>
        </div>
      </div>
      
      <!-- Footer -->
      <div class="card-footer text-end" style="background-color: #f4f6f9; border-radius: 0 0 6px 6px;">
        <button type="submit" name="<?= $editing ? 'update' : 'submit' ?>" 
          class="btn <?= $editing ? 'btn-warning' : 'btn-success' ?> px-4 shadow-sm">
          <?= $editing ? 'Submit' : 'Submit' ?>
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
    Product List
  </h3>
</div>
                  <div class="card-header">
                   
                  </div>
                  <div class="card-body">
                   <table id="user-table" class="table table-bordered table-striped">
  <thead class="thead-dark">
    <tr>
      <th>Name</th>
      <th>Image</th>
      <th>Brand</th>
      <th>Category</th>
      <th>Unit Type</th>
      <th>Price (₱) / Sack-Box</th>
      <th id="qtyHeader">Qty per Unit</th>
      <th id="priceHeader">Price per Qty (₱)</th>
      <th>Description</th>
      <th>Action</th>
    </tr>
  </thead>
  <tbody>
    <?php
    if ($result && mysqli_num_rows($result) > 0) {
      while ($row = mysqli_fetch_assoc($result)) {
        // Dynamic labels depending on unit_type
        $qtyLabel = ($row['unit_type'] === 'box') ? 'pcs' : 'kg';
        $priceLabel = ($row['unit_type'] === 'box') ? 'per piece' : 'per kilo';

        $input = (isset($_SESSION['product_id']) && $_SESSION['product_id'] === $row['product_id'])
          ? "<a href='#' class='btn btn-warning'>Current Log-in</a>"
          : "<a href='#' 
    class='btn btn-danger delete-product' 
    data-id='" . $row['product_id'] . "'>
    Delete
</a>";


        echo "<tr>
          <td>" . htmlspecialchars($row['name']) . "</td>
          <td><img src='" . htmlspecialchars($row['image']) . "' alt='Product Image' width='80' height='80'></td>
          <td>" . htmlspecialchars($row['brand_name']) . "</td>
          <td>" . htmlspecialchars($row['category_name']) . "</td>
          <td>" . htmlspecialchars(ucfirst($row['unit_type'])) . "</td>
          <td>₱" . number_format($row['price'], 2) . "</td>
          <td>" . intval($row['qty_per_unit']) . " $qtyLabel</td>
          <td>₱" . number_format($row['price_per_qty'], 2) . " $priceLabel</td>
          <td>
    <span title='" . htmlspecialchars($row['description']) . "'>
        " . htmlspecialchars(strlen($row['description']) > 60 
            ? substr($row['description'], 0, 60) . "..." 
            : $row['description']
        ) . "
    </span>
</td>

          <td>
            <a href='products.php?product_id=" . intval($row['product_id']) . "' class='btn btn-primary'>Update</a> | 
            " . $input . "
          </td>
        </tr>";
      }
    } else {
      echo "<tr><td colspan='10'>No records found.</td></tr>";
    }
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


  <script>
    $(function () {
      $("#user-table").DataTable({
        "responsive": true,
        "lengthChange": false,
        "autoWidth": false,
        "buttons": ["csv", "excel", "pdf", "print", "colvis"]
      }).buttons().container().appendTo('#user-table_wrapper .col-md-6:eq(0)');
    });


document.getElementById('unit_type').addEventListener('change', function() {
  let type = this.value;
  document.getElementById('qtyLabel').innerText = (type === 'box') ? 'Pieces per Box' : 'Kilos per Sack';
  document.getElementById('priceLabel').innerText = (type === 'box') ? 'Price per Piece (₱)' : 'Price per Kilo (₱)';
});

document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll('.delete-product').forEach(button => {
        button.addEventListener('click', function (e) {
            e.preventDefault();

            const productId = this.getAttribute('data-id');

            Swal.fire({
                title: 'Delete Product?',
                text: "This product will be permanently deleted.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'delete_products.php?product_id=' + productId;
                }
            });
        });
    });
});

  </script>
</body>
</html>