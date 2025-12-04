

<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand Logo -->

    <!-- Sidebar -->
    <div class="sidebar">
        <!-- Sidebar user panel (optional) -->
        <div class="user-panel mt-3 pb-3 mb-3 d-flex">
            <div class="image text-center">
  <i class="fas fa-user-circle fa-3x text-secondary"></i>
</div>

            <div class="info">
                <a href="#" class="d-block">
                    <?php
                    // Check if session variables for First_Name and Last_Name are set
                    if (isset($_SESSION["username"])) {
                        echo htmlspecialchars($_SESSION["username"]);
                    } else {
                        echo "Guest User"; // Fallback if session variables are not set
                    }
                    ?>
                </a>
            </div>
        </div>

        <!-- SidebarSearch Form -->
        <div class="form-inline">
            <div class="input-group" data-widget="sidebar-search">
                <input class="form-control form-control-sidebar" type="search" placeholder="Search" aria-label="Search">
                <div class="input-group-append">
                    <button class="btn btn-sidebar">
                        <i class="fas fa-search fa-fw"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Sidebar Menu -->

        
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                <!-- Add icons to the links using the .nav-icon class
                     with font-awesome or any other icon font library -->
<li class="nav-item">
                    <a href="/eltwins_agrivet/dashboard.php" class="nav-link">

    <i class="nav-icon fas fa-tachometer-alt"></i>


    <p>Dashboard</p>
  </a>
</li>

                <?php if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'employee'): ?>
    <li class="nav-item">
        <a href="/eltwins_agrivet/web/user/home.php" class="nav-link">
           <i class="nav-icon fas fa-user-friends"></i>     
            <p>Users</p>
        </a>
    </li>
<?php endif; ?>


                <?php
                // Check if user_type is set in the session
                if (isset($_SESSION["role"]) && $_SESSION["role"] === 'user') {
                    echo '
                    <li class="nav-item">
                        <a href="#" class="nav-link">
                            <i class="nav-icon fas fa-cog"></i>
                            <p>Settings</p>
                        </a>
                    </li>';
                }
                ?>


                
    <li class="nav-item">
        <a href="/eltwins_agrivet/web/Walkin_order/walkin_order_form.php" class="nav-link">
            <i class="nav-icon fas fa-walking"></i>
<p>Walk-in Order</p>

        </a>
    </li>

                
                <li class="nav-item">
                    <a href="/eltwins_agrivet/web/customer/customer.php" class="nav-link">

    <i class="nav-icon fas fa-users"></i>
    <p>Customers</p>
  </a>
</li>

 <?php if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'employee'): ?>
    <li class="nav-item">
        <a href="/eltwins_agrivet/web/branch/branch.php" class="nav-link">
            <i class="nav-icon fas fa-code-branch"></i>
            <p>Branches</p>
        </a>
    </li>
<?php endif; ?>


            <li class="nav-item">
  <a href="/eltwins_agrivet/web/brand/brand.php" class="nav-link">
    <i class="nav-icon fas fa-industry"></i> <!-- Icon for brands -->
    <p>Brands</p>
  </a>
</li>

               <li class="nav-item">
  <a href="/eltwins_agrivet/web/category/category.php" class="nav-link">
    <i class="nav-icon fas fa-tags"></i>
    <p>Categories</p>
  </a>
</li>

                <li class="nav-item">
                    <a href="/eltwins_agrivet/web/product/products.php" class="nav-link">
                        <i class="nav-icon fas fas fa-dice-d6"></i>
                        <p>Products</p>
                    </a>
                </li>
                   <li class="nav-item">
                    <a href="/eltwins_agrivet/web/supplier/supplier.php" class="nav-link">
                        <i class="nav-icon fas fa-boxes"></i>

                        <p>Suppliers</p>
                    </a>
                </li>

                <li class="nav-item">
  <a href="/eltwins_agrivet/web/rider/rider.php" class="nav-link">
    <i class="nav-icon fas fa-motorcycle"></i>
    <p>Couriers</p>
  </a>
</li>
                  <?php 
$current_page = basename($_SERVER['PHP_SELF']); 
?>

<li class="nav-item has-treeview <?= in_array($current_page, ['inventory.php','inventory_log.php']) ? 'menu-open' : '' ?>">
    <a href="/eltwins_agrivet/web/inventory/inventory.php" class="nav-link">
        <i class="nav-icon fas fa-warehouse"></i>
        <p>
            Manage Inventory
            <i class="right fas fa-angle-left"></i>
        </p>
    </a>
    <ul class="nav nav-treeview">
        <li class="nav-item">
            <a href="/eltwins_agrivet/web/inventory/inventory.php" 
               class="nav-link <?= $current_page == 'inventory.php' ? 'active' : '' ?>">
                <i class="fas fa-boxes nav-icon"></i>
                <p>Inventory</p>
            </a>
        </li>
        <li class="nav-item">
            <a href="/eltwins_agrivet/web/inventory-log/inventory_log.php" 
               class="nav-link <?= $current_page == 'inventory_log.php' ? 'active' : '' ?>">
                <i class="fas fa-clipboard-list nav-icon"></i>
                <p>Inventory Log</p>
            </a>
        </li>
    </ul>
</li>


<li class="nav-item">
  <a href="/eltwins_agrivet/order.php" class="nav-link">
    <i class="nav-icon fas fa-box"></i>
    <p>Orders</p>
  </a>
</li>

<li class="nav-item">
  <a href="/eltwins_agrivet/delivery.php" class="nav-link">
    <i class="nav-icon fas fa-truck"></i>
    <p>Deliveries</p>
  </a>
</li>
<li class="nav-item">
  <a href="/eltwins_agrivet/sales_report.php" class="nav-link">
    <i class="nav-icon fas fa-chart-line"></i>
    <p>Sales Report</p>
  </a>
</li>

 <li class="nav-item">
  <a href="/eltwins_agrivet/web/transfer/transfers.php" class="nav-link">
    <i class="nav-icon fas fa-exchange-alt"></i>
    <p>Transfer</p>
  </a>
</li>

    
<li class="nav-item">

                    <a href="/eltwins_agrivet/logout.php" class="nav-link">
                        <i class="nav-icon fas fa-sign-out-alt"></i>
                        <p>Sign Out</p>
                    </a>
                </li>

            </ul>
        </nav>
        <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
</aside>
