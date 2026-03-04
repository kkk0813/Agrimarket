<?php
require_once 'components/includes/PDOconn.php';
include 'components/header.php';
require_once 'classes/Cart.php';
require_once 'classes/Order.php';
require_once 'classes/Address.php';
require_once 'classes/Checkout.php';

// If not logged in, redirect to login page
if (!$isLoggedIn) {
    header("Location: login-page.php?redirect=checkout-page.php");
    exit;
}

$userId = $_SESSION['user_id'];

// Initialize checkout
$checkout = new Checkout($pdo, $userId);

// Process direct buy or cart checkout
if (isset($_GET['product_id']) && isset($_GET['quantity'])) {
    // Direct buy
    $productId = intval($_GET['product_id']);
    $quantity = intval($_GET['quantity']);
    $result = $checkout->setupDirectBuy($productId, $quantity);
    
    if (!$result) {
        // Invalid product, redirect
        header("Location: shop-page.php");
        exit;
    }
} else {
    // Regular cart checkout
    $checkout->setupCartCheckout();
    
    // If cart is empty, redirect
    if (empty($checkout->getCheckoutItems())) {
        header("Location: home-page.php");
        exit;
    }
}

// Get checkout data
$profile = $checkout->getUserProfile();
$addresses = $checkout->getUserAddresses();
$checkoutItems = $checkout->getCheckoutItems();
$itemsByVendor = $checkout->getItemsByVendor();
$subtotal = $checkout->getSubtotal();
$shippingCostPerVendor = $checkout->getShippingCostPerVendor();
$totalShippingCost = $checkout->getTotalShippingCost();
$total = $checkout->getTotal();
$vendorCount = $checkout->getVendorCount();
$itemCount = $checkout->getItemCount();
$paymentMethods = $checkout->getPaymentMethods();
$isDirectBuy = $checkout->isDirectBuy();
?>

<div class="container">
    <h1 class="page-title" style="margin: 30px 0;">Checkout</h1>
    
    <div class="checkout-container">
        <form id="checkout-form" action="components/includes/process-order.php" method="post" novalidate>
            <!-- Left column: Shipping and contact information -->
            <div class="checkout-info">
                <div class="checkout-section">
                    <h2 class="section-title">Contact Information</h2>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="first-name">First Name</label>
                            <input type="text" id="first-name" name="first_name" value="<?php echo htmlspecialchars($profile['first_name']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="last-name">Last Name</label>
                            <input type="text" id="last-name" name="last_name" value="<?php echo htmlspecialchars($profile['last_name']); ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($profile['email']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($profile['phone_number']); ?>" required>
                        </div>
                    </div>
                </div>
                
                <div class="checkout-section">
                    <h2 class="section-title">Shipping Address</h2>
                    
                    <div id="new-address-form">
                        <div class="form-group">
                            <label for="address">Street Address</label>
                            <input type="text" id="address" name="address" value="<?php echo htmlspecialchars($profile['address']); ?>" required>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="city">City</label>
                                <input type="text" id="city" name="city" value="<?php echo htmlspecialchars($profile['city']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="state">State/Province</label>
                                <input type="text" id="state" name="state" value="<?php echo htmlspecialchars($profile['state']); ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="postal-code">Postal/ZIP Code</label>
                                <input type="text" id="postal-code" name="postal_code" value="<?php echo htmlspecialchars($profile['postal_code']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="country">Country</label>
                                <input type="text" id="country" name="country" value="<?php echo htmlspecialchars($profile['country']); ?>" required>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="checkout-section">
                    <h2 class="section-title">Payment Method</h2>
                    
                    <div class="payment-options">
                        <?php foreach ($paymentMethods as $key => $label): ?>
                            <div class="payment-option">
                                <input type="radio" id="payment-<?php echo $key; ?>" name="payment_method" value="<?php echo $key; ?>" <?php echo $key === 'credit_card' ? 'checked' : ''; ?>>
                                <label for="payment-<?php echo $key; ?>">
                                    <i class="payment-icon fas fa-<?php echo Order::getPaymentIcon($key); ?>"></i>
                                    <span><?php echo $label; ?></span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Payment method specific forms -->
                    <div id="payment-details-forms">
                        <!-- Credit Card Form -->
                        <div id="credit-card-form" class="payment-details-form">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="card-number">Card Number</label>
                                    <input type="text" id="card-number" name="card_number">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="card-name">Name on Card</label>
                                    <input type="text" id="card-name" name="card_name">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="card-expiry">Expiry Date</label>
                                    <input type="text" id="card-expiry" name="card_expiry" placeholder="MM/YY">
                                </div>
                                
                                <div class="form-group">
                                    <label for="card-cvv">CVV</label>
                                    <input type="text" id="card-cvv" name="card_cvv" placeholder="CVV">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="cc_confirm" value="1" required>
                                    I authorize AgriMarket to charge my card for the total amount.
                                </label>
                            </div>
                        </div>
                        
                        <!-- Bank Transfer Form -->
                        <div id="bank-transfer-form" class="payment-details-form" style="display:none;">
                            <p>After placing your order, please transfer the total amount to:</p>
                            <div class="bank-details">
                                <p><strong>Bank:</strong> AgriMarket Bank</p>
                                <p><strong>Account Name:</strong> AgriMarket Sdn Bhd</p>
                                <p><strong>Account Number:</strong> 1234-5678-9012</p>
                                <p><strong>Reference:</strong> Your order number (will be provided)</p>
                            </div>
                            <div class="form-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="bt_confirm" value="1" required>
                                    I agree to transfer the payment within 15 minutes of placing this order.
                                </label>
                            </div>
                        </div>
                        
                        <!-- E-Wallet Form -->
                        <div id="e-wallet-form" class="payment-details-form" style="display:none;">
                            <div class="form-group">
                                <label for="wallet-type">Select E-Wallet</label>
                                <select id="wallet-type" name="wallet_type">
                                    <option value="touchngo">Touch 'n Go</option>
                                    <option value="grabpay">GrabPay</option>
                                    <option value="boost">Boost</option>
                                </select>
                            </div>
                            <p>You will be redirected to complete the payment after confirming your order.</p>
                            <div class="form-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="ew_confirm" value="1" required>
                                    I agree to complete the e-wallet payment after order confirmation.
                                </label>
                            </div>
                        </div>
                        
                        <!-- Cash on Delivery Form -->
                        <div id="cash-on-delivery-form" class="payment-details-form" style="display:none;">
                            <p>Please have the exact amount ready when your order is delivered.</p>
                            <div class="form-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="cod_confirm" value="1" required>
                                    I understand that I need to pay the delivery person upon receiving my order.
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Right column: Order summary -->
            <div class="checkout-summary">
                <div class="summary-section">
                    <h2 class="section-title">Order Summary</h2>
                    
                    <!-- Multi-vendor notice -->
                    <?php if (count($itemsByVendor) > 1): ?>
                    <div class="multi-vendor-notice" style="background-color: #e8f5e9; padding: 10px 15px; border-radius: 4px; margin-bottom: 20px; border-left: 4px solid #4CAF50;">
                        <p style="margin: 0; color: #2e7d32; font-size: 0.9rem;"><i class="fas fa-info-circle"></i> Your items will be processed as <?php echo count($itemsByVendor); ?> separate orders, one from each vendor.</p>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Display items grouped by vendor -->
                    <?php foreach ($itemsByVendor as $vendorId => $vendorData): ?>
                        <div class="vendor-section" style="margin-bottom: 20px; padding-bottom: 15px; <?php echo ($vendorId !== array_key_last($itemsByVendor)) ? 'border-bottom: 1px dashed #ddd;' : ''; ?>">
                            <div class="vendor-header" style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                                <h3 style="margin: 0; font-size: 1rem; color: #555;"><?php echo htmlspecialchars($vendorData['vendor_name']); ?></h3>
                                <span style="font-size: 0.9rem; color: #777;"><?php echo count($vendorData['items']); ?> item<?php echo count($vendorData['items']) > 1 ? 's' : ''; ?></span>
                            </div>
                            
                            <div class="vendor-items">
                                <?php foreach ($vendorData['items'] as $item): 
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
                                    
                                    // Calculate item total
                                    $itemTotal = $item['price_at_addition'] * $item['quantity'];
                                ?>
                                    <div class="summary-item">
                                        <div class="item-image">
                                            <img src="<?php echo $imageUrl; ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                        </div>
                                        <div class="item-details">
                                            <h4 class="item-name"><?php echo htmlspecialchars($item['name']); ?></h4>
                                            <div class="item-price-qty">
                                                <span class="item-price">RM<?php echo number_format($item['price_at_addition'], 2); ?></span>
                                                <span class="item-quantity">× <?php echo $item['quantity']; ?></span>
                                            </div>
                                        </div>
                                        <div class="item-total">
                                            RM<?php echo number_format($itemTotal, 2); ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <div class="vendor-subtotal" style="display: flex; justify-content: space-between; margin-top: 10px; font-size: 0.9rem; color: #666;">
                                <span>Subtotal:</span>
                                <span>RM<?php echo number_format($vendorData['subtotal'], 2); ?></span>
                            </div>
                            <div class="vendor-shipping" style="display: flex; justify-content: space-between; margin-top: 5px; font-size: 0.9rem; color: #666;">
                                <span>Shipping:</span>
                                <span>RM<?php echo number_format($shippingCostPerVendor, 2); ?></span>
                            </div>
                            <div class="vendor-total" style="display: flex; justify-content: space-between; margin-top: 8px; font-weight: bold; color: #4CAF50;">
                                <span>Vendor Total:</span>
                                <span>RM<?php echo number_format($vendorData['subtotal'] + $shippingCostPerVendor, 2); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <div class="summary-totals">
                        <div class="summary-row">
                            <span>Subtotal (all vendors)</span>
                            <span>RM<?php echo number_format($subtotal, 2); ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Shipping (<?php echo $vendorCount; ?> vendor<?php echo $vendorCount > 1 ? 's' : ''; ?>)</span>
                            <span>RM<?php echo number_format($totalShippingCost, 2); ?></span>
                        </div>
                        <div class="summary-row total">
                            <span>Grand Total</span>
                            <span>RM<?php echo number_format($total, 2); ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="checkout-actions">
                    <a href="cart-page.php" class="btn btn-secondary">Back</a>
                    <button type="submit" class="btn btn-primary">Place Order<?php echo $vendorCount > 1 ? 's' : ''; ?></button>
                </div>
                
                <!-- Add hidden fields for processing -->
                <input type="hidden" name="subtotal" value="<?php echo $subtotal; ?>">
                <input type="hidden" name="shipping_cost" value="<?php echo $shippingCostPerVendor; ?>">
                <input type="hidden" name="total" value="<?php echo $total; ?>">
                <input type="hidden" name="vendor_count" value="<?php echo $vendorCount; ?>">
                
                <!-- Encode vendor data as JSON for backend processing -->
                <input type="hidden" name="vendors_data" value="<?php echo htmlspecialchars(json_encode($itemsByVendor)); ?>">
                
                <?php if ($isDirectBuy): ?>
                    <input type="hidden" name="product_id" value="<?php echo $checkout->getDirectBuyProductId(); ?>">
                    <input type="hidden" name="quantity" value="<?php echo $checkout->getDirectBuyQuantity(); ?>">
                    <input type="hidden" name="is_direct_buy" value="1">
                <?php else: ?>
                    <input type="hidden" name="is_cart_checkout" value="1">
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log("Checkout script loaded");

    // Store AgriMarketNotification reference early
    var notificationSystem = window.AgriMarketNotification;
    console.log("AgriMarketNotification captured:", !!notificationSystem);
    
    // Create a direct showNotification function that doesn't rely on global state
    function showNotification(message, type = 'error', duration = 5000) {
        console.log("Showing notification:", message, type);
        
        // Try using our captured reference first
        if (notificationSystem && typeof notificationSystem.show === 'function') {
            return notificationSystem.show(message, type, duration);
        }
        
        // Direct popup manipulation as fallback
        const popup = document.getElementById('notification-popup');
        if (!popup) {
            console.error("No notification system available, using alert");
            alert(message);
            return;
        }
        
        const messageEl = popup.querySelector('.popup-message');
        if (messageEl) {
            messageEl.textContent = message;
        }
        
        // Set the appropriate icon based on type
        const iconEl = popup.querySelector('.popup-icon');
        if (iconEl) {
            switch(type) {
                case 'success':
                    iconEl.className = 'fas fa-check-circle popup-icon';
                    break;
                case 'warning':
                    iconEl.className = 'fas fa-exclamation-triangle popup-icon';
                    break;
                case 'info':
                    iconEl.className = 'fas fa-info-circle popup-icon';
                    break;
                case 'error':
                default:
                    iconEl.className = 'fas fa-exclamation-circle popup-icon';
                    break;
            }
        }
        
        // Set class based on type
        popup.className = 'custom-popup ' + type;
        
        // Show the popup
        popup.classList.remove('hidden');
        setTimeout(() => {
            popup.classList.add('visible');
        }, 10);
        
        // Auto-hide after duration
        if (duration > 0) {
            setTimeout(() => {
                popup.classList.remove('visible');
                setTimeout(() => {
                    popup.classList.add('hidden');
                }, 300);
            }, duration);
        }
    }
    
    // Toggle saved address / new address form
    const savedAddressSelect = document.getElementById('saved-address');
    const newAddressForm = document.getElementById('new-address-form');
    
    if (savedAddressSelect) {
        savedAddressSelect.addEventListener('change', function() {
            if (this.value === 'new') {
                newAddressForm.style.display = 'block';
            } else {
                newAddressForm.style.display = 'none';
            }
        });
    }
    
    // Toggle payment method forms
    const paymentOptions = document.querySelectorAll('input[name="payment_method"]');
    const paymentForms = {
        'credit_card': document.getElementById('credit-card-form'),
        'bank_transfer': document.getElementById('bank-transfer-form'),
        'e_wallet': document.getElementById('e-wallet-form'),
        'cash_on_delivery': document.getElementById('cash-on-delivery-form')
    };
    
    // Function to toggle required attribute based on visibility
    function toggleRequiredFields() {
        // First, disable required on all hidden forms
        Object.keys(paymentForms).forEach(paymentType => {
            const form = paymentForms[paymentType];
            if (!form) return;
            
            const requiredInputs = form.querySelectorAll('[required]');
            if (form.style.display === 'none') {
                // Disable required attribute for hidden forms
                requiredInputs.forEach(input => {
                    input.setAttribute('data-required', 'true');
                    input.removeAttribute('required');
                });
            } else {
                // Re-enable required attribute for visible forms
                requiredInputs.forEach(input => {
                    if (input.getAttribute('data-required') === 'true') {
                        input.setAttribute('required', '');
                    }
                });
            }
        });
    }
    
    // Initial setup - hide all payment forms except the first selected one
    let initialPayment = document.querySelector('input[name="payment_method"]:checked');
    if (initialPayment) {
        Object.values(paymentForms).forEach(form => {
            if (form) form.style.display = 'none';
        });
        
        const selectedForm = paymentForms[initialPayment.value];
        if (selectedForm) selectedForm.style.display = 'block';
        
        // Initial required field adjustment
        toggleRequiredFields();
    }
    
    paymentOptions.forEach(option => {
        option.addEventListener('change', function() {
            // Hide all forms
            Object.values(paymentForms).forEach(form => {
                if (form) form.style.display = 'none';
            });
            
            // Show selected form
            const selectedForm = paymentForms[this.value];
            if (selectedForm) selectedForm.style.display = 'block';
            
            // Update required fields
            toggleRequiredFields();
        });
    });
    
    // Form validation
    const checkoutForm = document.getElementById('checkout-form');
    if (checkoutForm) {
        console.log("Found checkout form, attaching submit handler");
        
        checkoutForm.addEventListener('submit', function(e) {
            console.log("Form submission attempted");
            
            // Prevent form submission until validation passes
            e.preventDefault();
            
            let isValid = true;
            let errorMessage = '';
            
            // Validate Contact Information
            const firstName = document.getElementById('first-name').value.trim();
            const lastName = document.getElementById('last-name').value.trim();
            const email = document.getElementById('email').value.trim();
            const phone = document.getElementById('phone').value.trim();
            
            if (!firstName || !lastName || !email || !phone) {
                isValid = false;
                errorMessage = 'Please fill in all contact information fields.';
                console.log("Contact information validation failed");
            }
            
            // Validate Shipping Address
            if (isValid) {
                if (savedAddressSelect && savedAddressSelect.value === 'new' || !savedAddressSelect) {
                    const address = document.getElementById('address').value.trim();
                    const city = document.getElementById('city').value.trim();
                    const postalCode = document.getElementById('postal-code').value.trim();
                    const country = document.getElementById('country').value.trim();
                    
                    if (!address || !city || !postalCode || !country) {
                        isValid = false;
                        errorMessage = 'Please fill in all required address fields.';
                        console.log("Address validation failed");
                    }
                }
            }
            
            // Validate Payment Method
            if (isValid) {
                const paymentMethod = document.querySelector('input[name="payment_method"]:checked');
                if (!paymentMethod) {
                    isValid = false;
                    errorMessage = 'Please select a payment method.';
                    console.log("No payment method selected");
                } else {
                    const selectedPayment = paymentMethod.value;
                    console.log("Selected payment method:", selectedPayment);
                    
                    if (selectedPayment === 'credit_card') {
                        // Validate credit card inputs
                        const cardNumber = document.getElementById('card-number');
                        const cardName = document.getElementById('card-name');
                        const cardExpiry = document.getElementById('card-expiry');
                        const cardCvv = document.getElementById('card-cvv');
                        
                        if (cardNumber && cardName && cardExpiry && cardCvv) {
                            if (!cardNumber.value.trim() || !cardName.value.trim() || 
                                !cardExpiry.value.trim() || !cardCvv.value.trim()) {
                                isValid = false;
                                errorMessage = 'Please fill in all credit card details.';
                                console.log("Credit card validation failed");
                            }
                        }
                        
                        // Only check CC confirmation if it exists in the DOM
                        const ccConfirm = document.querySelector('input[name="cc_confirm"]');
                        if (ccConfirm && !ccConfirm.checked) {
                            isValid = false;
                            errorMessage = 'Please authorize the credit card payment.';
                        }
                    } else if (selectedPayment === 'cash_on_delivery') {
                        // Only check COD confirmation if it exists in the DOM
                        const codConfirm = document.querySelector('input[name="cod_confirm"]');
                        if (codConfirm && !codConfirm.checked) {
                            isValid = false;
                            errorMessage = 'Please confirm the cash on delivery terms.';
                        }
                    } else if (selectedPayment === 'bank_transfer') {
                        // Only check bank transfer confirmation if it exists in the DOM
                        const btConfirm = document.querySelector('input[name="bt_confirm"]');
                        if (btConfirm && !btConfirm.checked) {
                            isValid = false;
                            errorMessage = 'Please confirm the bank transfer agreement.';
                        }
                    } else if (selectedPayment === 'e_wallet') {
                        // Only check e-wallet confirmation if it exists in the DOM
                        const ewConfirm = document.querySelector('input[name="ew_confirm"]');
                        if (ewConfirm && !ewConfirm.checked) {
                            isValid = false;
                            errorMessage = 'Please confirm the e-wallet payment agreement.';
                        }
                    }
                }
            }
            
            // Display error message or submit form
            if (!isValid) {
                console.log("Validation failed:", errorMessage);
                showNotification(errorMessage, 'error', 5000);
            } else {
                console.log("Validation passed, submitting form");
                showNotification('Processing your order...', 'info', 3000);
                setTimeout(() => {
                    checkoutForm.submit();
                }, 500); // Small delay to show the processing message
            }
        });
    } else {
        console.log("Checkout form not found!");
    }
    
    // Test function for notifications (can be removed in production)
    window.testNotification = function(message) {
        showNotification(message || 'Test notification', 'info', 5000);
    };
});
</script>

<?php
// Include footer
include 'components/footer.php';
?>