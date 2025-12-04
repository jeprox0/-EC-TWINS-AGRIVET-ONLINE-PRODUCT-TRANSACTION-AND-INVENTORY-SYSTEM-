
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eltwins Agrivet</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>

      #bestSellerCarousel {
  transition: transform 0.5s ease-in-out;
}


        .cart-item {
  cursor: pointer;
  transition: background-color 0.2s ease;
}
.cart-item:hover {
  background-color: #f8f8f8;
}
.cart-item input[type="checkbox"] {
  cursor: pointer;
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

       .bg-olive-700 { background-color: #556B2F; }
.bg-olive-800 { background-color: #4a5a23; }
    </style>
</head>
<body class="bg-gray-50 font-sans">
   <?php require_once('header.php'); ?>

<section class="bg-gradient-to-r from-[#f3f0e6] via-[#d5b9a3] to-[#566b44] py-16 relative z-0">

  <div class="container mx-auto px-4 flex flex-col md:flex-row items-center">
    <div class="md:w-1/2 mb-8 md:mb-0">
      <h1 class="text-4xl md:text-5xl font-bold text-gray-800 mb-4">
        Nourishing Your Livestock, Growing Your Success
      </h1>

      <p class="text-lg text-gray-700 mb-6">
        Quality feeds and farm essentials to keep your animals healthy and your business thriving. <br>
        <span class="text-sm text-gray-600">
          At El Twins Agrivet, we’re committed to providing trusted products and expert care for every farmer’s journey.
        </span>
      </p>

      <a href="shop.php" 
        class="bg-[#A13D36] text-[#F5EAD6] px-6 py-3 rounded-md hover:bg-[#4B5A3B] hover:text-white shadow-md hover:shadow-lg transition duration-300 font-medium inline-block text-center border border-[#4B5A3B]">
        Shop Now
      </a>

      <!-- COD Note -->
      <div class="mt-6 inline-flex items-center bg-yellow-100 border border-yellow-300 text-yellow-800 text-sm font-semibold px-4 py-2 rounded-full shadow-sm">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2 text-yellow-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
            d="M12 8v4l3 3m6 1a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <span>Note: Available <span class="underline font-bold">Only for COD</span></span>
      </div>
    </div>

    <!-- RIGHT IMAGE (smaller) -->
    <div class="md:w-1/2 flex justify-center">
      <img src="uploads/eltwins.png" 
           alt="Livestock feed products" 
           class="rounded-lg shadow-xl w-full max-w-md">
    </div>
  </div>
</section>


<section id="featured-products" class="bg-white relative">
  <div class="container mx-auto px-4 py-10">
    <!-- Section Title -->
    <h2 class="text-xl md:text-2xl font-sans font-bold text-left text-gray-800 mb-8 tracking-tight">
      Featured Products
    </h2>

    <!-- Carousel Wrapper -->
    <div class="relative">
      <!-- Back Button -->
      <button id="prevBtn" class="absolute left-0 top-1/2 -translate-y-1/2 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-full z-10">
        &lt;
      </button>

      <!-- Next Button -->
      <button id="nextBtn" class="absolute right-0 top-1/2 -translate-y-1/2 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-full z-10">
        &gt;
      </button>

      <!-- Products Container -->
      <div id="carousel" class="flex overflow-hidden space-x-6">
        <?php if ($result && mysqli_num_rows($result) > 0): ?>
          <?php $first = true; ?>
          <?php while ($row = mysqli_fetch_assoc($result)): ?>
            <div 
  class="bg-white min-w-[250px] flex-shrink-0 shadow-lg hover:shadow-2xl transition-transform transform hover:-translate-y-1 duration-300 cursor-pointer <?= $first ? 'ml-16' : '' ?>"
  onclick="window.location.href='product_page.php?id=<?= $row['product_id'] ?>'"
  
              data-name="<?= htmlspecialchars($row['name']) ?>"
              data-brand="<?= htmlspecialchars($row['brand_name']) ?>"
              data-description="<?= htmlspecialchars($row['description']) ?>"
              data-image="web/product/<?= htmlspecialchars($row['image']) ?>"
              data-category="<?= htmlspecialchars($row['category_name'] ?? 'Uncategorized') ?>"
              data-unit-type="<?= ucfirst(htmlspecialchars($row['unit_type'])) ?>"
              data-qty-per-unit="<?= htmlspecialchars($row['qty_per_unit']) ?> <?= ($row['unit_type'] === 'sack' ? 'kg' : ($row['unit_type'] === 'box' ? 'pcs' : '')) ?>"
            >
              <!-- Image -->
              <div class="h-40 overflow-hidden relative group">
                <img src="web/product/<?= htmlspecialchars($row['image']) ?>" 
                     alt="<?= htmlspecialchars($row['name']) ?>" 
                     class="w-full h-full object-cover transition duration-300 ease-in-out group-hover:scale-110">
              </div>

              <!-- Product Info -->
              <div class="p-4 space-y-3">
                <div class="flex justify-between items-center">
                  <h3 class="text-sm font-semibold text-gray-900 uppercase">
    <?php 
        $words = explode(' ', $row['name']);
        $displayName = count($words) > 2 ? $words[0] . ' ' . $words[1] . '…' : $row['name'];
        echo htmlspecialchars($displayName);
    ?>
</h3>

                  <span class="text-yellow-600 text-sm font-bold">
                    ₱<?= number_format($row['price'], 2) ?>
                  </span>
                </div>

                <p class="text-xs text-gray-600">
                  <span class="font-semibold text-gray-800">Available at:</span>
                  <?= htmlspecialchars($row['branch_name']) ?>
                </p>

                <div class="flex justify-between items-center pt-2">
                  <span class="text-xs font-semibold <?= $row['stock_quantity'] > 0 ? 'text-green-700' : 'text-red-600' ?>">
                    <?= $row['stock_quantity'] > 0 ? 'In Stock (' . $row['stock_quantity'] . ')' : 'Out of Stock' ?>
                  </span>

                  <?php if ($row['stock_quantity'] > 0): ?>
                    <div class="flex space-x-1.5">
                    <!-- Add to Cart -->
<button 
  class=" authToggle bg-[#7E825B] hover:bg-[#6E744F] text-white px-2 py-1.5 rounded-none text-xs shadow-sm transition font-semibold add-to-cart-btn flex items-center gap-1"
  data-product-id="<?= $row['product_id'] ?>" 
  data-name="<?= htmlspecialchars($row['name']) ?>"
  data-price="<?= $row['price'] ?>" 
  data-image="<?= htmlspecialchars($row['image']) ?>"
  data-branch-id="<?= $row['branch_id'] ?>"
>
  <i class="fas fa-cart-plus"></i>
  Add to Cart
</button>


                    </div>
                  <?php else: ?>
                    <button class="bg-gray-400 text-white px-5 py-2 rounded-none text-sm cursor-not-allowed" disabled>Out of Stock</button>
                  <?php endif; ?>
                </div>
              </div>
            </div>
            <?php $first = false; ?>
          <?php endwhile; ?>
        <?php else: ?>
          <p class="text-center text-gray-500">No products found.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Bottom line with margin -->
  <div class="mt-10 mb-10 border-t border-gray-300"></div>
</section>

<section class="relative">
  <div class="container mx-auto px-4 py-10">
    <!-- Section Title -->
    <h2 class="text-lg md:text-xl font-sans font-bold text-left text-gray-800 mb-6 tracking-tight">
      Recommended For You
    </h2>

    <!-- Carousel Wrapper -->
    <div class="relative">
      <!-- Back Button -->
      <button id="prevRecBtn" class="absolute left-0 top-1/2 -translate-y-1/2 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-full z-10">
        &lt;
      </button>

      <!-- Next Button -->
      <button id="nextRecBtn" class="absolute right-0 top-1/2 -translate-y-1/2 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-full z-10">
        &gt;
      </button>

      <!-- Products Container -->
      <div id="recommendedCarousel" class="flex overflow-hidden space-x-6">
        <?php if ($recommendedResult && mysqli_num_rows($recommendedResult) > 0): ?>
          <?php $first = true; ?>
          <?php while ($row = mysqli_fetch_assoc($recommendedResult)): ?>
            <div 
  class="bg-white min-w-[250px] flex-shrink-0 shadow-lg hover:shadow-2xl transition-transform transform hover:-translate-y-1 duration-300 cursor-pointer <?= $first ? 'ml-16' : '' ?>"
  onclick="window.location.href='product_page.php?id=<?= $row['product_id'] ?>'"

              data-name="<?= htmlspecialchars($row['name']) ?>"
              data-brand="<?= htmlspecialchars($row['brand_name']) ?>"
              data-description="<?= htmlspecialchars($row['description']) ?>"
              data-image="web/product/<?= htmlspecialchars($row['image']) ?>"
              data-category="<?= htmlspecialchars($row['category_name'] ?? 'Uncategorized') ?>"
              data-unit-type="<?= ucfirst(htmlspecialchars($row['unit_type'])) ?>"
              data-qty-per-unit="<?= htmlspecialchars($row['qty_per_unit']) ?> <?= ($row['unit_type'] === 'sack' ? 'kg' : ($row['unit_type'] === 'box' ? 'pcs' : '')) ?>"
            >
              <!-- Image -->
              <div class="h-40 overflow-hidden relative group">
                <img src="web/product/<?= htmlspecialchars($row['image']) ?>" 
                     alt="<?= htmlspecialchars($row['name']) ?>" 
                     class="w-full h-full object-cover transition duration-300 ease-in-out group-hover:scale-110">
              </div>

              <!-- Product Info -->
              <div class="p-4 space-y-3">
                <div class="flex justify-between items-center">
                 <h3 class="text-sm font-semibold text-gray-900 uppercase">
    <?php 
        $words = explode(' ', $row['name']);
        $displayName = count($words) > 2 ? $words[0] . ' ' . $words[1] . '…' : $row['name'];
        echo htmlspecialchars($displayName);
    ?>
</h3>

                  <span class="text-yellow-600 text-sm font-bold">₱<?= number_format($row['price'], 2) ?></span>
                </div>

                <p class="text-xs text-gray-600">
                  <span class="font-semibold text-gray-800">Available at:</span>
                  <?= htmlspecialchars($row['branch_name'] ?? 'N/A') ?>
                </p>

                <div class="flex justify-between items-center pt-2">
                  <span class="text-xs font-semibold <?= ($row['stock_quantity'] ?? 0) > 0 ? 'text-green-700' : 'text-red-600' ?>">
                    <?= ($row['stock_quantity'] ?? 0) > 0 ? 'In Stock (' . $row['stock_quantity'] . ')' : 'Out of Stock' ?>
                  </span>

                  <?php if (($row['stock_quantity'] ?? 0) > 0): ?>
                    <div class="flex space-x-1.5">
                      <!-- ADD TO CART -->
                    <!-- Add to Cart -->
<button 
  class="authToggle bg-[#7E825B] hover:bg-[#6E744F] text-white px-2 py-1.5 rounded-none text-xs shadow-sm transition font-semibold add-to-cart-btn flex items-center gap-1"
  data-product-id="<?= $row['product_id'] ?>" 
  data-name="<?= htmlspecialchars($row['name']) ?>"
  data-price="<?= $row['price'] ?>" 
  data-image="<?= htmlspecialchars($row['image']) ?>"
  data-branch-id="<?= $row['branch_id'] ?>">
  <i class="fas fa-cart-plus"></i>
  Add to Cart
</button>


                   
                    </div>
                  <?php else: ?>
                    <button class="bg-gray-400 text-white px-5 py-2 rounded-none text-sm cursor-not-allowed" disabled>Out of Stock</button>
                  <?php endif; ?>
                </div>
              </div>
            </div>
            <?php $first = false; ?>
          <?php endwhile; ?>
        <?php else: ?>
          <p class="text-gray-500">No recommended products found.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Bottom line with margin -->
  <div class="mt-10 mb-10 border-t border-gray-300"></div>
</section>

<section class="relative">
  <div class="container mx-auto px-4 py-10">
    <!-- Section Title -->
    <h2 class="text-lg md:text-xl font-sans font-bold text-left text-gray-800 mb-6 tracking-tight">
      Shop by Category
    </h2>

    <!-- Carousel Wrapper -->
    <div class="relative">
      <!-- Back Button -->
      <button id="catPrevBtn"
        class="absolute left-0 top-1/2 -translate-y-1/2 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-full z-10">
        &lt;
      </button>

      <!-- Next Button -->
      <button id="catNextBtn"
        class="absolute right-0 top-1/2 -translate-y-1/2 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-full z-10">
        &gt;
      </button>

      <!-- Categories Container -->
      <div id="categoriesCarousel" class="flex overflow-hidden space-x-4">
        <?php if ($categoryResult && mysqli_num_rows($categoryResult) > 0): ?>
          <?php $firstCat = true; ?>
          <?php while ($cat = mysqli_fetch_assoc($categoryResult)): ?>
            
            <!-- Each Category Box -->
            <div 
              class="min-w-[150px] flex-shrink-0 border border-[#B89A7A] rounded-lg 
                     bg-[#F5E9DA] hover:bg-[#EADFC8]
                     transition transform hover:-translate-y-1 duration-200 
                     flex items-center justify-center h-24 cursor-pointer <?= $firstCat ? 'ml-16' : '' ?>"
              onclick="window.location.href='shop.php?category=<?= $cat['category_id'] ?>'">
              
              <span class="text-lg font-medium text-[#4B3F2F]">
                <?= htmlspecialchars($cat['name']) ?>
              </span>
            </div>

            <?php $firstCat = false; ?>
          <?php endwhile; ?>
        <?php else: ?>
          <p class="text-center text-gray-500">No categories found.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Bottom line with margin -->
  <div class="mt-10 mb-10 border-t border-gray-300"></div>
</section>


<section class="relative">
  <div class="container mx-auto px-4 py-10">
    <!-- Section Title -->
    <h2 class="text-lg md:text-xl font-sans font-bold text-left text-gray-800 mb-6 tracking-tight">
      Best Seller
    </h2>

    <!-- Carousel Wrapper -->
    <div class="relative">
      <!-- Back Button -->
      <button id="prevBestBtn" class="absolute left-0 top-1/2 -translate-y-1/2 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-full z-10">
        &lt;
      </button>

      <!-- Next Button -->
      <button id="nextBestBtn" class="absolute right-0 top-1/2 -translate-y-1/2 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-full z-10">
        &gt;
      </button>

      <!-- Products Container -->
      <div class="overflow-hidden">
        <div class="flex transition-transform duration-700 ease-in-out" id="bestSellerInner">
          <?php
          $pageSize = 5; // 5 products per page
          $i = 0;
          $totalRows = mysqli_num_rows($bestSellerResult);
          while ($row = mysqli_fetch_assoc($bestSellerResult)):
            if ($i % $pageSize === 0): // Start new page
              $firstInPage = true;
              echo '<div class="flex space-x-6 flex-shrink-0 w-full">';
            endif;
          ?>
            
              <div 
  class="bg-white min-w-[250px] flex-shrink-0 shadow-lg hover:shadow-2xl transition-transform transform hover:-translate-y-1 duration-300 cursor-pointer <?= $firstInPage ? 'ml-16' : '' ?>"
  onclick="window.location.href='product_page.php?id=<?= $row['product_id'] ?>'"


                   data-name="<?= htmlspecialchars($row['name']) ?>"
                   data-brand="<?= htmlspecialchars($row['brand_name']) ?>"
                   data-description="<?= htmlspecialchars($row['description']) ?>"
                   data-image="web/product/<?= htmlspecialchars($row['image']) ?>"
                   data-category="<?= htmlspecialchars($row['category_name'] ?? 'Uncategorized') ?>"
                   data-unit-type="<?= ucfirst(htmlspecialchars($row['unit_type'])) ?>"
                   data-qty-per-unit="<?= htmlspecialchars($row['qty_per_unit']) ?> <?= ($row['unit_type'] === 'sack' ? 'kg' : ($row['unit_type'] === 'box' ? 'pcs' : '')) ?>">

                <!-- Image -->
                <div class="h-40 overflow-hidden relative group">
                  <img src="web/product/<?= htmlspecialchars($row['image']) ?>" 
                       alt="<?= htmlspecialchars($row['name']) ?>" 
                       class="w-full h-full object-cover transition duration-300 ease-in-out group-hover:scale-110">
                </div>

                <!-- Product Info -->
                <div class="p-4 space-y-3">
                  <div class="flex justify-between items-center">
                    <h3 class="text-sm font-semibold text-gray-900 uppercase">
    <?php 
        $words = explode(' ', $row['name']);
        $displayName = count($words) > 2 ? $words[0] . ' ' . $words[1] . '…' : $row['name'];
        echo htmlspecialchars($displayName);
    ?>
</h3>

                    <span class="text-yellow-600 text-sm font-bold">
                      ₱<?= number_format($row['price'], 2) ?>
                    </span>
                  </div>

                  <p class="text-xs text-gray-600">
                    <span class="font-semibold text-gray-800">Available at:</span>
                    <?= htmlspecialchars($row['branch_name'] ?? 'N/A') ?>
                  </p>

                  <div class="flex justify-between items-center pt-2">
                    <span class="text-xs font-semibold <?= ($row['stock_quantity'] ?? 0) > 0 ? 'text-green-700' : 'text-red-600' ?>">
                      <?= ($row['stock_quantity'] ?? 0) > 0 ? 'In Stock (' . $row['stock_quantity'] . ')' : 'Out of Stock' ?>
                    </span>

                    <?php if (($row['stock_quantity'] ?? 0) > 0): ?>
                      <div class="flex space-x-1.5">
                       <!-- Add to Cart -->
<button 
  class="authToggle bg-[#7E825B] hover:bg-[#6E744F] text-white px-2 py-1.5 rounded-none text-xs shadow-sm transition font-semibold add-to-cart-btn flex items-center gap-1"
  data-product-id="<?= $row['product_id'] ?>" 
  data-name="<?= htmlspecialchars($row['name']) ?>"
  data-price="<?= $row['price'] ?>" 
  data-image="<?= htmlspecialchars($row['image']) ?>"
  data-branch-id="<?= $row['branch_id'] ?>">
  <i class="fas fa-cart-plus"></i>
  Add to Cart
</button>


                       
                      </div>
                    <?php else: ?>
                      <button class="bg-gray-400 text-white px-5 py-2 rounded-none text-sm cursor-not-allowed" disabled>
                        Out of Stock
                      </button>
                    <?php endif; ?>
                  </div>
                </div>
              </div>

          <?php
            $i++;
            $firstInPage = false;
            if ($i % $pageSize === 0 || $i === $totalRows): // Close page
              echo '</div>';
            endif;
          endwhile;
          ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Bottom line with margin -->
  <div class="mt-10 mb-10 border-t border-gray-300"></div>
</section>

<section class="relative">
  <div class="container mx-auto px-4 py-10">
    <!-- Section Title -->
    <h2 class="text-lg md:text-xl font-sans font-bold text-left text-gray-800 mb-6 tracking-tight">
      New Arrivals
    </h2>

    <!-- Carousel Wrapper -->
    <div class="relative">
      <!-- Back Button -->
      <button id="prevNewBtn" class="absolute left-0 top-1/2 -translate-y-1/2 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-full z-10">
        &lt;
      </button>

      <!-- Next Button -->
      <button id="nextNewBtn" class="absolute right-0 top-1/2 -translate-y-1/2 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-full z-10">
        &gt;
      </button>

      <!-- Products Container -->
      <div class="overflow-hidden">
        <div class="flex transition-transform duration-700 ease-in-out" id="newArrivalInner">
          <?php
          $pageSize = 5; // 5 products per page
          $i = 0;
          $totalRows = mysqli_num_rows($newArrivalResult);
          while ($row = mysqli_fetch_assoc($newArrivalResult)):
            if ($i % $pageSize === 0): // Start new page
              $firstInPage = true;
              echo '<div class="flex space-x-6 flex-shrink-0 w-full">';
            endif;
          ?>
                         <div 
  class="bg-white min-w-[250px] flex-shrink-0 shadow-lg hover:shadow-2xl transition-transform transform hover:-translate-y-1 duration-300 cursor-pointer <?= $firstInPage ? 'ml-16' : '' ?>"
  onclick="window.location.href='product_page.php?id=<?= $row['product_id'] ?>'"
  
                 data-name="<?= htmlspecialchars($row['name']) ?>"
                 data-brand="<?= htmlspecialchars($row['brand_name']) ?>"
                 data-description="<?= htmlspecialchars($row['description']) ?>"
                 data-image="web/product/<?= htmlspecialchars($row['image']) ?>"
                 data-category="<?= htmlspecialchars($row['category_name'] ?? 'Uncategorized') ?>"
                 data-unit-type="<?= ucfirst(htmlspecialchars($row['unit_type'])) ?>"
                 data-qty-per-unit="<?= htmlspecialchars($row['qty_per_unit']) ?> <?= ($row['unit_type'] === 'sack' ? 'kg' : ($row['unit_type'] === 'box' ? 'pcs' : '')) ?>">

              <!-- Image -->
              <div class="h-40 overflow-hidden relative group">
                <img src="web/product/<?= htmlspecialchars($row['image']) ?>" 
                     alt="<?= htmlspecialchars($row['name']) ?>" 
                     class="w-full h-full object-cover transition duration-300 ease-in-out group-hover:scale-110">
              </div>

              <!-- Product Info -->
              <div class="p-4 space-y-3">
                <div class="flex justify-between items-center">
                 <h3 class="text-sm font-semibold text-gray-900 uppercase">
    <?php 
        $words = explode(' ', $row['name']);
        $displayName = count($words) > 2 ? $words[0] . ' ' . $words[1] . '…' : $row['name'];
        echo htmlspecialchars($displayName);
    ?>
</h3>

                  <span class="text-yellow-600 text-sm font-bold">
                    ₱<?= number_format($row['price'], 2) ?>
                  </span>
                </div>

                <p class="text-xs text-gray-600">
                  <span class="font-semibold text-gray-800">Available at:</span>
                  <?= htmlspecialchars($row['branch_name'] ?? 'N/A') ?>
                </p>

                <div class="flex justify-between items-center pt-2">
                  <span class="text-xs font-semibold <?= ($row['stock_quantity'] ?? 0) > 0 ? 'text-green-700' : 'text-red-600' ?>">
                    <?= ($row['stock_quantity'] ?? 0) > 0 ? 'In Stock (' . $row['stock_quantity'] . ')' : 'Out of Stock' ?>
                  </span>

                  <?php if (($row['stock_quantity'] ?? 0) > 0): ?>
                    <div class="flex space-x-1.5">
                     <!-- Add to Cart -->
<button 
  class="authToggle bg-[#7E825B] hover:bg-[#6E744F] text-white px-2 py-1.5 rounded-none text-xs shadow-sm transition font-semibold add-to-cart-btn flex items-center gap-1"
  data-product-id="<?= $row['product_id'] ?>" 
  data-name="<?= htmlspecialchars($row['name']) ?>"
  data-price="<?= $row['price'] ?>" 
  data-image="<?= htmlspecialchars($row['image']) ?>"
  data-branch-id="<?= $row['branch_id'] ?>">
  <i class="fas fa-cart-plus"></i>
  Add to Cart
</button>


                   
                    </div>
                  <?php else: ?>
                    <button class="bg-gray-400 text-white px-5 py-2 rounded-none text-sm cursor-not-allowed" disabled>
                      Out of Stock
                    </button>
                  <?php endif; ?>
                </div>
              </div>
            </div>

          <?php
            $i++;
            $firstInPage = false;
            if ($i % $pageSize === 0 || $i === $totalRows): // Close page
              echo '</div>';
            endif; 
          endwhile;
          ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Bottom line with margin -->
  <div class="mt-10 mb-10 border-t border-gray-300"></div>
</section>

  
<section class="py-8 sm:py-10 bg-gray-50">
  <div class="container mx-auto px-4 sm:px-6">
    <h2 class="text-xl sm:text-2xl md:text-3xl font-sans font-bold text-center text-gray-800 mb-4 sm:mb-6 tracking-tight">
      Trusted Brands
    </h2>

    <!-- Carousel Wrapper -->
    <div class="relative">

      <!-- Back Button -->
      <button id="prevBrandBtn" class="absolute left-0 top-1/2 -translate-y-1/2 bg-gray-200 hover:bg-gray-300 text-gray-700 px-3 py-1.5 sm:px-4 sm:py-2 rounded-full z-10 text-sm sm:text-base">
        &lt;
      </button>

      <!-- Next Button -->
      <button id="nextBrandBtn" class="absolute right-0 top-1/2 -translate-y-1/2 bg-gray-200 hover:bg-gray-300 text-gray-700 px-3 py-1.5 sm:px-4 sm:py-2 rounded-full z-10 text-sm sm:text-base">
        &gt;
      </button>

      <!-- Brands Container -->
      <div class="overflow-hidden">
        <div class="flex transition-transform duration-500 ease-in-out" id="brandInner">
          <?php while ($row = mysqli_fetch_assoc($brandsResult)): ?>
            <div class="bg-white min-w-[180px] sm:min-w-[220px] flex-shrink-0 flex items-center justify-center h-24 sm:h-32 shadow-lg hover:shadow-2xl transition-transform transform hover:-translate-y-1 duration-300 mr-3">
              <?php if (!empty($row['logo'])): ?>
                <img src="<?= htmlspecialchars($row['logo']) ?>" 
                     alt="<?= htmlspecialchars($row['name']) ?>" 
                     class="max-h-full object-contain">
              <?php else: ?>
                <span class="text-gray-800 font-semibold text-sm sm:text-lg"><?= htmlspecialchars($row['name']) ?></span>
              <?php endif; ?>
            </div>
          <?php endwhile; ?>
        </div>
      </div>
    </div>
  </div>
</section>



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

<!-- Link external JS file -->
<script>


// featured products

 const carousel = document.getElementById('carousel');
  const nextBtn = document.getElementById('nextBtn');
  const prevBtn = document.getElementById('prevBtn');

  const productWidth = 256; // min-w-[250px] + gap (~6px)
  
  nextBtn.addEventListener('click', () => {
    carousel.scrollBy({ left: productWidth, behavior: 'smooth' });
  });

  prevBtn.addEventListener('click', () => {
    carousel.scrollBy({ left: -productWidth, behavior: 'smooth' });
  });

  //Categories 

  const catCarousel = document.getElementById('categoriesCarousel');
const catPrevBtn = document.getElementById('catPrevBtn');
const catNextBtn = document.getElementById('catNextBtn');

catNextBtn.addEventListener('click', () => {
  catCarousel.scrollBy({ left: 160, behavior: 'smooth' }); // scrolls one category
});

catPrevBtn.addEventListener('click', () => {
  catCarousel.scrollBy({ left: -160, behavior: 'smooth' });
});

//recommended product


  document.addEventListener("DOMContentLoaded", function() {
    const carousel = document.getElementById("recommendedCarousel");
    const prevBtn = document.getElementById("prevRecBtn");
    const nextBtn = document.getElementById("nextRecBtn");

    // Amount to scroll per click (adjust to your card width + gap)
    const scrollAmount = 270; // 250px card + 20px gap

    nextBtn.addEventListener("click", () => {
      carousel.scrollBy({
        left: scrollAmount,
        behavior: "smooth"
      });
    });

    prevBtn.addEventListener("click", () => {
      carousel.scrollBy({
        left: -scrollAmount,
        behavior: "smooth"
      });
    });
  });

//best sellers
   const bestCarousel = document.getElementById('bestSellerInner');
    const totalPages = bestCarousel.children.length;
    let currentPage = 0;

    document.getElementById('nextBestBtn').addEventListener('click', () => {
      if (currentPage < totalPages - 1) {
        currentPage++;
        bestCarousel.style.transform = `translateX(-${currentPage * 100}%)`;
      }
    });

    document.getElementById('prevBestBtn').addEventListener('click', () => {
      if (currentPage > 0) {
        currentPage--;
        bestCarousel.style.transform = `translateX(-${currentPage * 100}%)`;
      }
    });

    // new

    const newCarousel = document.getElementById('newArrivalInner');
    const newTotalPages = newCarousel.children.length;
    let newCurrentPage = 0;

    document.getElementById('nextNewBtn').addEventListener('click', () => {
      if (newCurrentPage < newTotalPages - 1) {
        newCurrentPage++;
        newCarousel.style.transform = `translateX(-${newCurrentPage * 100}%)`;
      }
    });

    document.getElementById('prevNewBtn').addEventListener('click', () => {
      if (newCurrentPage > 0) {
        newCurrentPage--;
        newCarousel.style.transform = `translateX(-${newCurrentPage * 100}%)`;
      }
    });

    //brands

    const brandCarousel = document.getElementById('brandInner');
    const brandTotalPages = brandCarousel.children.length;
    let brandCurrentPage = 0;

    document.getElementById('nextBrandBtn').addEventListener('click', () => {
      if (brandCurrentPage < brandTotalPages - 1) {
        brandCurrentPage++;
        brandCarousel.style.transform = `translateX(-${brandCurrentPage * 100}%)`;
      }
    });

    document.getElementById('prevBrandBtn').addEventListener('click', () => {
      if (brandCurrentPage > 0) {
        brandCurrentPage--;
        brandCarousel.style.transform = `translateX(-${brandCurrentPage * 100}%)`;
      }
    });


document.addEventListener('DOMContentLoaded', function () {
    const cartBtn = document.getElementById('cartButton');
    const cartCount = document.getElementById('cartCount');
    const cartModal = document.getElementById('cartModal');
    const closeCartModal = document.getElementById('closeCartModal');
    const cartItems = document.getElementById('cartItems');
    const cartTotal = document.getElementById('cartTotal');
    const cartContent = document.getElementById('cartContent');

    // Open cart modal
    cartBtn.addEventListener('click', () => {
        cartModal.classList.remove('hidden');
        loadCart(); // Refresh cart display
    });

    closeCartModal.addEventListener('click', () => {
        cartModal.classList.add('hidden');
    });

    // Close modal if clicked outside the modal content
    cartModal.addEventListener('click', (event) => {
        if (!cartContent.contains(event.target)) {
            cartModal.classList.add('hidden');
        }
    });

    // Load cart when page loads
    loadCart();
});


    // Update cart count and modal display
    function updateCartDisplay(cart) {
        cartItems.innerHTML = '';
        let total = 0;

        if (cart.length === 0) {
            cartItems.innerHTML = '<p class="text-gray-500 text-center py-4">Your cart is empty</p>';
            cartCount.classList.add('hidden');
            cartTotal.textContent = '₱0.00';
            return;
        }

        cart.forEach(item => {
            total += item.price * item.quantity;
            const itemEl = document.createElement('div');
            itemEl.className = 'flex justify-between items-center border-b border-gray-100 pb-4';
            itemEl.innerHTML = `
                <div class="flex items-center space-x-4">
                    <img src="${item.image}" alt="${item.name}" class="h-16 w-16 object-cover rounded">
                    <div>
                        <h4 class="font-medium">${item.name}</h4>
                        <p class="text-gray-600 text-sm">₱${item.price} x ${item.quantity}</p>
                    </div>
                </div>
                <button class="remove-from-cart text-red-500 hover:text-red-700" data-id="${item.product_id}">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </button>
            `;
            cartItems.appendChild(itemEl);
        });

        cartTotal.textContent = `₱${total.toFixed(2)}`;
        cartCount.textContent = cart.reduce((sum, item) => sum + item.quantity, 0);
        cartCount.classList.remove('hidden');

    }
    document.addEventListener('DOMContentLoaded', function () {
    const cartModal = document.getElementById('cartModal');
    const cartItems = document.getElementById('cartItems');
    const cartTotal = document.getElementById('cartTotal');

    // Handle checkbox change
    cartItems.addEventListener('change', function (e) {
        if (e.target.classList.contains('select-item')) {
            recalculateTotal();
        }
    });

   // ✅ Make whole row clickable to toggle checkbox
    cartItems.addEventListener('click', function (e) {
        // Prevent toggling when clicking buttons or inputs
        if (
            e.target.tagName === 'BUTTON' ||
            e.target.tagName === 'INPUT' ||
            e.target.closest('button')
        ) return;

        const cartItem = e.target.closest('.cart-item');
        if (cartItem) {
            const checkbox = cartItem.querySelector('.select-item');
            if (checkbox) {
                checkbox.checked = !checkbox.checked;
                recalculateTotal(); // ✅ This now works correctly
            }
        }
    });
    function recalculateTotal() {
        let total = 0;

        document.querySelectorAll('.cart-item').forEach(item => {
            const checkbox = item.querySelector('.select-item');
            if (checkbox && checkbox.checked) {
                const priceText = item.querySelector('p.text-gray-600').textContent.replace(/[₱,]/g, '');
                const quantity = parseInt(item.querySelector('.quantity')?.textContent || 1);
                const price = parseFloat(priceText) || 0;
                total += price * quantity;
            }
        });

        cartTotal.textContent = `₱${total.toFixed(2)}`;
    }

    // Initial calculation
    recalculateTotal();

});



 // Add product to cart
document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        const productId = this.dataset.productId;
        const name = this.dataset.name;
        const price = this.dataset.price;
        const image = this.dataset.image;
        const branchId = this.dataset.branchId;
        const quantity = 1;

        const bodyData = new URLSearchParams({
            product_id: productId,
            name: name,
            price: price,
            image: image,
            branch_id: branchId,
            quantity: quantity
        });

        fetch('add-to-cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: bodyData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                flyToCartAnimation(this); // Page will reload after animation
            } else {
                console.error('❌ Error: ' + data.message);
            }
        })
        .catch(error => console.error('Error adding to cart:', error));
    });
});

// Fly-to-cart animation with page reload at the end
function flyToCartAnimation(button) {
    const cartIcon = document.querySelector('.relative svg');
    const imgRect = button.getBoundingClientRect();
    const cartRect = cartIcon.getBoundingClientRect();

    const flyingCart = document.createElement('div');
    flyingCart.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" fill="currentColor" 
        class="w-12 h-12 text-gray-700" viewBox="0 0 24 24">
        <path d="M7 18c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zm10 
        0c-1.1 0-1.99.9-1.99 2S15.9 22 17 22s2-.9 2-2-.9-2-2-2zM7.82 
        12l.94 2h7.45c.75 0 1.41-.41 1.75-1.03L21 6H5.21l-.94-2H1v2h2l3.6 
        7.59-1.35 2.44C4.52 17.37 5.48 19 7 19h12v-2H7l1.1-2h7.45c.75 
        0 1.41-.41 1.75-1.03L21 6H7.82z"/>
    </svg>`;
    flyingCart.style.position = 'fixed';
    flyingCart.style.zIndex = 9999;
    flyingCart.style.left = `${imgRect.left}px`;
    flyingCart.style.top = `${imgRect.top}px`;
    flyingCart.style.transition = 'all 0.8s ease-in-out';
    flyingCart.style.pointerEvents = 'none';

    document.body.appendChild(flyingCart);

    setTimeout(() => {
        flyingCart.style.left = `${cartRect.left}px`;
        flyingCart.style.top = `${cartRect.top}px`;
        flyingCart.style.transform = 'scale(0.3)';
        flyingCart.style.opacity = '0';
    }, 10);

    setTimeout(() => {
        flyingCart.remove();
        cartIcon.classList.add('animate-ping-cart');
        setTimeout(() => {
            cartIcon.classList.remove('animate-ping-cart');
            // ✅ Reload page after animation completes
            window.location.reload();
        }, 400);
    }, 900);
}



const modal = document.getElementById('productModal');
const modalImage = document.getElementById('modalImage');
const modalName = document.getElementById('modalName');
const modalDescription = document.getElementById('modalDescription');
const modalCategory = document.getElementById('modalCategory');
const modalBrand = document.getElementById('modalBrand'); // ✅ added
const modalUnitType = document.getElementById('modalUnitType');
const modalQtyPerUnit = document.getElementById('modalQtyPerUnit');
const productCards = document.querySelectorAll('.modal-trigger');
const closeBtn = document.querySelector('.close-modal');

// 🔒 Prevent modal opening when clicking 'Add to Cart'
document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
  btn.addEventListener('click', (e) => {
    e.stopPropagation(); // ✅ Prevent triggering the modal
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
    modalBrand.textContent = card.getAttribute('data-brand'); // ✅ new line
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

</script>


</body>
</html>

