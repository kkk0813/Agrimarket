<?php
require_once 'components/includes/PDOconn.php';
include 'components/header.php';
require_once 'classes/Cart.php'; // Include Cart class directly

// If not logged in, redirect to login page (without error message)
if (!$isLoggedIn) {
    header("Location: login-page.php?redirect=cart-page.php");
    exit;
}

$userId = $_SESSION['user_id'];

// Using the Cart class directly
$cart = new Cart($pdo, $userId);
$cartData = $cart->getItems();
$cartItems = $cartData['items'];
$cartTotal = $cartData['total'];
?>

<div class="container">
    <div class="cart-page">
        <h1 class="page-title">Shopping Cart</h1>
        
        <?php if (empty($cartItems)): ?>
            <!-- Empty cart state -->
            <div class="empty-state">
                <div class="empty-state-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <h3 class="empty-state-title">Your cart is empty</h3>
                <p class="empty-state-message">Add some products to your cart and they will appear here</p>
                <a href="shop-page.php" class="btn btn-primary">Browse Products</a>
            </div>
        <?php else: ?>
            <!-- Cart items table -->
            <div class="cart-table-container">
                <table class="cart-table">
                    <thead>
                        <tr>
                            <th class="product-col">Product</th>
                            <th class="price-col">Price</th>
                            <th class="quantity-col">Quantity</th>
                            <th class="subtotal-col">Subtotal</th>
                            <th class="actions-col"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cartItems as $item): ?>
                            <?php
                            // Parse image URL
                            $imageUrl = '/api/placeholder/80/80'; // Default placeholder
                            if (!empty($item['images'])) {
                                // Check if the images string looks like a JSON array
                                if (substr(trim($item['images']), 0, 1) === '[') {
                                    // It's a JSON array, so decode it
                                    $decodedImages = json_decode($item['images'], true);
                                    if (is_array($decodedImages) && !empty($decodedImages)) {
                                        $imageUrl = $decodedImages[0]; // Use the first image
                                    }
                                } else {
                                    // Legacy format - comma separated string
                                    $imageArray = explode(",", $item['images']);
                                    $imageUrl = trim($imageArray[0]); // Use the first image
                                }
                            }
                            
                            // Calculate subtotal
                            $subtotal = $item['price_at_addition'] * $item['quantity'];
                            ?>
                            <tr class="cart-item" data-item-id="<?php echo $item['cart_item_id']; ?>">
                                <td class="product-col" data-label="Product">
                                    <div class="product-info">
                                        <img src="<?php echo $imageUrl; ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="product-thumbnail">
                                        <div class="product-details">
                                            <h3 class="product-title-cartpage"><?php echo htmlspecialchars($item['name']); ?></h3>
                                            <p class="product-vendor">Sold by: <?php echo htmlspecialchars($item['business_name']); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="price-col" data-label="Price">
                                    <span class="item-price">RM<?php echo number_format($item['price_at_addition'], 2); ?></span>
                                    <?php if (!empty($item['unit'])): ?>
                                        <span class="item-unit">/ <?php echo htmlspecialchars($item['unit']); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="quantity-col" data-label="Quantity">
                                    <div class="quantity-selector">
                                        <button class="quantity-btn decrease-quantity" data-item-id="<?php echo $item['cart_item_id']; ?>">
                                            <i class="fas fa-minus"></i>
                                        </button>
                                        <input type="number" class="quantity-input" value="<?php echo $item['quantity']; ?>" min="1" 
                                               data-item-id="<?php echo $item['cart_item_id']; ?>"
                                               data-price="<?php echo $item['price_at_addition']; ?>">
                                        <button class="quantity-btn increase-quantity" data-item-id="<?php echo $item['cart_item_id']; ?>">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                </td>
                                <td class="subtotal-col" data-label="Subtotal">
                                    <span class="item-subtotal">RM<?php echo number_format($subtotal, 2); ?></span>
                                </td>
                                <td class="actions-col" data-label="Actions">
                                    <button class="remove-item-btn" data-item-id="<?php echo $item['cart_item_id']; ?>">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Cart summary and actions -->
            <div class="cart-summary-container">
                <div class="cart-summary">
                    <div class="summary-row total-row">
                        <div class="summary-label">Total</div>
                        <div class="summary-value cart-total">RM<?php echo number_format($cartTotal, 2); ?></div>
                    </div>
                    <div class="cart-actions">
                        <a href="shop-page.php" class="btn btn-secondary">Continue Shopping</a>
                        <a href="checkout-page.php" class="btn btn-primary">Proceed to Checkout</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Cart update confirmation modal -->
<div id="update-confirmation-modal" class="modal hidden">
    <div class="modal-content">
        <span class="close-modal">&times;</span>
        <h3>Updating Cart</h3>
        <p>Please wait while we update your cart...</p>
        <div class="loader"></div>
    </div>
</div>

<!-- Remove item confirmation modal -->
<div id="remove-confirmation-modal" class="modal hidden">
    <div class="modal-content">
        <span class="close-modal">&times;</span>
        <h3>Remove Item</h3>
        <p>Are you sure you want to remove this item from your cart?</p>
        <div class="modal-buttons">
            <button id="confirm-remove" class="btn btn-danger">Remove</button>
            <button class="btn cancel-remove">Cancel</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize cart functionality
    initializeCart();
});

function initializeCart() {
    // Quantity adjustment handlers
    const decreaseButtons = document.querySelectorAll('.decrease-quantity');
    const increaseButtons = document.querySelectorAll('.increase-quantity');
    const quantityInputs = document.querySelectorAll('.quantity-input');
    const removeButtons = document.querySelectorAll('.remove-item-btn');
    
    // Add event listeners for quantity decrease buttons
    decreaseButtons.forEach(button => {
        button.addEventListener('click', function() {
            const itemId = this.dataset.itemId;
            const input = document.querySelector(`.quantity-input[data-item-id="${itemId}"]`);
            let value = parseInt(input.value);
            
            if (value > 1) {
                value--;
                input.value = value;
                showUpdateIndicator();
                updateCartItem(itemId, value);
                hideUpdateIndicator();
            }
        });
    });
    
    // Add event listeners for quantity increase buttons
    increaseButtons.forEach(button => {
        button.addEventListener('click', function() {
            const itemId = this.dataset.itemId;
            const input = document.querySelector(`.quantity-input[data-item-id="${itemId}"]`);
            let value = parseInt(input.value);
            
            value++;
            input.value = value;
            showUpdateIndicator();
            updateCartItem(itemId, value);
            hideUpdateIndicator();
        });
    });
    
    // Add event listeners for quantity input changes
    quantityInputs.forEach(input => {
        input.addEventListener('change', function() {
            const itemId = this.dataset.itemId;
            let value = parseInt(this.value);
            
            // Ensure value is at least 1
            if (value < 1 || isNaN(value)) {
                value = 1;
                this.value = value;
            }
            
            showUpdateIndicator();
            updateCartItem(itemId, value);
            hideUpdateIndicator();
        });
    });
    
    // Add event listeners for remove buttons
    removeButtons.forEach(button => {
        button.addEventListener('click', function() {
            const itemId = this.dataset.itemId;
            openRemoveConfirmation(itemId);
        });
    });
}

function removeCartItem(itemId) {
    // Show spinner/loading state
    showUpdateIndicator();
    
    // Create form data
    const formData = new FormData();
    formData.append('action', 'remove');
    formData.append('item_id', itemId);
    
    // Make AJAX request
    fetch('components/includes/cart-api.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        hideUpdateIndicator();
        
        if (data.success) {
            // Remove item from DOM
            const itemRow = document.querySelector(`.cart-item[data-item-id="${itemId}"]`);
            if (itemRow) itemRow.remove();
            
            // Update cart total
            const cartTotalElement = document.querySelector('.cart-total');
            if (cartTotalElement) {
                cartTotalElement.textContent = 'RM' + parseFloat(data.cart_total).toFixed(2);
            }
            
            // UPDATE HEADER CART COUNT - Fix for multiple potential cart count elements
            const headerCartCount = document.querySelector('header .cart-count');
            if (headerCartCount) {
                headerCartCount.textContent = data.cart_count;
                console.log("Updated header cart count to:", data.cart_count);
            } else {
                // Try alternative selectors
                const allCartCounts = document.querySelectorAll('.cart-count');
                console.log("Found cart count elements:", allCartCounts.length);
                
                allCartCounts.forEach(element => {
                    element.textContent = data.cart_count;
                });
            }
            
            // If cart is empty, reload page
            if (data.cart_count == 0) {
                location.reload();
                return;
            }
            
            // Show notification
            try {
                if (typeof window.AgriMarketNotification !== 'undefined') {
                    window.AgriMarketNotification.show('Item removed from cart', 'success', 3000);
                } else {
                    console.error("AgriMarketNotification not found!");
                }
            } catch (e) {
                console.error("Error showing notification:", e);
            }
        } else {
            console.error("Error:", data.message);
        }
    })
    .catch(error => {
        hideUpdateIndicator();
        console.error('Error:', error);
    });
}

function updateCartItem(itemId, quantity) {
    // Create form data
    const formData = new FormData();
    formData.append('action', 'update');
    formData.append('item_id', itemId);
    formData.append('quantity', quantity);
    
    // Make AJAX request
    fetch('components/includes/cart-api.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Get price per unit from the price column or data-price attribute
            const priceElement = document.querySelector(`.quantity-input[data-item-id="${itemId}"]`);
            const pricePerUnit = parseFloat(priceElement.dataset.price);
            
            // Calculate and update the subtotal
            const subtotal = pricePerUnit * quantity;
            const subtotalElement = document.querySelector(`.cart-item[data-item-id="${itemId}"] .item-subtotal`);
            if (subtotalElement) {
                subtotalElement.textContent = 'RM' + subtotal.toFixed(2);
            }
            
            // Update the cart total
            const totalElement = document.querySelector('.cart-total');
            if (totalElement) {
                totalElement.textContent = 'RM' + parseFloat(data.cart_total).toFixed(2);
            }
            
            // Update header cart count
            const headerCartCount = document.querySelector('.cart-icon .cart-count');
            if (headerCartCount) {
                headerCartCount.textContent = data.cart_count;
            }
        } else {
            console.error("Error updating cart:", data.message);
            
            // Reset the quantity input to its previous value if error
            if (data.current_quantity) {
                const input = document.querySelector(`.quantity-input[data-item-id="${itemId}"]`);
                if (input) {
                    input.value = data.current_quantity;
                }
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
    });
}

function showUpdateIndicator() {
    const modal = document.getElementById('update-confirmation-modal');
    modal.classList.remove('hidden');
}

function hideUpdateIndicator() {
    const modal = document.getElementById('update-confirmation-modal');
    modal.classList.add('hidden');
}

function openRemoveConfirmation(itemId) {
    const modal = document.getElementById('remove-confirmation-modal');
    modal.classList.remove('hidden');
    
    const confirmButton = document.getElementById('confirm-remove');
    const cancelButton = modal.querySelector('.cancel-remove');
    const closeButton = modal.querySelector('.close-modal');
    
    // Store item ID
    confirmButton.dataset.itemId = itemId;
    
    // Add event listeners
    confirmButton.onclick = function() {
        removeCartItem(this.dataset.itemId);
        modal.classList.add('hidden');
    };
    
    cancelButton.onclick = function() {
        modal.classList.add('hidden');
    };
    
    closeButton.onclick = function() {
        modal.classList.add('hidden');
    };
    
    // Close on click outside
    modal.onclick = function(e) {
        if (e.target === modal) {
            modal.classList.add('hidden');
        }
    };
}
</script>

<?php
// Include footer
include 'components/footer.php';
?>