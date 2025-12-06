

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
                    <a href="/eltwins_agrivet/riders_UI/rider_dashboard.php" class="nav-link">

    <i class="nav-icon fas fa-tachometer-alt"></i>


    <p>Dashboard</p>
  </a>
</li>


<li class="nav-item">
  <a href="/eltwins_agrivet/delivery.php" class="nav-link">
    <i class="nav-icon fas fa-truck"></i>
    <p>Deliveries</p>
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
