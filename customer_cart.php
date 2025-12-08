<?php
include_once "connect.php";
session_start();

if (!isset($_SESSION['customer_id'])) {
    header("Location: dashboard.php?msg=login_required");
    exit();
}

$customer_id = $_SESSION['customer_id'];

// FETCH CART ITEMS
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

// FETCH DEFAULT ADDRESS
$addrQuery = "
SELECT ca.*, c.first_name, c.last_name
FROM customer_address ca
INNER JOIN customers c ON ca.customer_id = c.customer_id
WHERE ca.customer_id = ? AND ca.is_default = 1
LIMIT 1
";
$stmt2 = $conn->prepare($addrQuery);
$stmt2->bind_param("i", $customer_id);
$stmt2->execute();
$defaultAddress = $stmt2->get_result()->fetch_assoc();

// FETCH ALL ADDRESSES
$allAddrQuery = "
SELECT ca.*, c.first_name, c.last_name
FROM customer_address ca
INNER JOIN customers c ON ca.customer_id = c.customer_id
WHERE ca.customer_id = ?
ORDER BY ca.is_default DESC, ca.address_id DESC
";
$stmt3 = $conn->prepare($allAddrQuery);
$stmt3->bind_param("i", $customer_id);
$stmt3->execute();
$allAddresses = $stmt3->get_result();



// 1) Fetch all product IDs, category IDs, and brand IDs from the customer's cart
$cartItemsQuery = "
    SELECT p.category_id, p.brand_id
    FROM cart c
    INNER JOIN products p ON c.product_id = p.product_id
    WHERE c.customer_id = ?
";
$stmtCartItems = $conn->prepare($cartItemsQuery);
$stmtCartItems->bind_param("i", $customer_id);
$stmtCartItems->execute();
$cartItemsResult = $stmtCartItems->get_result();

$categoryIds = [];
$brandIds = [];

while ($row = $cartItemsResult->fetch_assoc()) {
    if ($row['category_id']) $categoryIds[] = $row['category_id'];
    if ($row['brand_id']) $brandIds[] = $row['brand_id'];
}

// Remove duplicates
$categoryIds = array_unique($categoryIds);
$brandIds = array_unique($brandIds);

// If no cart items, show empty
$relatedProducts = [];
if (!empty($categoryIds) || !empty($brandIds)) {
    // Prepare placeholders for IN clause
    $categoryPlaceholders = implode(',', array_fill(0, count($categoryIds), '?'));
    $brandPlaceholders = implode(',', array_fill(0, count($brandIds), '?'));

    // Related Products Query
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

    -- Available stock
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

  WHERE (p.category_id IN ($categoryPlaceholders) OR p.brand_id IN ($brandPlaceholders))
    AND p.product_id NOT IN (
        SELECT product_id FROM cart WHERE customer_id = ?
    )

  ORDER BY p.created_at DESC
  LIMIT 20
";


    $types = str_repeat('i', count($categoryIds)) . str_repeat('i', count($brandIds)) . 'i';
    $stmtRelated = $conn->prepare($relatedQuery);

    // Bind values dynamically
    $bindParams = array_merge($categoryIds, $brandIds, [$customer_id]);
    $stmtRelated->bind_param($types, ...$bindParams);
    $stmtRelated->execute();
    $relatedProducts = $stmtRelated->get_result();
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Your Cart</title>
<script src="https://cdn.tailwindcss.com"></script>
<?php require_once('customer_head.php'); ?>

<style>
/* All checkboxes with .checkbox-custom use checkout button color when checked */
.checkbox-custom:checked {
    accent-color: #7E825B; /* matches checkout button */
}

/* Optional: hover effect for consistency */
.checkbox-custom:hover {
    accent-color: #6E744F; /* matches checkout hover shade */
}
</style>

</head>
<body class="bg-gray-100">

<div class="w-full px-4 md:px-10 py-10 grid grid-cols-1 md:grid-cols-12 gap-8 text-[17px]">

    <!-- CART ITEMS (wider) -->
    <div class="md:col-span-8 bg-white rounded-xl shadow p-8">
        <div class="flex justify-between items-center mb-2">
            <h2 class="text-2xl font-bold">
                Cart
                <span id="cartItemCount" class="text-gray-600 font-medium ml-2">(<?= $cartResult->num_rows ?> items)</span>
            </h2>

            <!-- Remove Selected button -->
            <button id="removeSelected" class="flex items-center text-red-500 font-semibold text-[16px] hover:underline transition">
                🗑 Remove Selected
            </button>
        </div>

        <!-- Select All below the title -->
        <div class="mb-4">
           <label class="flex items-center gap-2 cursor-pointer">
    <input type="checkbox" id="selectAll" class="checkbox-custom h-5 w-5">
    <span class="text-gray-700 font-medium">Select All</span>
</label>

        </div>

        <?php if ($cartResult->num_rows > 0): ?>
            <?php while ($item = $cartResult->fetch_assoc()): ?>
                <div id="cart-item-<?= $item['cart_id'] ?>" class="cart-item border-b py-5">

                    <div class="flex justify-between">
                        <div class="flex items-center gap-5">
                            <input type="checkbox" class="select-item checkbox-custom h-5 w-5" data-cart-id="<?= $item['cart_id'] ?>" checked>


                           <!-- Product Image -->
<a href="product_details.php?id=<?= $item['product_id'] ?>">
    <img src="./web/product/<?= $item['image'] ?>"
         class="h-20 w-20 rounded object-cover">
</a>

                            <div>
                                <!-- Product Name -->
<a href="product_details.php?id=<?= $item['product_id'] ?>">
    <h4 class="font-semibold text-[18px] line-clamp-2 max-w-[600px]">
        <?= htmlspecialchars($item['name']) ?>
    </h4>
</a>
</h4>


                                <!-- Quantity & Remove Button -->
                                <div class="flex items-center gap-3 mt-2">
                                    <button class="decrease-qty bg-gray-200 px-3 py-1 rounded text-lg"
                                            data-cart-id="<?= $item['cart_id'] ?>">–</button>

                                    <span class="quantity text-lg font-semibold"><?= $item['quantity'] ?></span>

                                        <button class="increase-qty bg-gray-200 px-3 py-1 rounded text-lg"
                                                data-cart-id="<?= $item['cart_id'] ?>">+</button>

                                    <button class="remove-btn text-red-500 text-xl ml-3"
                                            data-id="<?= $item['cart_id'] ?>">🗑</button>
                                </div>
                                <!-- Stock remaining -->
<p class="text-sm text-gray-500 stock-left">Stock left: …</p>
                            </div>
                        </div>

                        <!-- Price at top-right -->
                        <div class="font-bold text-[18px] text-gray-900 price">
                            ₱<?= number_format($item['price'], 2) ?>
                        </div>
                    </div>

                </div> 
            <?php endwhile; ?>

       <?php else: ?>
    <div class="text-center py-6">
        <p class="text-gray-500 text-lg mb-4">Your cart is empty.</p>
        <a href="customer_shop.php" 
           class="inline-block bg-[#7E825B] hover:bg-[#6E744F] text-white font-semibold px-6 py-3 rounded-xl transition">
           Continue Shopping
        </a>
    </div>
<?php endif; ?>

    </div>

<!-- ORDER SUMMARY (sticky) -->
<div class="md:col-span-4 bg-white rounded-xl shadow p-8 text-[17px] sticky top-24 h-max">
    <h2 class="text-2xl font-bold mb-6">Order Summary</h2>

<?php if ($defaultAddress): ?>
<div id="addressDiv" 
     class="border-2 border-gray-300 rounded-xl p-4 bg-white cursor-pointer hover:border-gray-500 hover:shadow-lg transition relative"
     onclick="openAddressModal()">

    <!-- Click indicator -->
    <span class="absolute top-2 right-3 text-gray-400 text-sm">Change</span>

    <p class="text-gray-900 font-bold text-[18px]">
        <?= $defaultAddress['first_name'] ?> <?= $defaultAddress['last_name'] ?>
    </p>
    <p class="text-gray-700 text-[16px] mt-1">
        <?= $defaultAddress['address_line1'] ?>, <?= $defaultAddress['city'] ?>, <?= $defaultAddress['province'] ?>
    </p>
    <p class="text-gray-700 text-[16px] mt-1">
        <?= $defaultAddress['postal_code'] ?>
    </p>
    <p class="text-gray-500 text-[15px] mt-1">📞 <?= $defaultAddress['phone_number'] ?></p>
</div>
<?php else: ?>
<p class="text-red-600 text-sm">
    ⚠ No default address set.
    <a href="customer_address.php" class="underline text-blue-600">Add one</a>
</p>
<?php endif; ?>



    <!-- Payment Method -->
    <div class="mt-5">
        <p class="text-gray-800 mb-2 font-semibold text-[16px]">Payment Method:</p>
        <p class="text-gray-900 font-medium">Cash on Delivery (COD)</p>
    </div>

    <hr class="my-5">

    <div class="flex justify-between text-[17px] mb-1">
        <span>Merchandise Subtotal:</span>
        <span id="merchSubtotal" class="font-medium">₱0.00</span>
    </div>

    <div class="flex justify-between text-[17px]">
        <span>Shipping Fee:</span>
        <span class="font-medium">Free</span>
    </div>

    <div class="flex justify-between font-bold text-[22px] mt-4">
        <span>Total:</span>
        <span id="orderSummaryTotal">₱0.00</span>
    </div>
<button id="confirmCheckoutBtn"
        class="w-full mt-7 bg-[#7E825B] text-white py-3 rounded-xl text-lg hover:bg-[#6E744F] transition">
    Checkout
</button>

</div>

</div>

<!-- Address Selection Modal (Bottom Right) -->
<div id="addressModal" 
     class="fixed bottom-4 right-4 bg-white rounded-xl p-6 w-96 shadow-lg border border-gray-200 hidden z-50 transform translate-y-10 opacity-0 transition-all duration-300">
    <h3 class="text-xl font-bold mb-4">Choose Address</h3>
    <ul class="max-h-64 overflow-y-auto">
        <?php while ($addr = $allAddresses->fetch_assoc()): ?>
        <li class="border p-3 rounded mb-2 hover:bg-gray-100 cursor-pointer transition" 
            onclick="selectAddress(<?= $addr['address_id'] ?>)">
            <p class="font-bold"><?= $addr['first_name'] ?> <?= $addr['last_name'] ?></p>
            <p><?= $addr['address_line1'] ?>, <?= $addr['city'] ?>, <?= $addr['province'] ?></p>
            <p><?= $addr['postal_code'] ?> | 📞 <?= $addr['phone_number'] ?></p>
        </li>
        <?php endwhile; ?>
    </ul>
    <button onclick="closeAddressModal()" class="mt-4 px-4 py-2 bg-gray-300 rounded hover:bg-gray-400 transition">Cancel</button>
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
                    data-branch-id="<?= $row['branch_id'] ?>">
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
      <p class="text-center text-gray-500 py-6 text-lg">No related products found.</p>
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
                <p class="order-last md:order-first text-sm">© 2025. All rights reserved.</p> </div>
               
    </footer>
    <!-- Include SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>


    function openAddressModal() {
    document.getElementById('addressModal').classList.remove('hidden');
}

function closeAddressModal() {
    document.getElementById('addressModal').classList.add('hidden');
}

function selectAddress(addressId) {
    // Optional: send AJAX request to set temporary address for this order
    fetch('set_temp_address.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'address_id=' + addressId
    }).then(res => res.json())
    .then(data => {
        if(data.success){
            // Update address div content without page reload
            document.getElementById('addressDiv').innerHTML = data.html;
            closeAddressModal();
        } else {
            alert('Failed to select address');
        }
    });
}
document.addEventListener('DOMContentLoaded', () => {

// ======================================================
// 1) SELECT ALL / CHECKBOXES & UPDATE TOTALS
// ======================================================
const selectAllCheckbox = document.getElementById('selectAll');
const itemCheckboxes = document.querySelectorAll('.select-item');

function updateTotals() {
    let subtotal = 0;
    document.querySelectorAll('.cart-item').forEach(item => {
        const cb = item.querySelector('.select-item');
        if (!cb || !cb.checked) return;

        const priceText = item.querySelector('.price').textContent.replace(/[₱,]/g, '');
        const qty = parseInt(item.querySelector('.quantity').textContent);
        subtotal += parseFloat(priceText) * qty;
    });

    const subtotalElem = document.getElementById('merchSubtotal');
    const totalElem = document.getElementById('orderSummaryTotal');

    const formatted = subtotal.toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

    if (subtotalElem) subtotalElem.textContent = `₱${formatted}`;
    if (totalElem) totalElem.textContent = `₱${formatted}`;
}

if (selectAllCheckbox) {
    selectAllCheckbox.addEventListener('change', () => {
        itemCheckboxes.forEach(cb => cb.checked = selectAllCheckbox.checked);
        updateTotals();
    });
}

itemCheckboxes.forEach(cb => {
    cb.addEventListener('change', () => {
        selectAllCheckbox.checked = Array.from(itemCheckboxes).every(i => i.checked);
        updateTotals();
    });
});

// Initial calculation on load
updateTotals();


    // ======================================================
    // 2) INCREASE / DECREASE QUANTITY
    // ======================================================
 document.querySelectorAll('.increase-qty, .decrease-qty').forEach(btn => {
    btn.addEventListener('click', function () {
        const cartId = this.dataset.cartId;
        const action = this.classList.contains('increase-qty') ? 'increase' : 'decrease';
        const parent = this.closest('.cart-item');

        const qtySpan = parent.querySelector('.quantity');
        const incBtn = parent.querySelector('.increase-qty');
        const stockLabel = parent.querySelector('.stock-left');

        fetch('update_cart.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `cart_id=${cartId}&action=${action}`
        })
        .then(res => res.json())
        .then(data => {

            // If hit stock limit
            if (data.error) {
                alert(data.error);
                incBtn.disabled = true;
                return;
            }

            // Update quantity
            qtySpan.textContent = data.quantity;

            // Show remaining stock
            const remaining = data.available_stock - data.quantity;
            stockLabel.textContent = `Stock left: ${remaining}`;

            // Disable + when reaching limit
            if (data.quantity >= data.available_stock) {
                incBtn.disabled = true;
            } else {
                incBtn.disabled = false;
            }

            // Update totals
            updateTotals();
        });
    });
});

document.querySelectorAll('.cart-item').forEach(item => {
    const qtySpan = item.querySelector('.quantity');
    const incBtn = item.querySelector('.increase-qty');
    const stockLabel = item.querySelector('.stock-left');

    // Optional: you can fetch available_stock via AJAX here
    // For simplicity, just show placeholder
    stockLabel.textContent = "Stock left: …";
    incBtn.disabled = false;
});


    // ======================================================
    // 3) REMOVE SINGLE ITEM
    // ======================================================
    document.querySelectorAll('.remove-btn').forEach(button => {
        button.addEventListener('click', () => {
            const cartId = button.dataset.id;

            Swal.fire({
                title: 'Remove this item?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, remove it!'
            }).then((result) => {
                if (!result.isConfirmed) return;

                fetch('remove_from_cart.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'cart_id=' + cartId
                })
                .then(res => res.text())
                .then(data => {
                    if (data.trim() === 'success') {
                        const item = document.getElementById('cart-item-' + cartId);
                        if (item) item.remove();

                        const newCount = document.querySelectorAll('.cart-item').length;
                        const cartCountElem = document.getElementById('cartItemCount');
                        if (cartCountElem) cartCountElem.textContent = `(${newCount} items)`;

                        updateTotals();

                        Swal.fire({ icon: 'success', title: 'Item removed!', timer: 1200, showConfirmButton: false });
                    } else {
                        Swal.fire('Error', 'Failed to remove item.', 'error');
                    }
                });
            });
        });
    });

    // ======================================================
    // 4) REMOVE SELECTED ITEMS
    // ======================================================
    const removeSelectedBtn = document.getElementById('removeSelected');
    if (removeSelectedBtn) {
        removeSelectedBtn.addEventListener('click', () => {
            const selectedIds = Array.from(itemCheckboxes)
                .filter(cb => cb.checked)
                .map(cb => cb.dataset.cartId);

            if (selectedIds.length === 0) {
                Swal.fire({ icon: "warning", title: "No items selected!", timer: 1200, showConfirmButton: false });
                return;
            }

            Swal.fire({
                title: "Remove selected items?",
                text: "This cannot be undone.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#d33",
                cancelButtonColor: "#3085d6",
                confirmButtonText: "Yes, delete"
            }).then((result) => {
                if (!result.isConfirmed) return;

                fetch("remove_from_cart.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/x-www-form-urlencoded" },
                    body: "cart_ids=" + encodeURIComponent(selectedIds.join(","))
                })
                .then(res => res.text())
                .then(data => {
                    if (data.trim() === "success") {
                        Swal.fire({
                            icon: "success",
                            title: "Items removed!",
                            timer: 1200,
                            showConfirmButton: false,
                            willClose: () => location.reload()
                        });
                    } else {
                        Swal.fire({ icon: "error", title: "Failed to delete items." });
                    }
                });
            });
        });
    }

    // ======================================================
    // 5) PLACE ORDER BUTTON
    // ======================================================
    const checkoutBtn = document.getElementById('confirmCheckoutBtn');
    if (checkoutBtn) {
        checkoutBtn.addEventListener('click', () => {
            const selected = [...document.querySelectorAll('.select-item:checked')]
                .map(cb => cb.dataset.cartId);

            if (selected.length === 0) {
                Swal.fire({ icon: 'warning', title: 'No items selected', text: 'Please select items before placing an order.' });
                return;
            }

            Swal.fire({
                title: 'Place Order?',
                text: `You are about to place an order for ${selected.length} item(s).`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, place order'
            }).then((result) => {
                if (!result.isConfirmed) return;

                fetch('checkout.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ selected_cart_ids: selected })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({ icon: 'success', title: 'Order Placed!', timer: 2000, showConfirmButton: false })
                            .then(() => window.location.href = "customer_cart.php");
                    } else if (data.message === "No default address found.") {
                        Swal.fire({ icon: 'warning', title: 'No default address', confirmButtonText: 'Go to Address' })
                            .then(() => window.location.href = "customer_address.php");
                    } else {
                        Swal.fire({ icon: 'error', title: 'Checkout Failed', text: data.message || 'Something went wrong.' });
                    }
                }).catch(err => {
                    console.error("Checkout error:", err);
                    Swal.fire({ icon: 'error', title: 'Error', text: 'Something went wrong. Please try again.' });
                });
            });
        });
    }

    // ======================================================
    // 6) ADD TO CART
    // ======================================================
   document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
    btn.addEventListener('click', function (e) {
        e.stopPropagation(); // ✅ Prevent parent click from firing

        const productId = this.dataset.productId;
        const name = this.dataset.name;
        const price = this.dataset.price;
        const image = this.dataset.image || '';
        const branchId = this.dataset.branchId || '';
        const quantity = 1;

        const bodyData = new URLSearchParams({
            product_id: productId,
            name, price, image, branch_id: branchId, quantity
        });

        fetch('add-to-cart.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: bodyData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) flyToCartAnimation(this);
            else Swal.fire({ icon: 'error', title: 'Failed to add to cart', text: data.message });
        })
        .catch(err => console.error('Add to cart error:', err));
    });
});


    // Fly-to-cart animation
    function flyToCartAnimation(button) {
        button.disabled = true;
        const cartIcon = document.querySelector('.relative svg');
        if (!cartIcon) return;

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
                window.location.reload();
            }, 400);
        }, 900);
    }

});

document.addEventListener('DOMContentLoaded', () => {
    const prevBtn = document.getElementById('prevRelatedBtn');
    const nextBtn = document.getElementById('nextRelatedBtn');
    const container = document.getElementById('relatedProductsInner');

    if (!container) return;

    // Get all pages inside the container
    const pages = Array.from(container.children);
    let currentPage = 0;
    const totalPages = pages.length;

    // Function to show a specific page
    function showPage(page) {
        const offset = page * 100; // Each page takes 100% width
        container.style.transform = `translateX(-${offset}%)`;
    }

    // Previous button click
    prevBtn.addEventListener('click', () => {
        if (currentPage > 0) {
            currentPage--;
            showPage(currentPage);
        }
    });

    // Next button click
    nextBtn.addEventListener('click', () => {
        if (currentPage < totalPages - 1) {
            currentPage++;
            showPage(currentPage);
        }
    });

    // Optional: Disable buttons at edges
    function updateButtons() {
        prevBtn.disabled = currentPage === 0;
        nextBtn.disabled = currentPage === totalPages - 1;
    }

    // Update buttons initially and on page change
    showPage(currentPage);
    updateButtons();
    prevBtn.addEventListener('click', updateButtons);
    nextBtn.addEventListener('click', updateButtons);
});


function openAddressModal() {
    const modal = document.getElementById('addressModal');
    modal.classList.remove('hidden');
    setTimeout(() => {
        modal.classList.remove('translate-y-10', 'opacity-0');
    }, 10); // small timeout to trigger transition
}

function closeAddressModal() {
    const modal = document.getElementById('addressModal');
    modal.classList.add('translate-y-10', 'opacity-0');
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 300); // match transition duration
}

</script>

</body>
</html>
