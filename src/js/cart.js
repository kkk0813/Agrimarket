/**
 * AgriMarket Cart Functionality
 */

/**
 * Add a product to the cart
 * @param {number} productId - The ID of the product to add
 * @param {number} quantity - The quantity to add (default: 1)
 */
function addToCart(productId, quantity = 1) {
    // Prevent adding if quantity is invalid
    if (quantity < 1 || isNaN(quantity)) {
        AgriMarketNotification.show('Please enter a valid quantity', 'error');
        return;
    }
    
    // Show loading feedback on the button if possible
    const addButton = document.querySelector(`.add-to-cart[data-product-id="${productId}"]`);
    if (addButton) {
        const originalText = addButton.innerHTML;
        addButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
        addButton.disabled = true;
    }
    
    // Send AJAX request to add the product
    fetch('components/includes/cart-api.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=add&product_id=${productId}&quantity=${quantity}`
    })
    .then(response => response.json())
    .then(data => {
        // Reset button state if exists
        if (addButton) {
            addButton.innerHTML = '<i class="fas fa-shopping-cart"></i> Add to Cart';
            addButton.disabled = false;
        }
        
        if (data.success) {
            // Show success notification
            AgriMarketNotification.show(data.message, 'success');
            
            // Update cart count in header
            updateCartCount(data.cart_count);
            
            // Optional: Add animation to the cart icon
            animateCartIcon();
        } else {
            // Show error notification
            AgriMarketNotification.show(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        AgriMarketNotification.show('An error occurred. Please try again.', 'error');
        
        // Reset button state if exists
        if (addButton) {
            addButton.innerHTML = '<i class="fas fa-shopping-cart"></i> Add to Cart';
            addButton.disabled = false;
        }
    });
}

/**
 * Update the quantity of an item in the cart
 * @param {number} itemId - The ID of the cart item
 * @param {number} quantity - The new quantity
 * @returns {Promise} - A promise that resolves with the API response
 */
function updateCartItem(itemId, quantity) {
    // Send AJAX request to update cart
    return fetch('components/includes/cart-api.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=update&item_id=${itemId}&quantity=${quantity}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update cart total
            updateCartTotal(data.cart_total);
            // Update cart count in header
            updateCartCount(data.cart_count);
        } else {
            // Show error
            AgriMarketNotification.show(data.message || 'Failed to update cart', 'error');
            // Reset to previous value if error
            const input = document.querySelector(`.quantity-input[data-item-id="${itemId}"]`);
            if (input && data.current_quantity) {
                input.value = data.current_quantity;
            }
        }
        return data;
    })
    .catch(error => {
        AgriMarketNotification.show('An error occurred. Please try again.', 'error');
        console.error('Error:', error);
        throw error; // Re-throw so calling code can catch it
    });
}

/**
 * Remove an item from the cart
 * @param {number} itemId - The ID of the cart item to remove
 */
function removeCartItem(itemId) {
    // Send AJAX request to remove item
    fetch('components/includes/cart-api.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=remove&item_id=${itemId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Remove the item from the DOM
            const itemRow = document.querySelector(`.cart-item[data-item-id="${itemId}"]`);
            if (itemRow) {
                itemRow.remove();
            }
            
            // Update cart total
            updateCartTotal(data.cart_total);
            // Update cart count in header
            updateCartCount(data.cart_count);
            
            // If cart is empty now, refresh page to show empty state
            if (data.cart_count === 0) {
                window.location.reload();
            }
            
            // Show success notification
            AgriMarketNotification.show('Item removed from cart', 'success');
        } else {
            // Show error
            AgriMarketNotification.show(data.message || 'Failed to remove item', 'error');
        }
    })
    .catch(error => {
        AgriMarketNotification.show('An error occurred. Please try again.', 'error');
        console.error('Error:', error);
    });
}

/**
 * Update the cart count displayed in the header
 * @param {number} count - The new cart count
 */
function updateCartCount(count) {
    const cartCountElement = document.querySelector('.cart-count');
    if (cartCountElement) {
        cartCountElement.textContent = count;
        
        // Optional: Highlight the updated count
        cartCountElement.classList.add('updated');
        setTimeout(() => {
            cartCountElement.classList.remove('updated');
        }, 1000);
    }
}

/**
 * Update the cart total price displayed on the cart page
 * @param {number} total - The new cart total
 */
function updateCartTotal(total) {
    const cartTotalElement = document.querySelector('.cart-total');
    if (cartTotalElement) {
        cartTotalElement.textContent = `RM${parseFloat(total).toFixed(2)}`;
    }
}

/**
 * Animate the cart icon to provide visual feedback
 */
function animateCartIcon() {
    const cartIcon = document.querySelector('.cart-icon');
    if (cartIcon) {
        cartIcon.classList.add('bounce');
        setTimeout(() => {
            cartIcon.classList.remove('bounce');
        }, 1000);
    }
}

// Add default event listeners when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    // FIXED: Only add event listeners to buttons WITHOUT onclick attributes
    // This prevents double-firing of add-to-cart events
    const addButtons = document.querySelectorAll('.add-to-cart:not(.auth-required)');
    
    addButtons.forEach(button => {
        // Skip buttons that already have onclick handlers
        if (button.hasAttribute('onclick')) {
            return;
        }
        
        button.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            const productId = this.dataset.productId;
            addToCart(productId);
        });
    });
});