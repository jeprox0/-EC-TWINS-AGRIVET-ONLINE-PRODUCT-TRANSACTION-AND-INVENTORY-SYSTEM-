<?php
include_once "connect.php";
session_start();

if (isset($_SESSION['username'])) {
    if ($_SESSION['user_type'] === 'customer') {
        header("Location: customer_dashboard.php");
        exit();
    }

    if ($_SESSION['user_type'] === 'rider') {
        header("Location: riders_UI/rider_dashboard.php");
        exit();
    }

    // default for admins/system users
    header("Location: dashboard.php");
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
    $_SESSION["branch_id"] = $user["branch_id"]; 

    header("Location: dashboard.php");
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

  // THIRD: Try to log in as a rider
$stmt = $conn->prepare("SELECT * FROM riders WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$rider_result = $stmt->get_result();

if ($rider_result && $rider_result->num_rows === 1) {
    $rider = $rider_result->fetch_assoc();

    if (password_verify($password, $rider['password'])) {
        $_SESSION["rider_id"] = $rider["rider_id"];
        $_SESSION["username"] = $rider["username"];
        $_SESSION["first_name"] = $rider["first_name"];
        $_SESSION["last_name"] = $rider["last_name"];
        $_SESSION["status"] = $rider["status"];
        $_SESSION["branch_id"] = $rider["branch_id"];

        $_SESSION["user_type"] = "rider";

        header("Location: riders_UI/rider_dashboard.php");
        exit();
    }
}


  // If login fails for both
  header("Location: index.php?login=error");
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
    p.brand_id,
    p.category_id,
    p.unit_type,
    p.qty_per_unit,
    c.name AS category_name,
    br.name AS brand_name,
    br.logo AS brand_logo,
    b.branch_id,
    b.name AS branch_name,

    -- COMPUTE AVAILABLE STOCK
   GREATEST(i.quantity - i.quantity_reserved, 0) AS stock_quantity,

    i.expiration_date 
  FROM inventory i
  INNER JOIN (
      SELECT product_id, branch_id, 
             MIN(COALESCE(expiration_date, '9999-12-31')) AS nearest_exp
      FROM inventory
      GROUP BY product_id, branch_id
  ) sub ON i.product_id = sub.product_id 
       AND i.branch_id = sub.branch_id 
       AND COALESCE(i.expiration_date, '9999-12-31') = sub.nearest_exp
  INNER JOIN products p ON i.product_id = p.product_id
  INNER JOIN branches b ON i.branch_id = b.branch_id
  LEFT JOIN brands br ON p.brand_id = br.brand_id
  LEFT JOIN categories c ON p.category_id = c.category_id
  WHERE $whereConditions
  ORDER BY p.created_at DESC
";

$lastCategoryQuery = "
   SELECT p.category_id, COUNT(*) AS total
FROM orders o
INNER JOIN order_items oi ON o.order_id = oi.order_id
INNER JOIN products p ON oi.product_id = p.product_id
WHERE o.customer_id = ?
GROUP BY p.category_id
ORDER BY total DESC
LIMIT 1";

$stmt = $conn->prepare($lastCategoryQuery);
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$categoryResult = $stmt->get_result();
$lastCategory = $categoryResult->fetch_assoc()['category_id'] ?? null;

if ($lastCategory) {
   $recommendedQuery = "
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
    ) sub ON i.product_id = sub.product_id 
         AND i.branch_id = sub.branch_id 
         AND COALESCE(i.expiration_date, '9999-12-31') = sub.nearest_exp
    INNER JOIN products p ON i.product_id = p.product_id
    INNER JOIN branches b ON i.branch_id = b.branch_id
    LEFT JOIN brands br ON p.brand_id = br.brand_id
    LEFT JOIN categories c ON p.category_id = c.category_id
    WHERE p.category_id = ?
    ORDER BY p.created_at DESC
    LIMIT 8
";

    $stmt = $conn->prepare($recommendedQuery);
    $stmt->bind_param("i", $lastCategory);
    $stmt->execute();
    $recommendedResult = $stmt->get_result();
} else {
 $recommendedQuery = "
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
        WHERE quantity > 0
        GROUP BY product_id, branch_id
    ) sub ON i.product_id = sub.product_id 
         AND i.branch_id = sub.branch_id 
         AND COALESCE(i.expiration_date, '9999-12-31') = sub.nearest_exp
    INNER JOIN products p ON i.product_id = p.product_id
    INNER JOIN branches b ON i.branch_id = b.branch_id
    LEFT JOIN brands br ON p.brand_id = br.brand_id 
    LEFT JOIN categories c ON p.category_id = c.category_id
    ORDER BY RAND()
    LIMIT 12
";
    $recommendedResult = mysqli_query($conn, $recommendedQuery);
}
$bestSellerQuery = "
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
    SUM(oi.quantity) AS total_sold,

    -- AVAILABLE STOCK (never negative)
    COALESCE(i.stock_quantity, 0) AS stock_quantity

  FROM order_items oi
  INNER JOIN products p ON oi.product_id = p.product_id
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

  GROUP BY p.product_id, b.branch_id
  HAVING total_sold > 0
  ORDER BY total_sold DESC
  LIMIT 20
";

$bestSellerResult = mysqli_query($conn, $bestSellerQuery);

/// New Arrivals Query: latest products (exclude out-of-stock)
$newArrivalQuery = "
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

    -- AVAILABLE STOCK (never negative)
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

  ORDER BY p.created_at DESC
  LIMIT 20
";
$newArrivalResult = mysqli_query($conn, $newArrivalQuery);


// Brands Query: fetch all brands
$brandsQuery = "
  SELECT * FROM brands
  ORDER BY name ASC
";
$brandsResult = mysqli_query($conn, $brandsQuery);

// Fetch all categories
$categoryQuery = "SELECT * FROM categories ORDER BY name ASC";
$categoryResult = mysqli_query($conn, $categoryQuery);

// Execute query
$result = mysqli_query($conn, $query);


// Initialize filter variables safely if not set
$selectedCategory = $selectedCategory ?? '';
$selectedBrands   = $selectedBrands ?? [];
$searchTerm       = $searchTerm ?? '';
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
           .header-bg {
    background: linear-gradient(to right, #F3ECE2, #C8AE93, #6F7B50);
           }


           /* Hide on desktop */
.mobile-only {
  display: none;
}

/* Hide on mobile, show on desktop */
.desktop-only {
  display: inline-block;
}

/* Show mobile hamburger icon */
@media (max-width: 768px) {
  .desktop-only {
    display: none !important;
  }
  .mobile-only {
    display: inline-block !important;
  }
}

    </style>

    
</head>
<body class="bg-gray-50 font-sans">
    
<!-- Top Announcement Bar -->
<div class="bg-white text-[#4B5A3B] text-[12px] sm:text-[15px] py-2 sm:py-3 shadow-sm sticky top-0 z-50">
  <div class="container mx-auto px-4 sm:px-6 flex flex-col sm:flex-row justify-between items-center gap-1 sm:gap-0">
    
    <!-- Rotating messages -->
    <span id="announcementText" 
          class="block font-medium tracking-wide transition-opacity duration-1000 ease-in-out opacity-100 text-center sm:text-left">
      📞 Contact Us: 0909 036 3174
    </span>

    <!-- Static Free Shipping -->
    <span class="font-medium text-center sm:text-right">
      🚚 Free Shipping for All Orders!
    </span>

  </div>
</div>



<!-- Navigation -->
<nav class="header-bg shadow-md sticky top-[3rem] z-50">
  <div class="container mx-auto px-4 py-3 flex justify-between items-center">
    <div class="flex items-center space-x-2">
      <img src="uploads/twinslogo.png" alt="EL TWINS AGRIVET logo" class="h-10 w-10">
      <a href="customer_dashboard.php" style="text-decoration: none;">
        <span style="font-weight: bold; font-style: italic; color: #4B5A3B;">
          EC TWINS <span style="color: #A13D36;">AGRIVET</span>
        </span>
      </a>


            </div>
            
           <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;700&display=swap" rel="stylesheet">

    <div class="flex items-center space-x-6 font-[Cinzel] relative z-50">
 <!-- Product Search Form -->
<form method="get" action="shop.php" class="flex items-center gap-2 w-full sm:w-auto">
  
  <!-- Keep existing category and brand filters -->
  <input type="hidden" name="category" value="<?= htmlspecialchars($selectedCategory) ?>">
  <?php foreach ($selectedBrands as $brandId): ?>
    <input type="hidden" name="brand[]" value="<?= intval($brandId) ?>">
  <?php endforeach; ?>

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


<!-- Cart Button -->
<a href="cart.php" 
   class="relative text-white hover:text-[#A13D36] transition duration-300 transform hover:scale-110">
    
    <!-- Simple Cart Icon -->
    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
              d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13l-1.5 7h13l-1.5-7M7 13H5.4M17 21a1 1 0 100-2 1 1 0 000 2zm-10 0a1 1 0 100-2 1 1 0 000 2z"/>
    </svg>

    <!-- Cart Count Badge -->
    <span id="cartCount" class="absolute -top-2 -right-2 bg-[#A13D36] text-white text-xs rounded-full h-5 w-5 flex items-center justify-center hidden">0</span>
</a>

             <!-- Desktop Sign In Button -->
<button 
  class="authToggle desktop-only bg-olive-700 text-white px-4 py-2 rounded-lg 
         hover:bg-olive-800 shadow-md hover:shadow-lg transition duration-300">
  Sign In
</button>

<!-- Mobile Burger Icon -->
<button class="mobile-only burger-btn text-2xl px-3 py-2">
  <i class="fas fa-bars"></i>
</button>

<!-- Hidden dropdown on mobile -->
<div class="mobile-auth-menu hidden bg-white shadow-lg border rounded-lg p-3 mt-2 absolute right-4 top-14">
 <button class="authToggle w-full bg-olive-700 text-white px-4 py-2 rounded-lg hover:bg-olive-800 transition">
  Sign In
</button>

</div>


              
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
            
        </div>
    </div>
    <button type="submit" class="w-full bg-olive-700 text-white py-2 rounded-md hover:bg-olive-800 transition">
    Sign In
</button> 

<p class="text-xs text-gray-500 mt-2">
    By logging in, you agree to our 
    <button onclick="openPrivacyModal()" class="text-emerald-600 underline">
      Privacy Policy
    </button>
</p>

</form>

                    <div class="mt-4 text-center text-sm text-gray-600">
                        Don't have an account? <button id="switchToSignUp" class="text-emerald-600 hover:underline">Sign up</button>
                    </div>
                    
                </div>
                
<!-- Sign Up Form - Initially Hidden --> 
<div id="signUpForm" class="p-8 hidden overflow-y-auto max-h-[90vh]">

    <h3 class="text-2xl font-bold text-gray-800 mb-6">Create Your Account</h3>
    <form id="registerForm" action="register_customer.php" method="POST" class="space-y-4">

        <!-- Name Fields -->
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

        <!-- Date of Birth + Address Fields -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <label for="dateBirth" class="block text-gray-700 text-sm font-medium mb-2">Date of Birth</label>
                <input type="date" name="date_birth" id="dateBirth" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-500" required>
            </div>

            <div>
                <label for="addressLine1" class="block text-gray-700 text-sm font-medium mb-2">Address Line 1</label>
                <input type="text" name="address_line1" id="addressLine1" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-500" required>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <label for="addressLine2" class="block text-gray-700 text-sm font-medium mb-2">Address Line 2</label>
                <input type="text" name="address_line2" id="addressLine2" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-500">
            </div>

            <div>
                <label for="city" class="block text-gray-700 text-sm font-medium mb-2">City</label>
                <input type="text" name="city" id="city" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-500" required>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <label for="province" class="block text-gray-700 text-sm font-medium mb-2">Province</label>
                <input type="text" name="province" id="province" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-500" required>
            </div>

            <div>
                <label for="postalCode" class="block text-gray-700 text-sm font-medium mb-2">Postal Code</label>
                <input type="text" name="postal_code" id="postalCode" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-500" required>
            </div>
        </div>

        <!-- Phone Number -->
        <div>
            <label for="phoneNumber" class="block text-gray-700 text-sm font-medium mb-2">Phone Number</label>
            <input type="text" name="phone_number" id="phoneNumber" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-500" required>
        </div>

        <!-- Email -->
        <div>
            <label for="registerEmail" class="block text-gray-700 text-sm font-medium mb-2">Email</label>
            <input type="email" name="email" id="registerEmail" 
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-500" 
                required>
            <p id="emailMessage" class="text-sm mt-1"></p>
        </div>

        <!-- Password Fields -->
        <div>
            <label for="registerPassword" class="block text-gray-700 text-sm font-medium mb-2">Password</label>
            <input type="password" name="password" id="registerPassword" minlength="8" maxlength="20" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-500" required>
            <p class="text-xs text-gray-500 mt-1">Password must be at least 8 characters long.</p>
        </div>

        <div>
            <label for="confirmPassword" class="block text-gray-700 text-sm font-medium mb-2">Confirm Password</label>
            <input type="password" id="confirmPassword" name="confirm_password" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-500" required>
            <p id="passwordError" class="text-xs text-red-500 mt-1 hidden">Passwords do not match.</p>
        </div>
         
        <!-- Data Privacy Agreement -->
<div class="flex items-start space-x-2">
    <input 
        type="checkbox" 
        id="agreeTerms" 
        class="mt-1"
        required
    >
    <label for="agreeTerms" class="text-sm text-gray-700">
        I agree to the 
        <button type="button" class="text-emerald-600 underline hover:no-underline"
            onclick="openPrivacyModal()">
            Terms and Conditions & Data Privacy Policy
        </button>.
    </label>
</div>


        <button id="createAccountBtn" type="submit" 
    class="w-full bg-olive-700 text-white py-2 rounded-md hover:bg-olive-800 transition disabled:opacity-50 disabled:cursor-not-allowed"
    disabled>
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

<!-- Privacy Modal -->
<div id="privacyModal" class="fixed inset-0 bg-black bg-opacity-40 hidden flex items-center justify-center z-50">
    <div class="bg-white rounded-lg p-6 w-96 max-h-[80vh] overflow-y-auto">
        <h2 class="text-xl font-bold mb-3">Terms & Privacy Policy</h2>
        <p class="text-sm text-gray-600 mb-4">
            We collect, store, and process your personal information solely for providing
            services, processing orders, managing customer accounts, and improving user experience.
            Your information will not be sold or shared with third parties without your consent,
            except when required by law.
        </p>

        <p class="text-sm text-gray-600 mb-4">
            By creating an account, you consent to the collection, use, and processing of your
            personal information in accordance with this policy.
        </p>

        <button onclick="closePrivacyModal()" 
            class="mt-3 px-4 py-2 bg-emerald-600 text-white rounded hover:bg-emerald-700">
            Close
        </button>
    </div>
</div>



    <script>

      const checkbox = document.getElementById("agreeTerms");
    const submitBtn = document.getElementById("createAccountBtn");

    checkbox.addEventListener("change", function () {
        submitBtn.disabled = !this.checked;
    });
        
        // Authentication Modal Logic
        document.addEventListener('DOMContentLoaded', function() {
            const authModal = document.getElementById('authModal');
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
          // Allow multiple buttons to open the modal
document.querySelectorAll('.authToggle').forEach(btn => {
    btn.addEventListener('click', function() {
        authModal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    });
});

            
            closeModal.addEventListener('click', function() {
                authModal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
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
    .then(res => res.json())
    .then(response => {
        console.log(response);

        if (response.success) {
            alert(response.message);
            authModal.classList.add('hidden');
            registerForm.reset();
            setTimeout(showSignIn, 10);
        } else {
            alert(response.message);
        }
    })
    .catch(err => {
        console.error('Registration failed:', err);
        alert('There was an error. Please try again.');
    });
});
});

document.addEventListener("DOMContentLoaded", function() {
  const messages = [
    "📞 Contact Us: 0909 036 3174",
    "🌿 Quality Feeds, Trusted by Farmers.",
    "❌ No Return Policy"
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

document.querySelector(".burger-btn").addEventListener("click", () => {
    document.querySelector(".mobile-auth-menu").classList.toggle("hidden");
});


function openPrivacyModal() {
    document.getElementById("privacyModal").classList.remove("hidden");
}
function closePrivacyModal() {
    document.getElementById("privacyModal").classList.add("hidden");
}
    </script>
</body>
</html>