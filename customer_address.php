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

$selectedCategory = $_GET['category'] ?? ''; // Get selected category from URL
$searchTerm = $_GET['search'] ?? '';         // Get search term from URL

$filters = [];

if (!empty($selectedCategory)) {
    $filters[] = "c.category_id = " . intval($selectedCategory);
}

if (!empty($searchTerm)) {
    $safeSearch = mysqli_real_escape_string($conn, $searchTerm);
    $filters[] = "p.name LIKE '%$safeSearch%'";
}

$whereConditions = "i.quantity >= 0";
if (!empty($filters)) {
    $whereConditions .= " AND " . implode(" AND ", $filters);
}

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
    b.branch_id,
    b.name AS branch_name,
    i.quantity AS stock_quantity
  FROM inventory i
  INNER JOIN products p ON i.product_id = p.product_id
  INNER JOIN branches b ON i.branch_id = b.branch_id
  WHERE i.quantity > 0
  ORDER BY p.name, b.name
";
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
<body class="bg-gray-50 font-sans">
<?php require_once('customer_head.php'); ?>

<!-- Hero Section -->
<section class="py-20">
    <div class="container mx-auto px-4">

        <!-- CENTERED HEADING -->
        <h3 class="text-4xl md:text-5xl font-bold text-gray-800 text-center mb-10">
            Your Addresses
        </h3>

        <!-- 2-COLUMN LAYOUT -->
        <div class="flex flex-col md:flex-row gap-10">

            <!-- LEFT SIDE — ADDRESS LIST -->
            <div class="md:w-1/2 ml-6"> <!-- added left margin -->
                
                <?php
                $query = "SELECT address_id, address_line1, address_line2, city, province, postal_code, phone_number, is_default
                          FROM customer_address 
                          WHERE customer_id = ?";

                $stmt = $conn->prepare($query);
                $stmt->bind_param("i", $_SESSION['customer_id']);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows > 0) {
                    echo '<ul class="space-y-4">';

                    while ($row = $result->fetch_assoc()) {
                        $defaultBadge = $row['is_default']
                            ? '<span class="ml-2 px-2 py-1 bg-emerald-500 text-white text-xs rounded">Default</span>'
                            : '';

                        echo '<li class="p-4 border rounded-lg shadow-sm bg-white flex justify-between items-start">';

                        // Address Data
                        echo '<div>';
                        echo '<p class="font-semibold">' . htmlspecialchars($row['address_line1']) . $defaultBadge . '</p>';
                        if (!empty($row['address_line2'])) {
                            echo '<p>' . htmlspecialchars($row['address_line2']) . '</p>';
                        }
                        echo '<p>' . htmlspecialchars($row['city']) . ', ' . htmlspecialchars($row['province']) . '</p>';
                        echo '<p>' . htmlspecialchars($row['postal_code']) . '</p>';
                        echo '<p class="text-sm text-gray-600"> ' . htmlspecialchars($row['phone_number']) . '</p>';

                        if (!$row['is_default']) {
                            echo '<form action="set_default_address.php" method="POST" class="mt-2">
                                    <input type="hidden" name="address_id" value="' . $row['address_id'] . '">
                                    <button type="submit" class="text-emerald-600 text-sm hover:underline">
                                        Set as Default
                                    </button>
                                  </form>';
                        }
                        echo '</div>';

                        // Action icons
                        echo '<div class="flex space-x-2">';
                        echo '<button 
                                class="text-blue-500 hover:text-blue-700 editBtn"
                                data-id="' . $row['address_id'] . '"
                                data-line1="' . htmlspecialchars($row['address_line1']) . '"
                                data-line2="' . htmlspecialchars($row['address_line2']) . '"
                                data-city="' . htmlspecialchars($row['city']) . '"
                                data-province="' . htmlspecialchars($row['province']) . '"
                                data-postal="' . htmlspecialchars($row['postal_code']) . '"
                                data-phone="' . htmlspecialchars($row['phone_number']) . '">
                                <i class="fas fa-edit"></i>
                              </button>';

                       echo '<a href="delete_address.php?id=' . $row['address_id'] . '" 
          class="text-red-500 hover:text-red-700 deleteAddressBtn"
          data-id="' . $row['address_id'] . '">
          <i class="fas fa-trash"></i>
      </a>';
echo '</div>';

                        echo '</li>';
                    }
                    echo '</ul>';
                } else {
                    echo '<p class="text-gray-600 ml-4">No saved addresses.</p>';
                }
                ?>
            </div>

            <!-- RIGHT SIDE — ADD ADDRESS FORM (NO MORE MODAL) -->
            <div class="md:w-1/2 bg-white p-6 rounded-lg shadow">

                <h2 class="text-2xl font-bold mb-4">Add New Address</h2>

                <form action="insert_address.php" method="POST" class="space-y-4">
                    <input type="text" name="address_line1" placeholder="Street" required class="w-full border p-2 rounded">
                    <input type="text" name="address_line2" placeholder="Floor/Unit/Room # (optional)" class="w-full border p-2 rounded">
                    <input type="text" name="city" placeholder="City" required class="w-full border p-2 rounded">
                    <input type="text" name="province" placeholder="Province" required class="w-full border p-2 rounded">
                    <input type="text" name="postal_code" placeholder="Postal Code" required class="w-full border p-2 rounded">
                    <input type="text" name="phone_number" placeholder="Phone Number" required class="w-full border p-2 rounded">

                    <button type="submit" class="px-4 py-2 bg-[#7E825B] hover:bg-[#6E744F] text-white rounded hover:bg-emerald-700 w-full">
                        Save Address
                    </button>
                </form>
            </div>

        </div>
    </div>
</section>


<!-- Edit Address Modal -->
<div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
    <div class="bg-white p-6 rounded-lg shadow-lg w-full max-w-md">
        <h2 class="text-2xl font-bold mb-4">Edit Address</h2>
        <form action="update_address.php" method="POST" class="space-y-4">
            <input type="hidden" name="address_id" id="edit_address_id">
            <input type="text" name="address_line1" id="edit_line1" required class="w-full border p-2 rounded">
            <input type="text" name="address_line2" id="edit_line2" class="w-full border p-2 rounded">
            <input type="text" name="city" id="edit_city" required class="w-full border p-2 rounded">
            <input type="text" name="province" id="edit_province" required class="w-full border p-2 rounded">
            <input type="text" name="postal_code" id="edit_postal" required class="w-full border p-2 rounded">
            <input type="text" name="phone_number" id="edit_phone" required class="w-full border p-2 rounded">

            <div class="flex justify-end space-x-2">
                <button type="button" id="closeEditModal" class="px-4 py-2 bg-gray-300 rounded">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-emerald-600 text-white rounded hover:bg-emerald-700">Update</button>
            </div>
        </form>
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

<script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
 <script>

document.addEventListener("DOMContentLoaded", () => {
    const editModal = document.getElementById("editModal");
    const closeEditModal = document.getElementById("closeEditModal");

    // Use event delegation for dynamically loaded edit buttons
    document.body.addEventListener("click", function(e) {
        if (e.target.closest(".editBtn")) {
            const button = e.target.closest(".editBtn");

            document.getElementById("edit_address_id").value = button.dataset.id;
            document.getElementById("edit_line1").value = button.dataset.line1;
            document.getElementById("edit_line2").value = button.dataset.line2;
            document.getElementById("edit_city").value = button.dataset.city;
            document.getElementById("edit_province").value = button.dataset.province;
            document.getElementById("edit_postal").value = button.dataset.postal;
            document.getElementById("edit_phone").value = button.dataset.phone;

            editModal.classList.remove("hidden");
        }
    });

    closeEditModal.addEventListener("click", () => {
        editModal.classList.add("hidden");
    });
});
 
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.deleteAddressBtn').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault(); // prevent default navigation
            const url = this.href; // get delete URL

            Swal.fire({
                title: 'Are you sure?',
                text: "Do you really want to delete this address?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'No, keep it'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = url; // proceed to delete
                }
            });
        });
    });
});
</script>

</body>
</html>
