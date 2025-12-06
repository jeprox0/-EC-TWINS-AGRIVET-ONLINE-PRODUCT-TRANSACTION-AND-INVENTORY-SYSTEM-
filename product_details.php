<?php
include_once "connect.php";
session_start();

// Block users from accessing customer-only pages
if (isset($_SESSION['user_type']) && $_SESSION['user_type'] !== 'customer') {
    header("Location: dashboard.php?msg=access_denied");
    exit();
}

// OPTIONAL: Block unauthenticated users too
if (!isset($_SESSION['customer_id'])) {
    header("Location: dashboard.php?msg=login_required");
    exit();
}

// Get product ID from URL
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($product_id <= 0) {
    echo "Invalid Product ID.";
    exit();
}
$query = "
   SELECT 
    p.product_id,
    p.name,
    p.description,
    p.price,
    p.image,
    p.unit_type,
    p.qty_per_unit,
    p.category_id,          -- add this
    p.brand_id,             -- add this
    c.name AS category_name,
    br.name AS brand_name,
    br.logo AS brand_logo,
    b.branch_id,
    b.name AS branch_name,
    i.quantity AS stock_quantity,
    i.expiration_date
FROM inventory i
INNER JOIN products p ON i.product_id = p.product_id
INNER JOIN branches b ON i.branch_id = b.branch_id
LEFT JOIN brands br ON p.brand_id = br.brand_id
LEFT JOIN categories c ON p.category_id = c.category_id
WHERE p.product_id = ? AND i.quantity > 0
ORDER BY i.expiration_date ASC
LIMIT 1
";


$stmt = $conn->prepare($query);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();

if (!$product) {
    echo "Product not found or out of stock.";
    exit();
}

// --- Related Products ---
// Use current product's category and brand
$categoryId = $product['category_id'] ?? null;
$brandId = $product['brand_id'] ?? null;

$relatedProducts = [];
if ($categoryId || $brandId) {
 $relatedQuery = "
    SELECT 
        p.product_id,
        p.name,
        p.description,
        p.price,
        p.image,
        p.unit_type,
        p.qty_per_unit,
        c.name AS category_name,
        br.name AS brand_name,
        b.branch_id,
        b.name AS branch_name,

        -- Available stock (never negative)
        COALESCE(i.stock_quantity, 0) AS stock_quantity

    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    LEFT JOIN brands br ON p.brand_id = br.brand_id

    LEFT JOIN (
        SELECT 
            product_id, 
            branch_id, 
            SUM(GREATEST(quantity - quantity_reserved, 0)) AS stock_quantity
        FROM inventory
        GROUP BY product_id, branch_id
    ) i ON i.product_id = p.product_id

    LEFT JOIN branches b ON b.branch_id = i.branch_id

    WHERE (p.category_id = ? OR p.brand_id = ?)
      AND p.product_id != ?

    ORDER BY p.created_at DESC
    LIMIT 20
";

    $stmtRelated = $conn->prepare($relatedQuery);
    $stmtRelated->bind_param("iii", $categoryId, $brandId, $product_id);
    $stmtRelated->execute();
    $relatedProducts = $stmtRelated->get_result();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($product['name']) ?> | Product Details</title>
   <script src="https://cdn.tailwindcss.com"></script>
<?php require_once('customer_head.php'); ?>

    <style>

      #bestSellerCarousel {
  transition: transform 0.5s ease-in-out;
}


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

       
    </style>
</head>
<body class="bg-gray-50">

<div class="container mx-auto px-4 py-10">
 <div class="flex flex-col md:flex-row gap-10 p-4 bg-white rounded-lg shadow-md">
   <!-- Product Image -->
<div class="md:w-1/2">
    <img src="web/product/<?= htmlspecialchars($product['image']) ?>" 
         alt="<?= htmlspecialchars($product['name']) ?>" 
         class="w-full h-auto object-cover rounded-lg shadow-md">
</div>

<!-- Product Info -->
<div class="md:w-1/2 flex flex-col gap-4">

    <!-- Product Name -->
    <h1 class="text-2xl font-bold  pb-2">
        <?= htmlspecialchars($product['name']) ?>
    </h1>
<!-- Product Description -->
<div class="mt-6 mb-6">
    <h2 class="text-lg font-bold mb-2">Description:</h2>
    <p class="text-gray-700">
        <?= nl2br(htmlspecialchars($product['description'])) ?>
    </p>
</div>



    <!-- TWO BORDER SECTIONS SIDE BY SIDE -->
    <div class="flex flex-col md:flex-row gap-4">

        <!-- LEFT SIDE BORDER (Brand, Unit, Qty, Stock) -->
        <div class="border p-4 w-full md:w-1/2 flex flex-col gap-3 text-sm">

            <div>
                <span class="font-semibold">Brand:</span> 
                <?= htmlspecialchars($product['brand_name'] ?? 'Unknown') ?>
            </div>

            <div>
                <span class="font-semibold">Unit:</span> 
                <?= ucfirst(htmlspecialchars($product['unit_type'])) ?>
            </div>

            <div>
                <span class="font-semibold">Qty per Unit:</span> 
                <?= htmlspecialchars($product['qty_per_unit']) ?> 
                <?= ($product['unit_type'] === 'sack' ? 'kg' : ($product['unit_type'] === 'box' ? 'pcs' : '')) ?>
            </div>

            <div class="<?= $product['stock_quantity'] > 0 ? 'text-green-700' : 'text-red-600' ?>">
                <?= $product['stock_quantity'] > 0 ? 'In Stock (' . $product['stock_quantity'] . ')' : 'Out of Stock' ?>
            </div>
        </div>

 <!-- RIGHT SIDE BORDER (Price + Add to Cart) -->
<div class="border p-4 w-full md:w-1/2 flex flex-col justify-between">

    <div>
        <div class="text-2xl font-bold text-yellow-600">
            ₱<?= number_format($product['price'], 2) ?>
        </div>
        <div class="text-sm text-green-700 font-semibold mt-1">
            FREE SHIPPING
        </div>
    </div>

    <?php if ($product['stock_quantity'] > 0): ?>
       <button 
    class="add-to-cart-btn bg-[#7E825B] hover:bg-[#6E744F] text-white px-4 py-2 rounded shadow mt-4 transition"
    data-product-id="<?= $product['product_id'] ?>"
    data-name="<?= htmlspecialchars($product['name']) ?>"
    data-price="<?= $product['price'] ?>"
    data-image="web/product/<?= htmlspecialchars($product['image']) ?>"
    data-branch-id="<?= $product['branch_id'] ?>"
>
    Add to Cart
</button>

    <?php endif; ?>

</div>


    </div>
</div>
</div>





<!-- Cart Modal -->
<div id="cartModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
   <div id="cartContent" class="modal bg-white rounded-lg max-w-md w-full mx-4 max-h-[90vh] flex flex-col">

        
        <!-- Header -->
        <div class="relative p-6 border-b">
    <button id="closeCartModal" class="absolute right-4 top-4 text-gray-400 hover:text-gray-600">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
    </button>

    <h3 class="text-2xl font-bold text-gray-800 flex items-center gap-2">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 7M7 13l-1.3 5.2a1 1 0 001 1.3h11.6a1 1 0 001-1.3L17 13M9 21h0M15 21h0" />
        </svg>
        Shopping Cart
    </h3>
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

        <!-- Footer -->
        <div class="border-t border-gray-200 p-6">
            <div class="flex justify-between font-medium text-lg mb-4">
                <span>Total:</span>
                <span id="cartTotal">₱<?= number_format($total ?? 0, 2) ?></span>
            </div>
            <button id="checkoutBtn" 
        class="w-full bg-black text-white py-2 rounded-md hover:bg-gray-800 transition text-center block font-medium shadow-md">
  Checkout
</button>


        </div>
    </div>
</div>
<!-- Order Summary Modal -->
<div id="orderSummaryModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
  <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4 max-h-[90vh] flex flex-col overflow-hidden">

   <!-- Header -->
<div class="relative p-6 border-b bg-[#A13D36]">
  <button id="closeOrderSummary" class="absolute right-4 top-4 text-[#F5EAD6] hover:text-[#4B5A3B] transition">
    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
    </svg>
  </button>
  <h3 class="text-2xl font-bold text-[#F5EAD6]">Order Summary</h3>
</div>


    <!-- Default Address Section -->
    <div class="p-6 border-b bg-gray-50">
      <?php if ($defaultAddress): ?>
        <p class="font-semibold text-gray-900 text-lg">
          <?= htmlspecialchars($defaultAddress['first_name'] . ' ' . $defaultAddress['last_name']) ?>
        </p>
        <p class="text-gray-700 leading-snug mt-1">
          <?= htmlspecialchars($defaultAddress['address_line1']) ?>
          <?php if (!empty($defaultAddress['address_line2'])): ?>
            , <?= htmlspecialchars($defaultAddress['address_line2']) ?>
          <?php endif; ?>,
          <?= htmlspecialchars($defaultAddress['city']) ?>, 
          <?= htmlspecialchars($defaultAddress['province']) ?> 
          <?= htmlspecialchars($defaultAddress['postal_code']) ?>
        </p>
        <p class="text-sm text-gray-500 mt-2 flex items-center">
          <span class="mr-1">📞</span> <?= htmlspecialchars($defaultAddress['phone_number']) ?>
        </p>
      <?php else: ?>
        <p class="text-red-600 text-sm">
          ⚠️ No default address found. 
          <a href="customer_address.php" class="text-emerald-600 underline">Add one here</a>.
        </p>
      <?php endif; ?>
    </div>

    <!-- Order Items -->
    <div id="orderSummaryItems" class="p-6 space-y-4 overflow-y-auto flex-1 bg-white">
      <p class="text-gray-500 text-center">Loading your order...</p>
    </div>

    <!-- Footer -->
    <div class="border-t border-gray-200 p-6 bg-gray-50 space-y-5">
      
      <!-- Payment Method -->
      <div class="bg-white p-4 rounded-xl shadow-sm border">
        <h4 class="font-semibold text-gray-800 mb-3">Payment Method</h4>
        <label class="flex items-center space-x-3">
          <input type="radio" name="payment_method" value="COD" checked
                 class="text-emerald-600 focus:ring-emerald-500">
          <span class="text-gray-700">Cash on Delivery (COD)</span>
        </label>
      </div>

      <!-- Payment Details -->
      <div class="bg-white p-4 rounded-xl shadow-sm border">
        <h4 class="font-semibold text-gray-800 mb-3">Payment Details</h4>
        <div class="flex justify-between text-gray-700 mb-1">
          <span>Merchandise Subtotal:</span>
          <span id="merchSubtotal">₱0.00</span>
        </div>
        <div class="flex justify-between text-gray-700 mb-1">
          <span>Shipping Fee:</span>
          <span id="shippingFee">₱0.00</span>
        </div>
        <div class="flex justify-between font-bold text-lg mt-3 text-gray-900">
          <span>Total:</span>
          <span id="orderSummaryTotal">₱<?= number_format($total ?? 0, 2) ?></span>
        </div>
      </div>

     <!-- Confirm Button -->
<button id="confirmCheckoutBtn" 
        class="w-full bg-[#A13D36] text-[#F5EAD6] py-3 rounded-xl font-semibold shadow-md border border-[#4B5A3B] hover:bg-[#4B5A3B] hover:text-white transition transform hover:scale-[1.02]">
  Place Order
</button>

    </div>
  </div>
</div>

<section class="relative">
  <div class="container mx-auto px-4 py-10">
    <!-- Section Title -->
    <h2 class="text-lg md:text-xl font-sans font-bold text-left text-gray-800 mb-6 tracking-tight">
      Related Products
    </h2>

    <?php if ($relatedProducts && $relatedProducts->num_rows > 0): ?>
    <div class="relative">
      <!-- Back Button -->
      <button id="prevRelatedBtn" class="absolute left-0 top-1/2 -translate-y-1/2 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-full z-10">
        &lt;
      </button>

      <!-- Next Button -->
      <button id="nextRelatedBtn" class="absolute right-0 top-1/2 -translate-y-1/2 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-full z-10">
        &gt;
      </button>

      <!-- Products Container -->
      <div class="overflow-hidden">
        <div class="flex transition-transform duration-700 ease-in-out" id="relatedProductsInner">
          <?php
          $pageSize = 5;
          $i = 0;
          $totalRows = mysqli_num_rows($relatedProducts);
          while ($row = mysqli_fetch_assoc($relatedProducts)):
            if ($i % $pageSize === 0):
              $firstInPage = true;
              echo '<div class="flex space-x-6 flex-shrink-0 w-full">';
            endif;
          ?>
          <div 
            class="bg-white min-w-[250px] flex-shrink-0 shadow-lg hover:shadow-2xl transition-transform transform hover:-translate-y-1 duration-300 cursor-pointer <?= $firstInPage ? 'ml-16' : '' ?>"
            onclick="window.location.href='product_details.php?id=<?= $row['product_id'] ?>'">
            
            <!-- Image -->
            <div class="h-40 overflow-hidden relative group">
              <img src="web/product/<?= htmlspecialchars($row['image']) ?>" 
                   alt="<?= htmlspecialchars($row['name']) ?>" 
                   class="w-full h-full object-cover transition duration-300 ease-in-out group-hover:scale-110">
            </div>

            <!-- Product Info -->
            <div class="p-4 space-y-3">
              <div class="flex justify-between items-center">
               <h3 class="text-sm font-semibold text-gray-900 uppercase">
                  <?= htmlspecialchars(strlen($row['name']) > 15 ? substr($row['name'],0,15).'…' : $row['name']) ?>
                </h3>

                <span class="text-yellow-600 text-sm font-bold">
                  ₱<?= number_format($row['price'], 2) ?>
                </span>
              </div>

              <p class="text-xs text-gray-600">
                <span class="font-semibold text-gray-800">Available at:</span>
                <?= htmlspecialchars($row['branch_name'] ?? 'N/A') ?>
              </p>

              <div class="flex justify-between items-center pt-2">
                <span class="text-xs font-semibold <?= ($row['stock_quantity'] ?? 0) > 0 ? 'text-green-700' : 'text-red-600' ?>">
                  <?= ($row['stock_quantity'] ?? 0) > 0 ? 'In Stock (' . $row['stock_quantity'] . ')' : 'Out of Stock' ?>
                </span>

                <?php if (($row['stock_quantity'] ?? 0) > 0): ?>
                  <button 
    class="bg-[#7E825B] hover:bg-[#6E744F] text-white px-2 py-1.5 rounded-none text-xs shadow-sm transition font-semibold add-to-cart-btn flex items-center gap-1"
    data-product-id="<?= $row['product_id'] ?>" 
    data-name="<?= htmlspecialchars($row['name']) ?>"
    data-price="<?= $row['price'] ?>" 
    data-image="<?= htmlspecialchars($row['image']) ?>"
    data-branch-id="<?= $row['branch_id'] ?>"
>
    <i class="fas fa-cart-plus"></i>
    Add to Cart
</button>

                <?php else: ?>
                  <button class="bg-gray-400 text-white px-5 py-2 rounded-none text-sm cursor-not-allowed" disabled>
                    Out of Stock
                  </button>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <?php
            $i++;
            $firstInPage = false;
            if ($i % $pageSize === 0 || $i === $totalRows):
              echo '</div>';
            endif;
          endwhile;
          ?>
        </div>
      </div>
    </div>

    <?php else: ?>
      <div class="text-center py-6">
        <p class="text-gray-500 text-lg mb-4">No related products found.</p>
        <a href="customer_shop.php" 
           class="inline-block bg-[#7E825B] hover:bg-[#6E744F] text-white font-semibold px-6 py-3 rounded-xl transition">
           Continue Shopping
        </a>
      </div>
    <?php endif; ?>
  </div>
</section>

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
            </div>
               
    </footer>

    <script>

        document.addEventListener('DOMContentLoaded', () => {
    const prevBtn = document.getElementById('prevRelatedBtn');
    const nextBtn = document.getElementById('nextRelatedBtn');
    const container = document.getElementById('relatedProductsInner');

    if (!container) return;

    const pageSize = 5; // same as PHP
    const totalItems = container.querySelectorAll('> div > div').length;
    const totalPages = Math.ceil(totalItems / pageSize);
    let currentPage = 0;

    // Helper function to scroll to a page
    function showPage(page) {
        const offset = page * 100; // 100% per "page" width
        container.style.transform = `translateX(-${offset}%)`;
    }

    // Previous button
    prevBtn.addEventListener('click', () => {
        if (currentPage > 0) {
            currentPage--;
            showPage(currentPage);
        }
    });

    // Next button
    nextBtn.addEventListener('click', () => {
        if (currentPage < totalPages - 1) {
            currentPage++;
            showPage(currentPage);
        }
    });
});
        document.addEventListener('DOMContentLoaded', function () {
    const cartBtn = document.getElementById('cartButton');
    const cartCount = document.getElementById('cartCount');
    const cartModal = document.getElementById('cartModal');
    const closeCartModal = document.getElementById('closeCartModal');
    const cartItems = document.getElementById('cartItems');
    const cartTotal = document.getElementById('cartTotal');
    const cartContent = document.getElementById('cartContent');

    // Open cart modal
    cartBtn.addEventListener('click', () => {
        cartModal.classList.remove('hidden');
        loadCart(); // Refresh cart display
    });

    closeCartModal.addEventListener('click', () => {
        cartModal.classList.add('hidden');
    });

    // Close modal if clicked outside the modal content
    cartModal.addEventListener('click', (event) => {
        if (!cartContent.contains(event.target)) {
            cartModal.classList.add('hidden');
        }
    });

    // Load cart when page loads
    loadCart();
});


    // Update cart count and modal display
    function updateCartDisplay(cart) {
        cartItems.innerHTML = '';
        let total = 0;

        if (cart.length === 0) {
            cartItems.innerHTML = '<p class="text-gray-500 text-center py-4">Your cart is empty</p>';
            cartCount.classList.add('hidden');
            cartTotal.textContent = '₱0.00';
            return;
        }

        cart.forEach(item => {
            total += item.price * item.quantity;
            const itemEl = document.createElement('div');
            itemEl.className = 'flex justify-between items-center border-b border-gray-100 pb-4';
            itemEl.innerHTML = `
                <div class="flex items-center space-x-4">
                    <img src="${item.image}" alt="${item.name}" class="h-16 w-16 object-cover rounded">
                    <div>
                        <h4 class="font-medium">${item.name}</h4>
                        <p class="text-gray-600 text-sm">₱${item.price} x ${item.quantity}</p>
                    </div>
                </div>
                <button class="remove-from-cart text-red-500 hover:text-red-700" data-id="${item.product_id}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </button>
            `;
            cartItems.appendChild(itemEl);
        });

        cartTotal.textContent = `₱${total.toFixed(2)}`;
        cartCount.textContent = cart.reduce((sum, item) => sum + item.quantity, 0);
        cartCount.classList.remove('hidden');

    }
    document.addEventListener('DOMContentLoaded', function () {
    const cartModal = document.getElementById('cartModal');
    const cartItems = document.getElementById('cartItems');
    const cartTotal = document.getElementById('cartTotal');

    // Handle checkbox change
    cartItems.addEventListener('change', function (e) {
        if (e.target.classList.contains('select-item')) {
            recalculateTotal();
        }
    });

   // ✅ Make whole row clickable to toggle checkbox
    cartItems.addEventListener('click', function (e) {
        // Prevent toggling when clicking buttons or inputs
        if (
            e.target.tagName === 'BUTTON' ||
            e.target.tagName === 'INPUT' ||
            e.target.closest('button')
        ) return;

        const cartItem = e.target.closest('.cart-item');
        if (cartItem) {
            const checkbox = cartItem.querySelector('.select-item');
            if (checkbox) {
                checkbox.checked = !checkbox.checked;
                recalculateTotal(); // ✅ This now works correctly
            }
        }
    });
    function recalculateTotal() {
        let total = 0;

        document.querySelectorAll('.cart-item').forEach(item => {
            const checkbox = item.querySelector('.select-item');
            if (checkbox && checkbox.checked) {
                const priceText = item.querySelector('p.text-gray-600').textContent.replace(/[₱,]/g, '');
                const quantity = parseInt(item.querySelector('.quantity')?.textContent || 1);
                const price = parseFloat(priceText) || 0;
                total += price * quantity;
            }
        });

        cartTotal.textContent = `₱${total.toFixed(2)}`;
    }

    // Initial calculation
    recalculateTotal();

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
const modalBrand = document.getElementById('modalBrand'); // ✅ added
const modalUnitType = document.getElementById('modalUnitType');
const modalQtyPerUnit = document.getElementById('modalQtyPerUnit');
const productCards = document.querySelectorAll('.modal-trigger');
const closeBtn = document.querySelector('.close-modal');

// 🔒 Prevent modal opening when clicking 'Add to Cart'
document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
  btn.addEventListener('click', (e) => {
    e.stopPropagation(); // ✅ Prevent triggering the modal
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
    modalBrand.textContent = card.getAttribute('data-brand'); // ✅ new line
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

    </script>
</body>
</html>
