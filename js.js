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





// + and - button for the cart
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.increase-qty, .decrease-qty').forEach(btn => {
        btn.addEventListener('click', function () {
            const cartId = this.dataset.cartId;
            const action = this.classList.contains('increase-qty') ? 'increase' : 'decrease';

            fetch('update_cart.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `cart_id=${cartId}&action=${action}`
            })
            .then(res => res.json())
            .then(data => {
                if (data.error) {
                    alert(data.error);
                    return;
                }

                // Update quantity and total in the DOM
                const qtySpan = this.parentElement.querySelector('.quantity');
                qtySpan.textContent = data.quantity;
                document.getElementById('cartTotal').textContent = `₱${data.total}`;
            });
        });
    });
});

// checkout button
document.getElementById('checkoutBtn').addEventListener('click', function () {
    const selected = [...document.querySelectorAll('.select-item:checked')]
        .map(cb => cb.dataset.cartId);

    if (selected.length === 0) {
        alert("Please select at least one item to checkout.");
        return;
    }

    fetch('checkout.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ selected_cart_ids: selected })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert("Checkout successful!");
            location.reload();
        } else {
            if (data.message === "No address found.") {
                alert("You don't have any saved address. Please add one first.");
                window.location.href = "customer_address.php";
            } 
            else if (data.message === "No default address found. Please select one.") {
                alert("No default address found. Please select one.");
                window.location.href = "customer_address.php";
            } 
            else {
                alert(data.message || "Checkout failed.");
            }
        }
    })
    .catch(err => {
        console.error("Checkout error:", err);
        alert("Something went wrong. Please try again.");
    });
});



//remove button
document.addEventListener('DOMContentLoaded', function () {
    const removeButtons = document.querySelectorAll('.remove-btn');

    removeButtons.forEach(button => {
        button.addEventListener('click', function () {
            const cartId = this.getAttribute('data-id');
            const itemPrice = parseFloat(this.getAttribute('data-price'));

            if (confirm('Are you sure you want to remove this item?')) {
                fetch('remove_from_cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: 'cart_id=' + cartId
                })
                .then(response => response.text())
                .then(data => {
                    if (data.trim() === 'success') {
                        // Remove item from DOM
                        const item = document.getElementById('cart-item-' + cartId);
                        if (item) item.remove();

                        // Update total
                        const totalEl = document.getElementById('cartTotal');
                        if (totalEl) {
                            const currentTotal = parseFloat(
                                totalEl.textContent.replace(/[₱,]/g, '')
                            );
                            const newTotal = Math.max(0, currentTotal - itemPrice);
                            totalEl.textContent = '₱' + newTotal.toFixed(2);
                        }
                    } else {
                        alert('Failed to remove item.');
                    }
                })
                .catch(error => console.error('Error:', error));
            }
        });
    });
});

const modal = document.getElementById('productModal');
const modalImage = document.getElementById('modalImage');
const modalName = document.getElementById('modalName');
const modalDescription = document.getElementById('modalDescription');
const modalCategory = document.getElementById('modalCategory');
const productCards = document.querySelectorAll('.modal-trigger');
const closeBtn = document.querySelector('.close-modal');
const modalUnitType = document.getElementById('modalUnitType');
const modalQtyPerUnit = document.getElementById('modalQtyPerUnit');

// 🔒 Prevent modal opening when clicking 'Add to Cart'
document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
  btn.addEventListener('click', (e) => {
    e.stopPropagation(); // ✅ This prevents triggering the parent modal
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