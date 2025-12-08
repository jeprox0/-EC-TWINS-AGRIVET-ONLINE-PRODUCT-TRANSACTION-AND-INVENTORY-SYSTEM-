<?php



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

  <!-- Profile Icon -->
  <li class="nav-item">
    <a class="nav-link" href="/eltwins_agrivet/riders_UI/riders_profile.php" title="Profile">
      <i class="fas fa-user-circle fa-lg"></i> <!-- larger profile icon -->
    </a>
  </li>

<!-- Notifications Dropdown -->
<li class="nav-item dropdown">
  <a id="notifBell" class="nav-link" data-toggle="dropdown" href="#">
    <!-- Larger bell using Font Awesome size class -->
    <i class="far fa-bell fa-lg"></i> <!-- fa-lg makes it slightly larger -->
    <!-- Or use fa-2x for even bigger -->
    <?php
      $rider_id = $_SESSION['rider_id'] ?? 0;

      $shippedDeliveriesResult = $conn->prepare("
        SELECT COUNT(*) AS total 
        FROM deliveries 
        WHERE status = 'Shipped' AND rider_id = ?
      ");
      $shippedDeliveriesResult->bind_param("i", $rider_id);
      $shippedDeliveriesResult->execute();
      $shippedDeliveriesResult = $shippedDeliveriesResult->get_result();
      $shippedDeliveries = $shippedDeliveriesResult->fetch_assoc()['total'] ?? 0;

      if ($shippedDeliveries > 0): ?>
        <span id="notifBadge" class="badge badge-danger navbar-badge"><?= $shippedDeliveries ?></span>
    <?php endif; ?>
  </a>
  <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
    <span class="dropdown-item dropdown-header"><?= $shippedDeliveries ?> Assigned Deliveries</span>
    <div class="dropdown-divider"></div>
    <a href="/eltwins_agrivet/riders_UI/deliveries.php" class="dropdown-item">
      <i class="fas fa-truck mr-2"></i> View Deliveries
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
