<?php
include_once "connect.php";
session_start();
// Fetch all products from the database
$query = "SELECT * FROM products ORDER BY created_at DESC";
$result = mysqli_query($conn, $query);

// Block users from accessing customer-only pages
if (isset($_SESSION['user_type']) && $_SESSION['user_type'] !== 'customer') {
    // If logged in as user (admin/staff), redirect them
    header("Location: dashboard.php?msg=access_denied");
    exit();
}

// OPTIONAL: Block unauthenticated users too
if (!isset($_SESSION['customer_id'])) {
    header("Location: dashboard.php?msg=login_required");
    exit();
}
$selectedCategory = $_GET['category'] ?? '';
$selectedBrands = isset($_GET['brand']) ? (array) $_GET['brand'] : [];
$searchTerm = $_GET['search'] ?? '';

$categoryFilter = '';
if (!empty($selectedCategory)) {
    $categoryFilter = "AND c.category_id = " . intval($selectedCategory);
}

// Escape search term to prevent SQL injection
$searchFilter = '';
if (!empty($searchTerm)) {
    $safeSearch = mysqli_real_escape_string($conn, $searchTerm);
    $searchFilter = "AND p.name LIKE '%$safeSearch%'";
}

$brandFilter = '';
if (!empty($selectedBrands)) {
    $cleanBrands = array_map('intval', $selectedBrands);
    $brandFilter = "AND br.brand_id IN (" . implode(",", $cleanBrands) . ")";
}

// Pagination setup
$limit = 32; // Number of products per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max($page, 1); // Prevent negative page numbers
$offset = ($page - 1) * $limit;

// Count total matching products for pagination
$countQuery = "
  SELECT COUNT(*) AS total
  FROM inventory i
  INNER JOIN products p ON i.product_id = p.product_id
  LEFT JOIN categories c ON p.category_id = c.category_id
  LEFT JOIN brands br ON p.brand_id = br.brand_id
  WHERE i.quantity > 0 $categoryFilter $searchFilter $brandFilter
";

$countResult = mysqli_query($conn, $countQuery);
$totalRows = mysqli_fetch_assoc($countResult)['total'];
$totalPages = ceil($totalRows / $limit);


//address and name of the customer
$defaultAddress = null;
if (isset($_SESSION['customer_id'])) {
    $customer_id = $_SESSION['customer_id'];

    $addrQuery = "
        SELECT 
            ca.address_id,
            ca.address_line1,
            ca.address_line2,
            ca.city,
            ca.province,
            ca.postal_code,
            ca.phone_number,
            c.first_name,
            c.last_name
        FROM customer_address ca
        INNER JOIN customers c ON ca.customer_id = c.customer_id
        WHERE ca.customer_id = ? AND ca.is_default = 1
        LIMIT 1
    ";
    $stmt = $conn->prepare($addrQuery);
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $addrResult = $stmt->get_result();
    $defaultAddress = $addrResult->fetch_assoc();
}
$query = "
  SELECT 
    p.product_id,
    p.name,
    p.description,
    p.price,
    p.image,
    p.brand_id,
    p.category_id,
    p.unit_type,
    p.qty_per_unit,
    c.name AS category_name,
    br.name AS brand_name,
    br.logo AS brand_logo,
    b.branch_id,
    b.name AS branch_name,

    -- AVAILABLE STOCK (never negative)
    GREATEST(i.quantity - i.quantity_reserved, 0) AS stock_quantity,

    i.expiration_date
  FROM inventory i
  INNER JOIN (
      SELECT product_id, branch_id, 
             MIN(COALESCE(expiration_date, '9999-12-31')) AS nearest_exp 
      FROM inventory
      GROUP BY product_id, branch_id
  ) sub 
    ON i.product_id = sub.product_id 
   AND i.branch_id = sub.branch_id 
   AND COALESCE(i.expiration_date, '9999-12-31') = sub.nearest_exp
  INNER JOIN products p ON i.product_id = p.product_id
  INNER JOIN branches b ON i.branch_id = b.branch_id
  LEFT JOIN brands br ON p.brand_id = br.brand_id
  LEFT JOIN categories c ON p.category_id = c.category_id
  WHERE 1=1 $categoryFilter $searchFilter $brandFilter
  ORDER BY p.name, b.name
  LIMIT $limit OFFSET $offset
";



// Brands Query: fetch all brands
$brandsQuery = "
  SELECT * FROM brands
  ORDER BY name ASC
";
$brandsResult = mysqli_query($conn, $brandsQuery);


$result = mysqli_query($conn, $query);
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eltwins Agrivet</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>


        .cart-item {
  cursor: pointer;
  transition: background-color 0.2s ease;
}
.cart-item:hover {
  background-color: #f8f8f8;
}
.cart-item input[type="checkbox"] {
  cursor: pointer;
}
        /* Custom animations */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .modal {
            animation: fadeIn 0.3s ease-in-out;
        }
        
        /* Form transitions */
        .form-transition {
            transition: all 0.3s ease;
        }
        
        /* Product card hover effects */
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        html, body {
  height: 100%;
  margin: 0;
}

body {
  display: flex;
  flex-direction: column;
  min-height: 100vh;
}

main {
  flex: 1; /* pushes footer down */
}

/* product cards */ 

  .product-card {
    transform: scale(0.95); /* shrink slightly */
  }

  /* Reduce padding inside the card */
  .product-card .p-6 {
    padding: 1rem !important; /* from 1.5rem → 1rem */
  }

  /* Make product image smaller */
  .product-card .h-64 {
    height: 13rem !important; /* from 16rem → 13rem */
  }

  /* Adjust text sizing for better fit */
  .product-card h3 {
    font-size: 0.95rem !important;
  }

  .product-card span,
  .product-card p {
    font-size: 0.85rem !important;
  }

  /* Keep spacing balanced */
  .product-card .space-y-4 {
    gap: 0.75rem !important;
  }

  .pagination .page-item.active .page-link {
  background-color: #4b5a3b;
  border-color: #4b5a3b;
}
.pagination .page-link {
  color: #4b5a3b;
}
.pagination .page-link:hover {
  background-color: #dee7d6;
}


  body {
  background: linear-gradient(to bottom, #E9E3D0, #4B5A3B);
  background-attachment: fixed;
  color: #2d2d2d; /* Optional: keeps text readable */
}

.add-to-cart-btn:active {
  transform: scale(0.9);
  transition: transform 0.1s ease;
}


    </style>
</head>
<body class="bg-gray-50 font-sans">
   <?php require_once('customer_head.php'); ?>

<main>


<section class="py-8 sm:py-10 bg-gray-50">
  <div class="container mx-auto px-4 sm:px-6">
    <h2 class="text-xl sm:text-2xl md:text-3xl font-sans font-bold text-center text-gray-800 mb-4 sm:mb-6 tracking-tight">
      Trusted Brands
    </h2>

    <!-- Carousel Wrapper -->
    <div class="relative">

      <!-- Back Button -->
      <button id="prevBrandBtn" class="absolute left-0 top-1/2 -translate-y-1/2 bg-gray-200 hover:bg-gray-300 text-gray-700 px-3 py-1.5 sm:px-4 sm:py-2 rounded-full z-10 text-sm sm:text-base">
        &lt;
      </button>

      <!-- Next Button -->
      <button id="nextBrandBtn" class="absolute right-0 top-1/2 -translate-y-1/2 bg-gray-200 hover:bg-gray-300 text-gray-700 px-3 py-1.5 sm:px-4 sm:py-2 rounded-full z-10 text-sm sm:text-base">
        &gt;
      </button>

      <!-- Brands Container -->
      <div class="overflow-hidden">
        <div class="flex transition-transform duration-500 ease-in-out" id="brandInner">
          <?php while ($row = mysqli_fetch_assoc($brandsResult)): ?>
            <div class="bg-white min-w-[180px] sm:min-w-[220px] flex-shrink-0 flex items-center justify-center h-24 sm:h-32 shadow-lg hover:shadow-2xl transition-transform transform hover:-translate-y-1 duration-300 mr-3">
              <?php if (!empty($row['logo'])): ?>
                <img src="<?= htmlspecialchars($row['logo']) ?>" 
                     alt="<?= htmlspecialchars($row['name']) ?>" 
                     class="max-h-full object-contain">
              <?php else: ?>
                <span class="text-gray-800 font-semibold text-sm sm:text-lg"><?= htmlspecialchars($row['name']) ?></span>
              <?php endif; ?>
            </div>
          <?php endwhile; ?>
        </div>
      </div>
    </div>
  </div>
</section>

    <section class="py-20">

    <div class="flex flex-col md:flex-row gap-10">
<!-- Sidebar Categories -->
<aside class="
    w-full 
    md:w-1/5 
    bg-white p-6 rounded-none shadow-md 
    md:sticky md:top-24 md:max-h-[80vh] md:overflow-y-auto
">

  <h3 class="text-xl font-semibold text-white mb-4 px-4 py-2 rounded-lg" style="background-color: #4B5A3B;">
    Categories
  </h3>

  <form id="categoryForm" method="get">
    <input type="hidden" name="category" id="categoryInput" value="<?= htmlspecialchars($selectedCategory) ?>">

    <ul class="space-y-3 mt-2">
  <li>
    <button type="button"
      class="w-full text-left flex items-center gap-2 text-gray-700 hover:text-emerald-600 transition font-medium <?= empty($selectedCategory) ? 'bg-beige-light text-gray-900 rounded px-2 py-1' : '' ?>"
      onclick="submitCategory('')">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
        stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
          d="M4 6h16M4 12h16M4 18h16" />
      </svg>
      All Categories
    </button>
  </li>

  <?php
  $cat_result = mysqli_query($conn, "SELECT category_id, name FROM categories ORDER BY name");
  while ($cat = mysqli_fetch_assoc($cat_result)):
  ?>
    <li>
      <button type="button"
        class="w-full text-left flex items-center gap-2 text-gray-700 hover:text-emerald-600 transition font-medium <?= ($selectedCategory == $cat['category_id']) ? 'bg-beige-light text-gray-900 rounded px-2 py-1' : '' ?>"
        onclick="submitCategory('<?= $cat['category_id'] ?>')">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
          stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
        </svg>
        <?= htmlspecialchars($cat['name']) ?>
      </button>
    </li>
  <?php endwhile; ?>
</ul>

  </form>

  <!-- BRAND FILTER -->
  <h3 class="text-xl font-semibold text-white mt-6 mb-4 px-4 py-2 rounded-lg" style="background-color: #4B5A3B;">
    Brands
  </h3>

  <form id="brandForm" method="get">
    <input type="hidden" name="category" value="<?= htmlspecialchars($selectedCategory) ?>">
    <input type="hidden" name="search" value="<?= htmlspecialchars($searchTerm) ?>">

    <?php
    $brandResult = mysqli_query($conn, "SELECT brand_id, name FROM brands ORDER BY name ASC");
    $selectedBrands = isset($_GET['brand']) ? (array)$_GET['brand'] : [];
    ?>

    <ul class="space-y-3 mt-2">
      <?php while ($brand = mysqli_fetch_assoc($brandResult)): ?>
        <li class="flex items-center gap-2">
          <input 
            type="checkbox"
            name="brand[]"
            value="<?= $brand['brand_id'] ?>"
            class="w-4 h-4"
            onchange="document.getElementById('brandForm').submit()"
            <?= in_array($brand['brand_id'], $selectedBrands) ? 'checked' : '' ?>
          >

          <span class="text-gray-700 font-medium">
            <?= htmlspecialchars($brand['name']) ?>
          </span>
        </li>
      <?php endwhile; ?>
    </ul>

  </form>

</aside>



<!-- Products Grid -->
<div class="flex-1 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">

<?php if ($result && mysqli_num_rows($result) > 0): ?>
<?php while ($row = mysqli_fetch_assoc($result)): ?>

<div 
  class="product-card bg-white rounded-none border border-gray-300 overflow-hidden shadow-md hover:shadow-lg transition-transform transform hover:-translate-y-1 duration-300 cursor-pointer flex flex-col h-[320px] min-w-[250px]"
  onclick="window.location.href='product_details.php?id=<?= $row['product_id'] ?>'"

  
  data-name="<?= htmlspecialchars($row['name']) ?>"
  data-description="<?= htmlspecialchars($row['description']) ?>"
  data-image="web/product/<?= htmlspecialchars($row['image']) ?>"
  data-category="<?= htmlspecialchars($row['category_name']) ?>" 
  data-unit-type="<?= ucfirst(htmlspecialchars($row['unit_type'])) ?>"
  data-qty-per-unit="<?= htmlspecialchars($row['qty_per_unit']) ?> <?= ($row['unit_type'] === 'sack' ? 'kg' : ($row['unit_type'] === 'box' ? 'pcs' : '')) ?>"
>

  <!-- Product Image (reduced height) -->
  <div class="h-48 overflow-hidden relative group">
    <img 
      src="web/product/<?= htmlspecialchars($row['image']) ?>" 
      alt="<?= htmlspecialchars($row['name']) ?>" 
      class="w-full h-full object-cover transition duration-300 ease-in-out group-hover:scale-110"
    >
  </div>

  <!-- Product Info (reduced padding & spacing) -->
  <div class="p-4 space-y-3">

    <!-- Name & Price (smaller text) -->
    <div class="flex justify-between items-center">
      <h3 class="text-base font-semibold text-gray-900 truncate uppercase">
        <?= htmlspecialchars($row['name']) ?>
      </h3>
      <span class="text-yellow-600 text-sm font-bold">
        ₱<?= number_format($row['price'], 2) ?>
      </span>
    </div>

    <!-- Branch -->
    <p class="text-xs text-gray-600">
      <span class="font-semibold text-gray-800">Available at:</span>
      <?= htmlspecialchars($row['branch_name']) ?>
    </p>

    <!-- Stock & Add to Cart -->
    <div class="flex justify-between items-center pt-2">
      <span class="text-xs font-semibold <?= $row['stock_quantity'] > 0 ? 'text-green-700' : 'text-red-600' ?>">
        <?= $row['stock_quantity'] > 0 ? 'In Stock (' . $row['stock_quantity'] . ')' : 'Out of Stock' ?>
      </span>

      <?php if ($row['stock_quantity'] > 0): ?>
      <div class="flex space-x-2">

       <!-- Add to Cart (slightly bigger) -->
<button 
  class="bg-[#7E825B] hover:bg-[#6E744F] text-white px-3 py-1.5 rounded-none text-sm shadow-sm transition font-semibold add-to-cart-btn flex items-center gap-1"
  title="Add to Cart"
  data-product-id="<?= $row['product_id'] ?>"
  data-name="<?= htmlspecialchars($row['name']) ?>"
  data-price="<?= $row['price'] ?>"
  data-image="<?= htmlspecialchars($row['image']) ?>"
  data-branch-id="<?= $row['branch_id'] ?>"
>
  <i class="fas fa-cart-plus text-sm"></i>
  Add to Cart
</button>


     
      </div>
      <?php else: ?>
        <button 
          class="bg-gray-400 text-white px-4 py-1 rounded-none text-xs cursor-not-allowed"
          disabled>
          Out of Stock
        </button>
      <?php endif; ?>
    </div>

  </div>
</div>

<?php endwhile; ?>
<?php else: ?>
  <p class="text-center col-span-4 text-gray-500">No products found.</p>
<?php endif; ?>

</div>
</div>
</div>
<!-- Pagination Controls -->
<div class="flex justify-center mt-10">
  <nav>
    <ul class="flex space-x-2">
      <?php if ($page > 1): ?>
        <li>
          <a class="px-4 py-2 bg-gray-200 rounded-lg hover:bg-gray-300 transition"
             href="?page=<?= $page - 1; ?>&category=<?= $selectedCategory; ?>&search=<?= $searchTerm; ?>">
             Previous
          </a>
        </li>
      <?php endif; ?>

      <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <li>
          <a class="px-4 py-2 rounded-lg transition <?= ($i == $page) 
              ? 'bg-[#4B5A3B] text-white font-semibold' 
              : 'bg-gray-100 hover:bg-gray-200 text-gray-700'; ?>"
             href="?page=<?= $i; ?>&category=<?= $selectedCategory; ?>&search=<?= $searchTerm; ?>">
             <?= $i; ?>
          </a>
        </li>
      <?php endfor; ?>

      <?php if ($page < $totalPages): ?>
        <li>
          <a class="px-4 py-2 bg-gray-200 rounded-lg hover:bg-gray-300 transition"
             href="?page=<?= $page + 1; ?>&category=<?= $selectedCategory; ?>&search=<?= $searchTerm; ?>">
             Next
          </a>
        </li>
      <?php endif; ?>
    </ul>
  </nav>
</div>

</section>

</main>



<!-- Cart Modal -->
<div id="cartModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
  <div id="cartContent" class="modal bg-white rounded-lg max-w-md w-full mx-4 max-h-[90vh] flex flex-col">

    <!-- Header -->
    <div class="relative p-6 border-b flex justify-between items-center">
      <h3 class="text-2xl font-bold text-gray-800 flex items-center gap-2">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 7M7 13l-1.3 5.2a1 1 0 001 1.3h11.6a1 1 0 001-1.3L17 13M9 21h0M15 21h0" />
        </svg>
        Shopping Cart
      </h3>
      <button id="closeCartModal" class="text-gray-400 hover:text-gray-600">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>
    </div>

    <!-- Scrollable Cart Items -->
    <div id="cartItems" class="p-6 space-y-4 overflow-y-auto flex-1">
      <?php
            if (isset($_SESSION['customer_id'])) {
                $customer_id = $_SESSION['customer_id'];

                $cartQuery = "
    SELECT c.cart_id, c.product_id, c.quantity, p.name, p.price, p.image
    FROM cart c
    INNER JOIN products p ON c.product_id = p.product_id
    WHERE c.customer_id = ?
    ORDER BY c.cart_id DESC
";

                $stmt = $conn->prepare($cartQuery);
                $stmt->bind_param("i", $customer_id);
                $stmt->execute();
                $cartResult = $stmt->get_result();

                $total = 0;

                if ($cartResult && $cartResult->num_rows > 0): ?>
                    <?php while ($item = $cartResult->fetch_assoc()): ?>
                        <div class="cart-item flex items-start space-x-4 border-b border-gray-100 pb-4" id="cart-item-<?= $item['cart_id'] ?>">
    <input type="checkbox" class="select-item mt-2" data-cart-id="<?= $item['cart_id'] ?>" checked>

                            <div class="flex items-center space-x-4">
                                <img src="./web/product/<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="h-16 w-16 object-cover rounded">
                                <div>

                                    <h4 class="font-medium"><?= htmlspecialchars($item['name']) ?></h4>
                                    
                                    <div class="flex items-center space-x-2 mt-1">
                                        <button class="decrease-qty bg-gray-200 px-2 py-1 rounded text-gray-700 hover:bg-gray-300" 
                                            data-cart-id="<?= $item['cart_id'] ?>">–</button>
                                        <span class="quantity"><?= $item['quantity'] ?></span>
                                        <button class="increase-qty bg-gray-200 px-2 py-1 rounded text-gray-700 hover:bg-gray-300" 
                                            data-cart-id="<?= $item['cart_id'] ?>">+</button>
                                    </div>
                                    <p class="text-gray-600 text-sm mt-1">₱<?= number_format($item['price'], 2) ?></p>
                                </div>
                           

                          <button class="remove-btn text-red-500 hover:text-red-700"
    data-id="<?= $item['cart_id'] ?>" 
    data-price="<?= $item['price'] * $item['quantity'] ?>"
    title="Remove item">
    <i class="fas fa-trash-alt"></i>
</button>
 </div>
                        </div>
                        <?php $total += $item['price'] * $item['quantity']; ?>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-gray-500 text-center py-4">Your cart is empty</p>
                <?php endif; ?>
            <?php
            } else {
                echo '<p class="text-center text-gray-500">Please log in to view your cart.</p>';
            }
            ?>
    </div>

    <!-- Actions: Select All & Delete Selected (moved below cart items) -->
    <div class="flex justify-between items-center p-4 border-t border-b">
      <label class="flex items-center gap-2 text-sm text-gray-700">
        <input type="checkbox" id="selectAllCartItems" class="form-checkbox h-4 w-4">
        Select All
      </label>
      <button id="deleteSelectedBtn" class="bg-red-500 text-white px-3 py-1 rounded hover:bg-red-600 text-sm">
        Delete 
      </button>
    </div>

    <!-- Footer -->
    <div class="border-t border-gray-200 p-6">
      <div class="flex justify-between font-medium text-lg mb-4">
        <span>Total:</span>
        <span id="cartTotal">₱0.00</span>
      </div>
      <button id="checkoutBtn" class="w-full bg-black text-white py-2 rounded-md hover:bg-gray-800 transition text-center block font-medium shadow-md">
        Checkout
      </button>
    </div>
  </div>
</div>


    <!-- Footer -->
    <footer class="bg-gray-900 text-gray-400 py-12">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div>
                    <div class="flex items-center space-x-2 mb-4">
                        <img src="https://storage.googleapis.com/workspace-0f70711f-8b4e-4d94-86f1-2a93ccde5887/image/43d5f951-a255-4fe2-844b-feb0181885f9.png" alt="Urban Haven small logo - minimalist geometric leaf design in white" class="h-8 w-8">
                        <span class="text-xl font-bold text-white">Charles</span>
                    </div>
                    <p class="text-sm">Web Developer</p>
                </div>
                
            <div class="border-t border-gray-800 mt-10 pt-6 flex flex-col md:flex-row justify-between items-center">
                <p class="order-last md:order-first text-sm">© 2025. All rights reserved.</p>
               
    </footer>


 <script>

      //brands

    const brandCarousel = document.getElementById('brandInner');
    const brandTotalPages = brandCarousel.children.length;
    let brandCurrentPage = 0;

    document.getElementById('nextBrandBtn').addEventListener('click', () => {
      if (brandCurrentPage < brandTotalPages - 1) {
        brandCurrentPage++;
        brandCarousel.style.transform = `translateX(-${brandCurrentPage * 100}%)`;
      }
    });

    document.getElementById('prevBrandBtn').addEventListener('click', () => {
      if (brandCurrentPage > 0) {
        brandCurrentPage--;
        brandCarousel.style.transform = `translateX(-${brandCurrentPage * 100}%)`;
      }
    });

 // Add product to cart
document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        const productId = this.dataset.productId;
        const name = this.dataset.name;
        const price = this.dataset.price;
        const image = this.dataset.image;
        const branchId = this.dataset.branchId;
        const quantity = 1;

        const bodyData = new URLSearchParams({
            product_id: productId,
            name: name,
            price: price,
            image: image,
            branch_id: branchId,
            quantity: quantity
        });

        fetch('add-to-cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: bodyData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                flyToCartAnimation(this); // Page will reload after animation
            } else {
                console.error('❌ Error: ' + data.message);
            }
        })
        .catch(error => console.error('Error adding to cart:', error));
    });
});

// Fly-to-cart animation with page reload at the end
function flyToCartAnimation(button) {
    const cartIcon = document.querySelector('.relative svg');
    const imgRect = button.getBoundingClientRect();
    const cartRect = cartIcon.getBoundingClientRect();

    const flyingCart = document.createElement('div');
    flyingCart.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" fill="currentColor" 
        class="w-12 h-12 text-gray-700" viewBox="0 0 24 24">
        <path d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zm10 
        0c-1.1 0-1.99.9-1.99 2S15.9 22 17 22s2-.9 2-2-.9-2-2-2zM7.82 
        12l.94 2h7.45c.75 0 1.41-.41 1.75-1.03L21 6H5.21l-.94-2H1v2h2l3.6 
        7.59-1.35 2.44C4.52 17.37 5.48 19 7 19h12v-2H7l1.1-2h7.45c.75 
        0 1.41-.41 1.75-1.03L21 6H7.82z"/>
    </svg>`;
    flyingCart.style.position = 'fixed';
    flyingCart.style.zIndex = 9999;
    flyingCart.style.left = `${imgRect.left}px`;
    flyingCart.style.top = `${imgRect.top}px`;
    flyingCart.style.transition = 'all 0.8s ease-in-out';
    flyingCart.style.pointerEvents = 'none';

    document.body.appendChild(flyingCart);

    setTimeout(() => {
        flyingCart.style.left = `${cartRect.left}px`;
        flyingCart.style.top = `${cartRect.top}px`;
        flyingCart.style.transform = 'scale(0.3)';
        flyingCart.style.opacity = '0';
    }, 10);

    setTimeout(() => {
        flyingCart.remove();
        cartIcon.classList.add('animate-ping-cart');
        setTimeout(() => {
            cartIcon.classList.remove('animate-ping-cart');
            // ✅ Reload page after animation completes
            window.location.reload();
        }, 400);
    }, 900);
}


const modal = document.getElementById('productModal');
const modalImage = document.getElementById('modalImage');
const modalName = document.getElementById('modalName');
const modalDescription = document.getElementById('modalDescription');
const modalCategory = document.getElementById('modalCategory');
const productCards = document.querySelectorAll('.modal-trigger');
const closeBtn = document.querySelector('.close-modal');
const modalUnitType = document.getElementById('modalUnitType');
const modalQtyPerUnit = document.getElementById('modalQtyPerUnit');

// 🔒 Prevent modal opening when clicking 'Add to Cart'
document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
  btn.addEventListener('click', (e) => {
    e.stopPropagation(); // ✅ This prevents triggering the parent modal
    // Optional: add your cart logic here
  });
});

// 🔍 Modal trigger
productCards.forEach(card => {
  card.addEventListener('click', () => {
    modalImage.src = card.getAttribute('data-image');
    modalName.textContent = card.getAttribute('data-name');
    modalDescription.textContent = card.getAttribute('data-description');
    modalCategory.textContent = card.getAttribute('data-category');
    modalUnitType.textContent = card.getAttribute('data-unit-type');
    modalQtyPerUnit.textContent = card.getAttribute('data-qty-per-unit');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
  });
});

// ❌ Close button
closeBtn.addEventListener('click', () => {
  modal.classList.add('hidden');
  modal.classList.remove('flex');
});

// 💨 Click outside to close
window.addEventListener('click', (e) => {
  if (e.target === modal) {
    modal.classList.add('hidden');
    modal.classList.remove('flex');
  }
});


function submitCategory(categoryId) {
    // Set the hidden input value
    document.getElementById('categoryInput').value = categoryId;
    // Submit the form
    document.getElementById('categoryForm').submit();
}

function submitCategory(cat) {
    document.getElementById('categoryInput').value = cat;
    document.getElementById('categoryForm').submit();
}

function submitBrand(brandId) {
    const url = new URL(window.location.href);
    url.searchParams.set('brand', brandId);

    // Keep category and search filters active
    if (document.getElementById('categoryInput')) {
        url.searchParams.set('category', document.getElementById('categoryInput').value);
    }

    window.location.href = url.toString();
}


 // Save scroll position BEFORE refreshing
  window.addEventListener("beforeunload", function () {
    localStorage.setItem("scrollPosition", window.scrollY);
  });

  // Restore scroll AFTER page loads
  window.addEventListener("load", function () {
    const scrollPos = localStorage.getItem("scrollPosition");
    if (scrollPos !== null) {
      window.scrollTo(0, parseInt(scrollPos));
    }
  });

    document.querySelectorAll("a").forEach(link => {
    link.addEventListener("click", () => {
      localStorage.removeItem("scrollPosition");
    });
  });

  

 </script>

</body>
</html>
