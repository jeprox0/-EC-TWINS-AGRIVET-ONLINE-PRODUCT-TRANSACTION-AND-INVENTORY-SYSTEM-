<?php
include_once "connect.php";
session_start();
if (isset($_SESSION['username'])) {
  // If already logged in, redirect based on user type
  if ($_SESSION['user_type'] === 'customer') {
    header("Location: customer_home.php");
  } else {
    header("Location: web/user/home.php");
  }
  exit();
}

if (isset($_GET['login']) && $_GET['login'] === 'error') {
  echo "<script>alert('Login failed: Invalid username or password.');</script>";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $username = $_POST["username"];
  $password = $_POST["password"];

  // FIRST: Try to log in as a system user
  $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
  $stmt->bind_param("s", $username);
  $stmt->execute();
  $user_result = $stmt->get_result();

  if ($user_result && $user_result->num_rows === 1) {
    $user = $user_result->fetch_assoc();

    if (password_verify($password, $user['password'])) {
      $_SESSION["user_id"] = $user["user_id"];
      $_SESSION["username"] = $user["username"];
      $_SESSION["first_name"] = $user["first_name"];
      $_SESSION["last_name"] = $user["last_name"];
      $_SESSION["status"] = $user["status"];
      $_SESSION["address"] = $user["address"];
      $_SESSION["user_type"] = $user["user_type"];

      header("Location: web/user/home.php");
      exit();
    }
  }

  // SECOND: Try to log in as a customer
  $stmt = $conn->prepare("SELECT * FROM customers WHERE email = ?");
  $stmt->bind_param("s", $username);
  $stmt->execute();
  $cust_result = $stmt->get_result();

  if ($cust_result && $cust_result->num_rows === 1) {
    $cust = $cust_result->fetch_assoc();

    if (password_verify($password, $cust['password'])) {
      $_SESSION["customer_id"] = $cust["customer_id"];
      $_SESSION["username"] = $cust["email"];
      $_SESSION["first_name"] = $cust["first_name"];
      $_SESSION["last_name"] = $cust["last_name"];

      $_SESSION["user_type"] = "customer";

      header("Location: customer_dashboard.php");
      exit();
    }
  }

  // If login fails for both
  header("Location: index.php?login=error");
  exit();
}
$selectedCategory = $_GET['category'] ?? '';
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



// Pagination setup
$limit = 9; // Number of products per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max($page, 1); // Prevent negative page numbers
$offset = ($page - 1) * $limit;

// Count total matching products for pagination
$countQuery = "
  SELECT COUNT(*) AS total
  FROM inventory i
  INNER JOIN products p ON i.product_id = p.product_id
  LEFT JOIN categories c ON p.category_id = c.category_id
  WHERE i.quantity > 0 $categoryFilter $searchFilter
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
    i.quantity AS stock_quantity,
    i.expiration_date
  FROM inventory i
  INNER JOIN (
      SELECT product_id, branch_id, 
             MIN(COALESCE(expiration_date, '9999-12-31')) AS nearest_exp
      FROM inventory
      WHERE quantity > 0
      GROUP BY product_id, branch_id
  ) sub 
    ON i.product_id = sub.product_id 
   AND i.branch_id = sub.branch_id 
   AND COALESCE(i.expiration_date, '9999-12-31') = sub.nearest_exp
  INNER JOIN products p ON i.product_id = p.product_id
  INNER JOIN branches b ON i.branch_id = b.branch_id
  LEFT JOIN brands br ON p.brand_id = br.brand_id
  LEFT JOIN categories c ON p.category_id = c.category_id
  WHERE i.quantity > 0 $categoryFilter $searchFilter
  ORDER BY p.name, b.name
  LIMIT $limit OFFSET $offset
";
$result = mysqli_query($conn, $query);
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eltwins Agrivet</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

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

body {
  background: linear-gradient(to bottom, #E9E3D0, #4B5A3B);
  background-attachment: fixed;
  color: #2d2d2d; /* Optional: keeps text readable */
}

       #announcementText {
  transition: opacity 1s ease-in-out;
}
    </style>
</head>
<body class="bg-gray-50 font-sans">

    <!-- Top Announcement Bar -->
<div class="bg-black text-white text-[15px] py-3 shadow-sm">
  <div class="container mx-auto px-6">
    <span id="announcementText" class="block font-medium tracking-wide transition-opacity duration-1000 ease-in-out opacity-100">
      🚚 Free Shipping for All Orders!
    </span>
  </div>
</div>
   <!-- Navigation -->
    <nav class="bg-white shadow-md">
        <div class="container mx-auto px-4 py-3 flex justify-between items-center">
            <div class="flex items-center space-x-2">
                <img src="uploads/twinslogo.png" alt="Urban Haven logo - minimalist geometric leaf design in emerald green" class="h-10 w-10">
               <a href="index.php" style="text-decoration: none;">
  <span style="font-weight: bold; font-style: italic; color: #4B5A3B;">
      EC TWINS <span style="color: #A13D36;">AGRIVET</span>
  </span>
</a>
            </div>
           
            <div class="flex items-center space-x-4">
               <!-- Product Search Form -->
  <form method="get" class="flex items-center gap-2 w-full sm:w-auto">
    <div class="relative">
      <input 
        type="text" 
        name="search" 
        placeholder="Search ..." 
        value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>" 
        class="px-4 py-2 w-full sm:w-64 rounded-full border border-[#4B5A3B]/40 bg-white/90 text-[#4B5A3B]
               shadow-sm focus:outline-none focus:ring-2 focus:ring-[#A13D36]/60 transition-all duration-300 placeholder-gray-400"
      >
      <button type="submit" 
        class="absolute right-3 top-1/2 -translate-y-1/2 text-[#4B5A3B] hover:text-[#A13D36] transition-colors duration-300">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
        </svg>
      </button>
    </div>
  </form>
                  <button id="cartButton" class="text-gray-600 hover:text-gray-900 relative">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                    </svg>
                    <span id="cartCount" class="absolute -top-2 -right-2 bg-emerald-600 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center hidden">0</span>
                </button>
               <button id="authToggle" 
  class="bg-black text-white px-4 py-2 rounded-lg hover:bg-gray-800 shadow-md hover:shadow-lg transition duration-300">
  Sign In
</button>

                <button class="md:hidden text-gray-600">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </div>
    </nav>

     <!-- Auth Modal - Initially Hidden -->
    <div id="authModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
        <div class="modal bg-white rounded-lg max-w-md w-full mx-4 overflow-hidden">
            <div class="relative">
                <button id="closeModal" class="absolute right-4 top-4 text-gray-400 hover:text-gray-600">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
                
                <!-- Tab Navigation -->
                <div class="flex border-b">
                    <button id="signInTab" class="flex-1 py-4 font-medium text-center text-emerald-600 border-b-2 border-emerald-600">Sign In</button>
                    <button id="signUpTab" class="flex-1 py-4 font-medium text-center text-gray-500 hover:text-gray-700">Sign Up</button>
                </div>
                
                <!-- Sign In Form -->
                <div id="signInForm" class="p-8">
                    <h3 class="text-2xl font-bold text-gray-800 mb-6">Welcome Back</h3>
                   <form id="loginForm" method="POST" action="">
    <div class="mb-4">
        <label for="loginEmail" class="block text-gray-700 text-sm font-medium mb-2">Email / Username</label>
        <input 
            type="text" 
            id="loginEmail" 
            name="username" 
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-500" 
            required>
    </div>
    <div class="mb-6">
        <label for="loginPassword" class="block text-gray-700 text-sm font-medium mb-2">Password</label>
        <input 
            type="password" 
            id="loginPassword" 
            name="password" 
            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-500" 
            required>
        <div class="flex justify-end mt-2">
            <a href="#" class="text-sm text-emerald-600 hover:underline">Forgot password?</a>
        </div>
    </div>
    <button type="submit" class="w-full bg-emerald-600 text-white py-2 rounded-md hover:bg-emerald-700 transition">Sign In</button>
</form>

                    <div class="mt-4 text-center text-sm text-gray-600">
                        Don't have an account? <button id="switchToSignUp" class="text-emerald-600 hover:underline">Sign up</button>
                    </div>
                    <div class="mt-6 pt-6 border-t border-gray-200 text-center">
                        <p class="text-sm text-gray-600 mb-4">Or continue with</p>
                        <div class="flex justify-center space-x-4">
                            <button class="p-2 border border-gray-300 rounded-full hover:bg-gray-50 transition">
                                <img src="https://storage.googleapis.com/workspace-0f70711f-8b4e-4d94-86f1-2a93ccde5887/image/bc5d6c78-e183-4de2-9bc4-8adc2d25f185.png" alt="Google logo" class="h-6 w-6">
                            </button>
                            <button class="p-2 border border-gray-300 rounded-full hover:bg-gray-50 transition">
                                <img src="https://storage.googleapis.com/workspace-0f70711f-8b4e-4d94-86f1-2a93ccde5887/image/bc7cb453-6f72-49e6-aec7-840ce285e301.png" alt="Facebook logo" class="h-6 w-6">
                            </button>
                            <button class="p-2 border border-gray-300 rounded-full hover:bg-gray-50 transition">
                                <img src="https://storage.googleapis.com/workspace-0f70711f-8b4e-4d94-86f1-2a93ccde5887/image/f9255bc9-ba4a-4e98-8dda-c8020ba422c5.png" alt="Apple logo" class="h-6 w-6">
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Sign Up Form - Initially Hidden -->
                <div id="signUpForm" class="p-8 hidden">
                    <h3 class="text-2xl font-bold text-gray-800 mb-6">Create Your Account</h3>
                    <form id="registerForm" action="register_customer.php" method="POST" class="space-y-4">
    <div class="grid grid-cols-2 gap-4">
        <div>
            <label for="firstName" class="block text-gray-700 text-sm font-medium mb-2">First Name</label>
            <input type="text" name="first_name" id="firstName" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-500" required>
        </div>
        <div>
            <label for="lastName" class="block text-gray-700 text-sm font-medium mb-2">Last Name</label>
            <input type="text" name="last_name" id="lastName" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-500" required>
        </div>
    </div>


   

    <div>
        <label for="dateBirth" class="block text-gray-700 text-sm font-medium mb-2">Date of Birth</label>
        <input type="date" name="date_birth" id="dateBirth" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-500" required>
    </div>
<div>
    <label for="registerEmail" class="block text-gray-700 text-sm font-medium mb-2">Email</label>
    <input type="email" name="email" id="registerEmail" 
        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-500" 
        required>
    <!-- message will appear here -->
    <p id="emailMessage" class="text-sm mt-1"></p>
</div>


    <div>
        <label for="registerPassword" class="block text-gray-700 text-sm font-medium mb-2">Password</label>
        <input type="password" name="password" id="registerPassword" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-500" required>
        <p class="text-xs text-gray-500 mt-1">At least 8 characters with numbers and symbols</p>
    </div>

    <div>
        <label for="confirmPassword" class="block text-gray-700 text-sm font-medium mb-2">Confirm Password</label>
        <input type="password" id="confirmPassword" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-500" required>
    </div>

    <button id="createAccountBtn" type="submit" 
    class="w-full bg-emerald-600 text-white py-2 rounded-md hover:bg-emerald-700 transition">
    Create Account
</button>

</form>

                    <div class="mt-4 text-center text-sm text-gray-600">
                        Already have an account? <button id="switchToSignIn" class="text-emerald-600 hover:underline">Sign in</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Cart Modal -->
    <div id="cartModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
        <div class="modal bg-white rounded-lg max-w-md w-full mx-4 max-h-[80vh] overflow-y-auto">
            <div class="relative p-6">
                <button id="closeCartModal" class="absolute right-4 top-4 text-gray-400 hover:text-gray-600">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
                <h3 class="text-2xl font-bold text-gray-800 mb-6">Your Cart</h3>
                <div id="cartItems" class="space-y-4">
                    <!-- Cart items will be added here dynamically -->
                    <p class="text-gray-500 text-center py-4">Your cart is empty</p>
                </div>
                <div class="border-t border-gray-200 pt-4 mt-4">
                    <div class="flex justify-between font-medium text-lg mb-4">
                        <span>Total:</span>
                        <span id="cartTotal">$0.00</span>
                    </div>
                    <button class="w-full bg-emerald-600 text-white py-2 rounded-md hover:bg-emerald-700 transition">Checkout</button>
                </div>
            </div>
        </div>
    </div>


<main>
    <section class="py-20">

  <div class="container mx-auto px-4">
    <h2 class="text-4xl font-extrabold text-center text-gray-800 mb-14 tracking-tight">
      Our Products
    </h2>

    <div class="flex flex-col md:flex-row gap-10">
      
   <!-- Sidebar Categories -->
<!-- Sidebar Categories -->
<aside class="md:w-1/4 bg-white p-6 rounded-none shadow-md sticky top-24 max-h-[80vh] overflow-y-auto">

  <h3 class="text-xl font-semibold text-white mb-4 px-4 py-2 rounded-lg" style="background-color: #4B5A3B;">
    Categories
  </h3>

  <form id="categoryForm" method="get">
    <input type="hidden" name="category" id="categoryInput" value="<?= htmlspecialchars($selectedCategory) ?>">

    <ul class="space-y-3 mt-2">
      <!-- All Categories -->
      <li>
        <button type="button"
          class="w-full text-left flex items-center gap-2 text-gray-700 hover:text-emerald-600 transition font-medium <?= empty($selectedCategory) ? 'underline' : '' ?>"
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
            class="w-full text-left flex items-center gap-2 text-gray-700 hover:text-emerald-600 transition font-medium <?= ($selectedCategory == $cat['category_id']) ? 'underline' : '' ?>"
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
</aside>



      <!-- Products Grid -->
      <div class="flex-1 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-10">
        <?php if ($result && mysqli_num_rows($result) > 0): ?>
          <?php while ($row = mysqli_fetch_assoc($result)): ?>
           <div 
  class="product-card bg-white rounded-none border border-gray-300 overflow-hidden shadow-lg hover:shadow-2xl transition-transform transform hover:-translate-y-1 duration-300 cursor-pointer modal-trigger"
  data-name="<?= htmlspecialchars($row['name']) ?>"
  data-description="<?= htmlspecialchars($row['description']) ?>"
  data-image="web/product/<?= htmlspecialchars($row['image']) ?>"
  data-category="<?= htmlspecialchars($row['category_name']) ?>" 
  data-unit-type="<?= ucfirst(htmlspecialchars($row['unit_type'])) ?>"
  data-qty-per-unit="<?= htmlspecialchars($row['qty_per_unit']) ?> <?= ($row['unit_type'] === 'sack' ? 'kg' : ($row['unit_type'] === 'box' ? 'pcs' : '')) ?>"
>
  <!-- Product Image -->
  <div class="h-64 overflow-hidden relative group">
    <img 
      src="web/product/<?= htmlspecialchars($row['image']) ?>" 
      alt="<?= htmlspecialchars($row['name']) ?>" 
      class="w-full h-full object-cover transition duration-300 ease-in-out group-hover:scale-110"
    >
  </div>

  <!-- Product Info -->
  <div class="p-6 space-y-4">
    <!-- Name & Price -->
    <div class="flex justify-between items-center">
      <h3 class="text-lg font-semibold text-gray-900 truncate uppercase">
        <?= htmlspecialchars($row['name']) ?>
      </h3>
      <span class="text-yellow-600 text-base font-bold">
        ₱<?= number_format($row['price'], 2) ?>
      </span>
    </div>

    <!-- Branch -->
    <p class="text-sm text-gray-600">
      <span class="font-semibold text-gray-800">Available at:</span>
      <?= htmlspecialchars($row['branch_name']) ?>
    </p>

    <!-- Stock & Add to Cart -->
    <div class="flex justify-between items-center pt-4">
     <span class="text-sm font-semibold <?= $row['stock_quantity'] > 0 ? 'text-green-700' : 'text-red-600' ?>">
  <?= $row['stock_quantity'] > 0 ? 'In Stock (' . $row['stock_quantity'] . ')' : 'Out of Stock' ?>
</span>

      <?php if ($row['stock_quantity'] > 0): ?>
       <div class="flex space-x-2">
  <!-- Add to Cart (Icon only) -->
  <button 
    class="bg-black hover:bg-gray-800 text-white px-3 py-2 rounded shadow-sm transition add-to-cart-btn authToggle"
    data-product-id="<?= $row['product_id'] ?>"
    data-name="<?= htmlspecialchars($row['name']) ?>"
    data-price="<?= $row['price'] ?>"
    data-image="<?= htmlspecialchars($row['image']) ?>"
    data-branch-id="<?= $row['branch_id'] ?>"
    title="Add to Cart"
  >
    <i class="fas fa-cart-plus"></i>
  </button>

  <!-- Buy Now (Full button with text) -->
  <button 
    class="bg-[#A13D36] hover:bg-[#4B5A3B] text-[#F5EAD6] px-3 py-2 rounded shadow-sm transition font-semibold buy-now-btn authToggle"
    data-product-id="<?= $row['product_id'] ?>"
    data-name="<?= htmlspecialchars($row['name']) ?>"
    data-price="<?= $row['price'] ?>"
    data-image="<?= htmlspecialchars($row['image']) ?>"
    data-branch-id="<?= $row['branch_id'] ?>"
    title="Buy Now"
  >
    Buy Now
  </button>
</div>



      <?php else: ?>
        <button 
          class="bg-gray-400 text-white px-5 py-2 rounded-none text-sm cursor-not-allowed"
          disabled>
          Out of Stock
        </button>
      <?php endif; ?>
    </div>
  </div>
</div>

          <?php endwhile; ?>
        <?php else: ?>
          <p class="text-center col-span-3 text-gray-500">No products found.</p>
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

<!-- Product Details Modal -->
<div id="productModal" class="fixed inset-0 z-50 hidden bg-black bg-opacity-50 flex items-center justify-center px-4">
  <div class="bg-white rounded-3xl w-full max-w-md mx-auto p-6 relative shadow-xl transition-all duration-300 transform scale-100">
    
    <!-- Close Button -->
    <button class="absolute top-3 right-4 text-gray-400 hover:text-gray-700 text-2xl font-bold close-modal">&times;</button>
    
    <!-- Product Image -->
    <img 
      id="modalImage" 
      src="" 
      alt="Product Image" 
      class="w-full h-64 object-cover rounded-xl mb-5 shadow-sm"
    >

    <!-- Product Category -->
    <p class="text-xs text-gray-500 uppercase tracking-wide mb-1">
      Category: <span id="modalCategory" class="font-semibold text-gray-700 normal-case"></span>
    </p>

    <!-- Product Name -->
    <h3 
      id="modalName" 
      class="text-2xl font-extrabold text-gray-800 leading-snug mb-2"
    ></h3>

    <!-- Product Description -->
    <div class="text-sm text-gray-600 leading-relaxed mb-2">
      <p id="modalDescription"></p>
    </div>

  </div>
</div>

<!-- Product Details Modal -->
<div id="productModal" class="fixed inset-0 z-50 hidden bg-black bg-opacity-50 flex items-center justify-center px-4 py-8">
  <div class="bg-white rounded-3xl w-full max-w-lg mx-auto p-6 relative shadow-2xl transform transition-all duration-300 scale-100">

    <!-- Close Button -->
    <button class="absolute top-4 right-4 text-gray-400 hover:text-gray-700 text-3xl font-bold close-modal">&times;</button>

    <!-- Product Image -->
    <div class="w-full h-64 overflow-hidden rounded-xl shadow-md mb-6">
      <img 
        id="modalImage" 
        src="" 
        alt="Product Image" 
        class="w-full h-full object-cover transition-transform duration-300 hover:scale-105"
      >
    </div>

    <!-- Product Info -->
    <div class="space-y-3">
      <!-- Category & Brand -->
      <div class="flex justify-between items-center text-sm text-gray-500 uppercase tracking-wide">
        <span>Category: <span id="modalCategory" class="font-semibold text-gray-700 normal-case"></span></span>
      </div>

      <!-- Product Name -->
      <h3 id="modalName" class="text-2xl font-extrabold text-gray-800 leading-snug mb-1"></h3>

      <!-- Product Description -->
      <p id="modalDescription" class="text-gray-600 text-sm leading-relaxed mb-3"></p>

      <!-- Unit Type & Qty per Unit -->
      <div class="flex gap-6 text-gray-700 text-sm">
        <div>
          <span class="font-medium text-gray-600">Unit:</span> 
          <span id="modalUnitType" class="font-semibold text-gray-800"></span>
        </div>
        <div>
          <span class="font-medium text-gray-600">Qty per Unit:</span> 
          <span id="modalQtyPerUnit" class="font-semibold text-gray-800"></span>
        </div>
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
            <button id="checkoutBtn" class="w-full bg-emerald-600 text-white py-2 rounded-md hover:bg-emerald-700 transition text-center block">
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


        // Authentication Modal Logic
        document.addEventListener('DOMContentLoaded', function() {
            const authModal = document.getElementById('authModal');
            const authToggle = document.getElementById('authToggle');
            const closeModal = document.getElementById('closeModal');
            const signInTab = document.getElementById('signInTab');
            const signUpTab = document.getElementById('signUpTab');
            const signInForm = document.getElementById('signInForm');
            const signUpForm = document.getElementById('signUpForm');
            const switchToSignUp = document.getElementById('switchToSignUp');
            const switchToSignIn = document.getElementById('switchToSignIn');
            const loginForm = document.getElementById('loginForm');
            const registerForm = document.getElementById('registerForm');
            
            // Toggle modal visibility
            authToggle.addEventListener('click', function() {
                authModal.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
            });
            
    // Allow multiple buttons to open the modal
    document.querySelectorAll('.authToggle').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopPropagation(); // ❌ Prevent parent click (like product details)
            authModal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        });
    });

            closeModal.addEventListener('click', function() {
                authModal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            });
            
            // Close modal when clicking outside
            authModal.addEventListener('click', function(e) {
                if (e.target === authModal) {
                    authModal.classList.add('hidden');
                    document.body.classList.remove('overflow-hidden');
                }
            });
            
            // Switch between forms
            function showSignIn() {
                signInTab.classList.add('text-emerald-600', 'border-emerald-600');
                signInTab.classList.remove('text-gray-500');
                signUpTab.classList.remove('text-emerald-600', 'border-emerald-600');
                signUpTab.classList.add('text-gray-500');
                signInForm.classList.remove('hidden');
                signUpForm.classList.add('hidden');
            }
            
            function showSignUp() {
                signUpTab.classList.add('text-emerald-600', 'border-emerald-600');
                signUpTab.classList.remove('text-gray-500');
                signInTab.classList.remove('text-emerald-600', 'border-emerald-600');
                signInTab.classList.add('text-gray-500');
                signUpForm.classList.remove('hidden');
                signInForm.classList.add('hidden');
            }
            
            signInTab.addEventListener('click', showSignIn);
            signUpTab.addEventListener('click', showSignUp);
            switchToSignIn.addEventListener('click', showSignIn);
            switchToSignUp.addEventListener('click', showSignUp);
            
           
          registerForm.addEventListener('submit', function(e) {
    e.preventDefault();

    const formData = new FormData(registerForm);

    fetch('register_customer.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.text()) // Use .json() if PHP returns JSON
    .then(response => {
        console.log(response);
        alert('Registration successful!');
        authModal.classList.add('hidden'); // Hide modal
        registerForm.reset(); // Clear form
    })
    .catch(err => {
        console.error('Registration failed:', err);
        alert('There was an error. Please try again.');
    });
    // Switch to sign in after registration
                setTimeout(showSignIn, 10);
});


 
            // Cart functionality
            const cart = [];
            const cartBtn = document.getElementById('cartButton');
            const cartCount = document.getElementById('cartCount');
            const cartModal = document.getElementById('cartModal');
            const closeCartModal = document.getElementById('closeCartModal');
            const cartItems = document.getElementById('cartItems');
            const cartTotal = document.getElementById('cartTotal');

            // Toggle cart modal
            cartBtn.addEventListener('click', () => {
                cartModal.classList.remove('hidden');
                updateCartDisplay();
            });

            closeCartModal.addEventListener('click', () => {
                cartModal.classList.add('hidden');
            });
            
        });

document.getElementById('registerEmail').addEventListener('input', function () {
    const email = this.value.trim();
    const messageEl = document.getElementById('emailMessage');

    if (email === "") {
        messageEl.textContent = "";
        return;
    }

    fetch("check_email.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "email=" + encodeURIComponent(email)
    })
    .then(res => res.json())
    .then(data => {
        if (data.exists) {
            messageEl.textContent = "Email is already registered.";
            messageEl.className = "text-sm mt-1 text-red-600";
        } else {
            messageEl.textContent = "Email is available.";
            messageEl.className = "text-sm mt-1 text-green-600";
        }
    })
    .catch(err => {
        console.error("Error checking email:", err);
    });
});


const emailInput = document.getElementById('registerEmail');
const messageEl = document.getElementById('emailMessage');
const createBtn = document.getElementById('createAccountBtn');

emailInput.addEventListener('input', function () {
    const email = this.value.trim();

    if (email === "") {
        messageEl.textContent = "";
        createBtn.disabled = false; // ✅ keep enabled if empty
        createBtn.classList.remove("opacity-50", "cursor-not-allowed");
        return;
    }

    fetch("check_email.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "email=" + encodeURIComponent(email)
    })
    .then(res => res.json())
    .then(data => {
        if (data.exists) {
            messageEl.textContent = "Email is already registered.";
            messageEl.className = "text-sm mt-1 text-red-600";
            createBtn.disabled = true; // ❌ disable only if exists
            createBtn.classList.add("opacity-50", "cursor-not-allowed");
        } else {
            messageEl.textContent = "Email is available.";
            messageEl.className = "text-sm mt-1 text-green-600";
            createBtn.disabled = false; // ✅ re-enable
            createBtn.classList.remove("opacity-50", "cursor-not-allowed");
        }
    })
    .catch(err => {
        console.error("Error checking email:", err);
    });
});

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


//header

document.addEventListener("DOMContentLoaded", function() {
  const messages = [
    "🚚 Free Shipping for All Orders!",
    "📞 Contact Us: 0909 036 3174",
    "🌿 Quality Feeds, Trusted by Farmers.",
    "❌ No Return Policy" // Added message
  ];
  let index = 0;
  const announcement = document.getElementById("announcementText");

  setInterval(() => {
    // Fade out
    announcement.classList.add("opacity-0");
    setTimeout(() => {
      index = (index + 1) % messages.length;
      announcement.textContent = messages[index];
      // Fade back in
      announcement.classList.remove("opacity-0");
    }, 1000);
  }, 5000); // Switch every 5 seconds
});



// When clicking "Add to Cart" while not signed in, show Sign In modal
document.querySelectorAll('.add-to-cart-btn').forEach(button => {
  button.addEventListener('click', () => {
    authModal.classList.remove('hidden');
  });
});

    </script>

</body>
</html>
