<?php
// Fetch low stock products
$lowStockResult = $conn->query("
    SELECT i.inventory_id, p.name, i.quantity
    FROM inventory i
    JOIN products p ON i.product_id = p.product_id
    WHERE i.quantity < 10
    ORDER BY i.quantity ASC
");

$lowStockCount = $lowStockResult->num_rows;


// Define "near expiration" threshold in days
$nearExpirationDays = 7;

// Fetch inventory items near expiration
$today = date('Y-m-d');
$thresholdDate = date('Y-m-d', strtotime("+$nearExpirationDays days"));

$expiringResult = $conn->query("
    SELECT i.inventory_id, i.quantity, i.expiration_date, p.name
    FROM inventory i
    JOIN products p ON i.product_id = p.product_id
    WHERE i.expiration_date BETWEEN '$today' AND '$thresholdDate'
    ORDER BY i.expiration_date ASC
");

$expiringCount = $expiringResult->num_rows;


?>

<?php
// Success toast from session
if (isset($_SESSION['success'])): ?>
<script>
Swal.fire({
    toast: true,
    position: 'top-end',
    icon: 'success',
    title: '<?= $_SESSION['success']; ?>',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true
});
</script>
<?php unset($_SESSION['success']); endif; ?>

<?php
// Error toast from session
if (isset($_SESSION['error'])): ?>
<script>
Swal.fire({
    toast: true,
    position: 'top-end',
    icon: 'error',
    title: '<?= $_SESSION['error']; ?>',
    showConfirmButton: true,
    timer: 4000,
    timerProgressBar: true
});
</script>
<?php unset($_SESSION['error']); endif; ?>

<?php
// Toasts based on query parameters (for delete)
if (isset($_GET['msg'])) {
    $msg = $_GET['msg'];

    if ($msg === 'deleted') {
        echo "<script>
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: 'User deleted successfully!',
                showConfirmButton: false,
                timer: 2500,
                timerProgressBar: true
            });
        </script>";
    } elseif ($msg === 'delete_failed') {
        echo "<script>
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'error',
                title: 'Failed to delete user!',
                showConfirmButton: true,
                timer: 3500,
                timerProgressBar: true
            });
        </script>";
    } elseif ($msg === 'missing_id') {
        echo "<script>
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'warning',
                title: 'Missing user ID!',
                showConfirmButton: true,
                timer: 3500,
                timerProgressBar: true
            });
        </script>";
    }
}
?>


<?php if(isset($_SESSION['flash']['success'])): ?>
<script>
Swal.fire({
    toast: true,
    position: 'top-end',
    icon: 'success',
    title: '<?= $_SESSION['flash']['success']; ?>',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true
});
</script>
<?php unset($_SESSION['flash']['success']); endif; ?>

<?php if(isset($_SESSION['flash']['error'])): ?>
<script>
Swal.fire({
    toast: true,
    position: 'top-end',
    icon: 'error',
    title: '<?= $_SESSION['flash']['error']; ?>',
    showConfirmButton: true,
    timer: 4000,
    timerProgressBar: true
});
</script>
<?php unset($_SESSION['flash']['error']); endif; ?>



<nav class="main-header navbar navbar-expand navbar-white navbar-light">

<!-- Mobile Sidebar Toggle Button -->
<li class="nav-item d-lg-none"> <!-- show only on mobile -->
    <a class="nav-link" data-widget="pushmenu" href="#" role="button">
        <i class="fas fa-bars"></i>
    </a>
</li>


<span class="navbar-brand" style="color: #000; padding: 0.5rem 1rem; border-radius: 5px;">
  <span class="brand-text font-weight-bold" style="font-size: 0.9rem;">EC TWINS AGRIVET</span>
</span>



 <!-- Right navbar links -->
<ul class="navbar-nav ml-auto">

<!-- Near Expiration Dropdown (moved first) -->
<li class="nav-item dropdown">
  <a id="nearExpBell" class="nav-link" data-toggle="dropdown" href="#">
    <i class="fas fa-hourglass-half text-danger"></i>
    <?php if ($expiringCount > 0): ?>
      <span class="badge badge-danger navbar-badge"><?= $expiringCount ?></span>
    <?php endif; ?>
  </a>
  <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right" style="max-width: 300px; word-wrap: break-word; overflow-wrap: break-word;">
    <span class="dropdown-item dropdown-header"><?= $expiringCount ?> Near Expiration</span>
    <div class="dropdown-divider"></div>
    <?php if ($expiringCount > 0): ?>
      <?php while ($item = $expiringResult->fetch_assoc()): ?>
       <a href="/eltwins_agrivet/web/inventory/inventory.php?highlight=expiring&inventory_id=<?= $item['inventory_id'] ?>" 
   class="dropdown-item" 
   style="white-space: normal; word-break: break-word;">
  <strong><?= htmlspecialchars($item['name']) ?></strong> — 
  <span class="text-muted">expires on <?= date('M d, Y', strtotime($item['expiration_date'])) ?></span>
</a>


      <?php endwhile; ?>
    <?php else: ?>
      <span class="dropdown-item text-muted">No items near expiration</span>
    <?php endif; ?>
  </div>
</li>


  <!-- Low Stock Dropdown (now second) -->
  <li class="nav-item dropdown">
    <a id="lowStockBell" class="nav-link" data-toggle="dropdown" href="#">
      <i class="fas fa-exclamation-triangle text-warning"></i>
      <?php if ($lowStockCount > 0): ?>
        <span class="badge badge-warning navbar-badge"><?= $lowStockCount ?></span>
      <?php endif; ?>
    </a>
    <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
      <span class="dropdown-item dropdown-header"><?= $lowStockCount ?> Low Stock</span>
      <div class="dropdown-divider"></div>
      <?php if ($lowStockCount > 0): ?>
       <?php while ($product = $lowStockResult->fetch_assoc()): ?>
  <a href="/eltwins_agrivet/web/inventory/inventory.php?highlight=low&inventory_id=<?= $product['inventory_id'] ?>" 
     class="dropdown-item">
    <i class="fas fa-box mr-2"></i> Low Stock <?= htmlspecialchars($product['name']) ?> 
    (<strong><?= $product['quantity'] ?></strong>)
  </a>
<?php endwhile; ?>

      <?php else: ?>
        <span class="dropdown-item text-muted">All products in stock</span>
      <?php endif; ?>
    </div>
  </li>

  <!-- Notifications Dropdown (now last) -->
  <li class="nav-item dropdown">
    <a id="notifBell" class="nav-link" data-toggle="dropdown" href="#">
      <i class="far fa-bell"></i>
      <?php
        $newOrdersResult = $conn->query("SELECT COUNT(*) AS total FROM orders WHERE order_status = 'To Ship'");
        $newOrders = $newOrdersResult->fetch_assoc()['total'] ?? 0;
        if ($newOrders > 0): ?>
          <span id="notifBadge" class="badge badge-danger navbar-badge"><?= $newOrders ?></span>
      <?php endif; ?>
    </a>
    <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
      <span class="dropdown-item dropdown-header"><?= $newOrders ?> New Orders</span>
      <div class="dropdown-divider"></div>
      <a href="/eltwins_agrivet/order.php" class="dropdown-item">
        <i class="fas fa-shopping-cart mr-2"></i> View Orders
      </a>
    </div>
  </li>

</ul>

</nav>

<script>
  // 🔹 Remove badge when bell is clicked
  document.addEventListener("DOMContentLoaded", function () {
    const notifBell = document.getElementById("notifBell");
    const notifBadge = document.getElementById("notifBadge");

    if (notifBell && notifBadge) {
      notifBell.addEventListener("click", function () {
        notifBadge.style.display = "none"; // hide badge when clicked
      });
    }
  });


  function updateOrderNotifications() {
    fetch('check_new_orders.php')
      .then(response => response.json())
      .then(data => {
        const badge = document.getElementById('notifBadge');
        const header = document.querySelector('.dropdown-header');

        if (data.newOrders > 0) {
          if (!badge) {
            const newBadge = document.createElement('span');
            newBadge.id = 'notifBadge';
            newBadge.className = 'badge badge-danger navbar-badge';
            newBadge.innerText = data.newOrders;
            document.getElementById('notifBell').appendChild(newBadge);
          } else {
            badge.innerText = data.newOrders;
          }

          if (header) {
            header.innerText = `${data.newOrders} New Orders`;
          }
        } else {
          if (badge) badge.remove();
          if (header) header.innerText = `No New Orders`;
        }
      })
      .catch(error => console.error('Error fetching notifications:', error));
  }

  // Run every 30 seconds
  setInterval(updateOrderNotifications, 30000);

  // Run immediately on load
  updateOrderNotifications();

</script>
