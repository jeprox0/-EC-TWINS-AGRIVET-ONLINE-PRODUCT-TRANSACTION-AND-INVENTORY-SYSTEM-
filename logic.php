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

// Address and name of the customer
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



$customer_id = $_SESSION['customer_id'];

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

// New Arrivals Query: latest products (exclude out-of-stock)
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
?>