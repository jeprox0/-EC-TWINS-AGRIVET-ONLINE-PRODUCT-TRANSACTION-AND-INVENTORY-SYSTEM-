<?php
session_start();
include_once "connect.php";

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
$customer_id = $_SESSION['customer_id'];
$message = "";
$password_message = "";

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
  $first_name = trim($_POST['first_name']);
  $last_name = trim($_POST['last_name']);
  $email = trim($_POST['email']);
  $date_birth = $_POST['date_birth'];

  $stmt = $conn->prepare("UPDATE customers 
      SET first_name=?, last_name=?, email=?, date_birth=?, updated_at=NOW(), updated_by=? 
      WHERE customer_id=?");
  $stmt->bind_param("ssssii", $first_name, $last_name, $email, $date_birth, $customer_id, $customer_id);

  if ($stmt->execute()) {
    $message = "<div class='alert alert-success text-center'>Profile updated successfully!</div>";
  } else {
    $message = "<div class='alert alert-danger text-center'>Error updating profile. Please try again.</div>";
  }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
  $current_password = $_POST['current_password'];
  $new_password = $_POST['new_password'];
  $confirm_password = $_POST['confirm_password'];

  // Fetch current hashed password
  $stmt = $conn->prepare("SELECT password FROM customers WHERE customer_id = ?");
  $stmt->bind_param("i", $customer_id);
  $stmt->execute();
  $result = $stmt->get_result();
  $user = $result->fetch_assoc();

  if (!$user || !password_verify($current_password, $user['password'])) {
    $password_message = "<div class='alert alert-danger text-center'>Current password is incorrect.</div>";
  } elseif (strlen($new_password) < 8) {
    $password_message = "<div class='alert alert-warning text-center'>New password must be at least 8 characters long.</div>";
  } elseif ($new_password !== $confirm_password) {
    $password_message = "<div class='alert alert-warning text-center'>New passwords do not match.</div>";
  } else {
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE customers SET password=?, updated_at=NOW(), updated_by=? WHERE customer_id=?");
    $stmt->bind_param("sii", $hashed_password, $customer_id, $customer_id);
    if ($stmt->execute()) {
      $password_message = "<div class='alert alert-success text-center'>Password changed successfully!</div>";
    } else {
      $password_message = "<div class='alert alert-danger text-center'>Error updating password. Please try again.</div>";
    }
  }
}

// Fetch customer info
$stmt = $conn->prepare("SELECT * FROM customers WHERE customer_id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$result = $stmt->get_result();
$customer = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>My Profile</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<?php require_once('customer_head.php'); ?>
<body class="bg-light">

<div class="container py-5">
  <div class="card shadow-lg border-0 rounded-4">
    <div class="card-body p-4">
      <h3 class="mb-4 text-center fw-bold" style="color: black; font-size: 2rem;">My Profile</h3>

      <?= $message ?>

      <!-- Profile Update Form -->
      <form method="POST">
        <input type="hidden" name="update_profile" value="1">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">First Name</label>
            <input type="text" name="first_name" class="form-control" value="<?= htmlspecialchars($customer['first_name']) ?>" required>
          </div>

          <div class="col-md-6">
            <label class="form-label">Last Name</label>
            <input type="text" name="last_name" class="form-control" value="<?= htmlspecialchars($customer['last_name']) ?>" required>
          </div>

          <div class="col-md-6">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($customer['email']) ?>" required>
          </div>

          <div class="col-md-6">
            <label class="form-label">Date of Birth</label>
            <input type="date" name="date_birth" class="form-control" value="<?= htmlspecialchars($customer['date_birth']) ?>" required>
          </div>
        </div>

        <!-- Button Section -->
        <div class="d-flex justify-content-between align-items-center mt-4">
          
          <button type="submit" 
            class="px-6 py-2 rounded-md bg-[#7E825B] hover:bg-[#6E744F]
            hover:bg-[#4B5A3B] hover:text-white 
            shadow-md hover:shadow-lg transition duration-300 
            font-medium border border-[#4B5A3B]">
            Save Changes
          </button>
        </div>
      </form>

      <!-- Change Password Section -->
      <hr class="my-5">
      <h4 class="text-center text-secondary mb-4">Change Password</h4>
      <?= $password_message ?>

      <form method="POST">
        <input type="hidden" name="change_password" value="1">
        <div class="row g-3">
          <div class="col-md-12">
            <label class="form-label">Current Password</label>
            <input type="password" name="current_password" class="form-control" required>
          </div>

          <div class="col-md-6">
            <label class="form-label">New Password</label>
            <input type="password" name="new_password" class="form-control" required>
          </div>

          <div class="col-md-6">
            <label class="form-label">Confirm New Password</label>
            <input type="password" name="confirm_password" class="form-control" required>
          </div>
        </div>

        <div class="text-end mt-4">

          <button type="button" class="btn btn-outline-secondary px-4" onclick="window.history.back();">
            ← Back
          </button>
          <button type="submit" 
            class="px-6 py-2 rounded-md bg-[#4B5A3B] text-white 
            hover:bg-[#A13D36] hover:text-[#F5EAD6]
            shadow-md hover:shadow-lg transition duration-300 
            font-medium border border-[#A13D36]">
            Update Password
          </button>
        </div>
      </form>

    </div>
  </div>
</div>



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
</body>
</html>
