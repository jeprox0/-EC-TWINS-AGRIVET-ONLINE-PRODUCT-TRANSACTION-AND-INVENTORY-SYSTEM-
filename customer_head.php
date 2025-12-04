<?php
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
    <title>Eltwins Agrivet</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>

      .header-bg {
    background: linear-gradient(to right, #F3ECE2, #C8AE93, #6F7B50);
}
#announcementText {
  transition: opacity 1s ease-in-out;
}
        a {
  position: relative;
}
a::after {
  content: '';
  position: absolute;
  bottom: -3px;
  left: 0;
  width: 0%;
  height: 2px;
  background-color: #A13D36;
  transition: width 0.3s ease;
}
a:hover::after {
  width: 100%;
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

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
<form method="get" action="customer_shop.php" class="flex items-center gap-2 w-full sm:w-auto">
  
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


  <!-- Order Button -->
<a href="customer_order.php" 
   class="relative text-white hover:text-[#A13D36] transition duration-300 transform hover:scale-110 flex items-center gap-2"
   title="Orders">
    
    <!-- Order Icon -->
    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
            d="M3 3h18l-1 13H4L3 3zM5 16h14M9 20h6" />
    </svg>

    <!-- Text -->
    <span class="font-sans font-semibold hidden md:inline">Your Orders</span>

    <!-- Badge -->
    <span id="orderCount" class="absolute -top-2 -right-2 bg-[#A13D36] text-white text-xs rounded-full h-5 w-5 flex items-center justify-center hidden">0</span>
</a>


<!-- Cart Button -->
<a href="customer_cart.php" 
   class="relative text-white hover:text-[#A13D36] transition duration-300 transform hover:scale-110" title="Cart">
    
    <!-- Simple Cart Icon -->
    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
              d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13l-1.5 7h13l-1.5-7M7 13H5.4M17 21a1 1 0 100-2 1 1 0 000 2zm-10 0a1 1 0 100-2 1 1 0 000 2z"/>
    </svg>

    <!-- Cart Count Badge -->
    <span id="cartCount" class="absolute -top-2 -right-2 bg-[#A13D36] text-white text-xs rounded-full h-5 w-5 flex items-center justify-center hidden">0</span>
</a>



      <!-- Profile Dropdown Menu -->
      <div class="relative">
        <button id="menu-btn" class="flex flex-col justify-center items-center space-y-1 focus:outline-none group">
          <span class="block w-6 h-0.5 bg-white group-hover:bg-[#A13D36] transition-all duration-300"></span>
          <span class="block w-6 h-0.5 bg-white group-hover:bg-[#A13D36] transition-all duration-300"></span>
          <span class="block w-6 h-0.5 bg-white group-hover:bg-[#A13D36] transition-all duration-300"></span>
        </button>

        <!-- Dropdown -->
        <div id="dropdown-menu" 
          class="absolute right-0 mt-3 w-44 bg-white border border-[#4B5A3B]/20 rounded-xl shadow-xl hidden animate-fadeIn z-50">
          <a href="profile.php" class="block px-4 py-2 text-[#4B5A3B] hover:bg-[#E9E0C3]/50 transition">Profile</a>
          <a href="customer_address.php" class="block px-4 py-2 text-[#4B5A3B] hover:bg-[#E9E0C3]/50 transition">Address</a>
          <a href="logout.php" class="block px-4 py-2 text-[#A13D36] hover:bg-[#E9E0C3]/50 transition font-semibold">Log out</a>
        </div>
      </div>
    </div>
  </div>
</nav>
 
</body>

  <script>
      document.addEventListener("DOMContentLoaded", () => {
    const menuBtn = document.getElementById("menu-btn");
    const dropdown = document.getElementById("dropdown-menu");

    if (menuBtn && dropdown) {
      menuBtn.addEventListener("click", () => {
        dropdown.classList.toggle("hidden");
      });

      // Optional: click outside to close
      document.addEventListener("click", (e) => {
        if (!menuBtn.contains(e.target) && !dropdown.contains(e.target)) {
          dropdown.classList.add("hidden");
        }
      });
    }
  });

    document.addEventListener('DOMContentLoaded', function () {
    const cartCountEl = document.getElementById('cartCount');
    const cartItems = document.querySelectorAll('.cart-item');

    const count = cartItems.length; // ✅ Count cart items, not quantities

    if (count > 0) {
        cartCountEl.textContent = count;
        cartCountEl.classList.remove('hidden');
    } else {
        cartCountEl.classList.add('hidden');
    }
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


  </script>
</html>