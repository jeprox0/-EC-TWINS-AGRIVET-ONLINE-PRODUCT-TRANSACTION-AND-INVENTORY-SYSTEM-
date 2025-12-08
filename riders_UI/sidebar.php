<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <div class="sidebar d-flex flex-column" style="height: 100vh;">

<!-- User Panel -->
<div class="user-panel mt-3 pb-3 mb-3 d-flex">
    <div class="image text-center">
        <i class="fas fa-user-circle fa-3x text-secondary"></i>
    </div>
    <div class="info">
        <a href="#" class="d-block">
            <?= 
                htmlspecialchars(
                    trim(($_SESSION["first_name"] ?? "") . " " . ($_SESSION["last_name"] ?? "")) 
                    ?: "Guest User"
                ) 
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

        <!-- Main Menu (flex-grow pushes Sign Out to bottom) -->
        <nav class="mt-2 flex-grow-1 d-flex flex-column justify-content-between">
            <!-- Top Links -->
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                <li class="nav-item">
                    <a href="/eltwins_agrivet/riders_UI/rider_dashboard.php" class="nav-link">
                        <i class="nav-icon fas fa-tachometer-alt"></i>
                        <p>Dashboard</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/eltwins_agrivet/riders_UI/deliveries.php" class="nav-link">
                        <i class="nav-icon fas fa-truck"></i>
                        <p>Delivery Assignments</p>
                    </a>
                </li>
               
            </ul>

            <!-- Bottom Link -->
            <ul class="nav nav-pills nav-sidebar flex-column">
                <li class="nav-item mt-auto">
                    <a href="/eltwins_agrivet/logout.php" class="nav-link">
                        <i class="nav-icon fas fa-sign-out-alt"></i>
                        <p>Sign Out</p>
                    </a>
                </li>
            </ul>
        </nav>
    </div>
</aside>
