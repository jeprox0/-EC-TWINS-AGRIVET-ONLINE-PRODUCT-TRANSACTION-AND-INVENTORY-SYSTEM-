<?php
include_once 'connect.php';

$searchTerm = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';

$conditions = ["i.quantity > 0"];

if (!empty($searchTerm)) {
  $safeSearch = mysqli_real_escape_string($conn, $searchTerm);
  $conditions[] = "p.name LIKE '%$safeSearch%'";
}

if (!empty($category)) {
  $conditions[] = "c.category_id = " . intval($category);
}

$whereSQL = implode(' AND ', $conditions);

$query = "
  SELECT 
    p.product_id, p.name, p.description, p.price, p.image,
    p.brand_id, p.category_id, c.name AS category_name,
    br.name AS brand_name, br.logo AS brand_logo,
    b.branch_id, b.name AS branch_name, i.quantity AS stock_quantity
  FROM inventory i
  INNER JOIN products p ON i.product_id = p.product_id
  INNER JOIN branches b ON i.branch_id = b.branch_id
  LEFT JOIN brands br ON p.brand_id = br.brand_id
  LEFT JOIN categories c ON p.category_id = c.category_id
  WHERE $whereSQL
  ORDER BY p.name, b.name
";

$result = mysqli_query($conn, $query);

if ($result && mysqli_num_rows($result) > 0):
  while ($row = mysqli_fetch_assoc($result)):
    ?>
    <div 
      class="bg-white rounded-3xl overflow-hidden shadow-lg hover:shadow-2xl transition-transform transform hover:-translate-y-1 duration-300 cursor-pointer modal-trigger"
      data-name="<?= htmlspecialchars($row['name']) ?>"
      data-description="<?= htmlspecialchars($row['description']) ?>"
      data-image="web/product/<?= htmlspecialchars($row['image']) ?>"
      data-category="<?= htmlspecialchars($row['category_name']) ?>" 
    >
      <!-- Image -->
      <div class="h-64 overflow-hidden relative group">
        <img 
          src="web/product/<?= htmlspecialchars($row['image']) ?>" 
          alt="<?= htmlspecialchars($row['name']) ?>" 
          class="w-full h-full object-cover transition duration-300 ease-in-out group-hover:scale-110"
        >
      </div>

      <!-- Info -->
      <div class="p-6 space-y-4">
        <p class="text-sm text-gray-500 flex items-center gap-2">
          <?php if (!empty($row['brand_logo'])): ?>
            <img 
              src=".//<?= htmlspecialchars($row['brand_logo']) ?>" 
              alt="Brand Logo" 
              class="w-5 h-5 object-contain rounded-full border border-gray-300"
            >
          <?php endif; ?>
          <span class="text-indigo-600 font-semibold">
            <?= htmlspecialchars($row['brand_name']) ?: 'Unknown Brand' ?>
          </span>
        </p>

        <div class="flex justify-between items-center">
          <h3 class="text-lg font-semibold text-gray-900 truncate">
            <?= htmlspecialchars($row['name']) ?>
          </h3>
          <span class="text-emerald-600 text-base font-bold">
            ₱<?= number_format($row['price'], 2) ?>
          </span>
        </div>

        <p class="text-sm text-gray-600">
          <span class="font-semibold text-gray-800">Available at:</span>
          <?= htmlspecialchars($row['branch_name']) ?>
        </p>

        <div class="flex justify-between items-center pt-4">
          <span class="text-sm font-medium <?= $row['stock_quantity'] > 0 ? 'text-green-600' : 'text-red-500' ?>">
            <?= $row['stock_quantity'] > 0 ? 'In Stock' : 'Out of Stock' ?>
          </span>

          <?php if ($row['stock_quantity'] > 0): ?>
            <button 
              class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2 rounded-lg text-sm shadow-sm transition font-semibold add-to-cart-btn"
              data-product-id="<?= $row['product_id'] ?>"
              data-name="<?= htmlspecialchars($row['name']) ?>"
              data-price="<?= $row['price'] ?>"
              data-image="<?= htmlspecialchars($row['image']) ?>"
              data-branch-id="<?= $row['branch_id'] ?>">
              Add to Cart
            </button>
          <?php else: ?>
            <button 
              class="bg-gray-400 text-white px-5 py-2 rounded-lg text-sm cursor-not-allowed"
              disabled>
              Out of Stock
            </button>
          <?php endif; ?>
        </div>
      </div>
    </div>
<?php
  endwhile;
else:
  echo '<p class="text-center col-span-3 text-gray-500">No products found.</p>';
endif;
?>
