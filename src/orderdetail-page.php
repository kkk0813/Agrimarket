<?php
ob_start();
// Include database connection
require_once 'components/includes/PDOconn.php';
include 'components/header.php';
require_once 'classes/Order.php';

// Redirect if not logged in
if (!$isLoggedIn) {
    $_SESSION['errors'] = ['Please log in to view order details'];
    header('Location: login-page.php');
    exit;
}

// Get order ID from URL
$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$userId = $_SESSION['user_id'];

// Create Order object
$order = new Order($pdo, $userId, null, $orderId);
$orderDetails = $order->getOrderDetails();

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $productId = (int)$_POST['product_id'];
    $orderItemId = (int)$_POST['order_item_id'];
    $rating = (int)$_POST['rating'];
    $comment = trim($_POST['comment'] ?? '');
    
    $result = $order->submitReview($productId, $orderItemId, $rating, $comment);
    
    if ($result['success']) {
        $_SESSION['success_message'] = $result['message'];
    } else {
        $_SESSION['errors'] = [$result['message']];
    }
    
    // Fix for headers already sent error - use JavaScript redirect instead
    echo '<script>window.location.href = "orderdetail-page.php?id=' . $orderId . '";</script>';
    exit;
}

// If order not found or doesn't belong to this user
if (!$orderDetails) {
    ?>
    <div class="container">
        <div class="empty-state">
            <div class="empty-state-icon">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <h3 class="empty-state-title">Order not found</h3>
            <p class="empty-state-message">The requested order does not exist or you don't have permission to view it.</p>
            <a href="orderhistory-page.php" class="btn btn-primary mt-md">Back to Orders</a>
        </div>
    </div>
    <?php
    include 'components/footer.php';
    exit;
}

// Get order items
$orderItems = $order->getOrderItems();

// Get payment details
$payment = $order->getPaymentDetails();
?>

<div class="container">
    <div class="order-detail-page">
        <!-- Order Header -->
        <div class="order-detail-header">
            <div class="order-breadcrumb">
                <a href="orderhistory-page.php">My Orders</a>
                <i class="fas fa-chevron-right"></i>
                <span>Order Detail</span>
            </div>
            
            <div class="order-status-banner">
                <div class="order-status-progress">
                    <div class="progress-track">
                        <div class="progress-fill" style="width: <?php echo Order::getProgressWidth($orderDetails['order_status']); ?>%"></div>
                    </div>
                    <div class="progress-steps">
                        <div class="progress-step <?php echo Order::isStepCompleted('pending', $orderDetails['order_status']) ? 'completed' : ''; ?> <?php echo Order::isStepActive('pending', $orderDetails['order_status']) ? 'active' : ''; ?>">
                            <div class="step-icon"><i class="fas fa-clipboard-check"></i></div>
                            <div class="step-label">Pending</div>
                        </div>
                        <div class="progress-step <?php echo Order::isStepCompleted('processing', $orderDetails['order_status']) ? 'completed' : ''; ?> <?php echo Order::isStepActive('processing', $orderDetails['order_status']) ? 'active' : ''; ?>">
                            <div class="step-icon"><i class="fas fa-cog"></i></div>
                            <div class="step-label">Processing</div>
                        </div>
                        <div class="progress-step <?php echo Order::isStepCompleted('shipped', $orderDetails['order_status']) ? 'completed' : ''; ?> <?php echo Order::isStepActive('shipped', $orderDetails['order_status']) ? 'active' : ''; ?>">
                            <div class="step-icon"><i class="fas fa-truck"></i></div>
                            <div class="step-label">Shipped</div>
                        </div>
                        <div class="progress-step <?php echo Order::isStepCompleted('delivered', $orderDetails['order_status']) ? 'completed' : ''; ?> <?php echo Order::isStepActive('delivered', $orderDetails['order_status']) ? 'active' : ''; ?>">
                            <div class="step-icon"><i class="fas fa-box-open"></i></div>
                            <div class="step-label">Delivered</div>
                        </div>
                    </div>
                </div>
                
                <div class="order-status-details">
                    <div class="order-status-section">
                        <h1 class="order-title">Order <span class="order-number">#<?php echo $order->getOrderNumber(); ?></span></h1>
                        <div class="order-metadata">
                            <span class="order-date">Placed on: <?php echo date('F j, Y', strtotime($orderDetails['created_at'])); ?></span>
                            <span class="order-status badge badge-<?php echo Order::getStatusClass($orderDetails['order_status']); ?>">
                                <?php echo Order::formatText(htmlspecialchars($orderDetails['order_status'])); ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="order-actions">
                        <?php if ($orderDetails['order_status'] !== 'canceled'): ?>
                            <button class="btn btn-sm btn-accent" onclick="window.print()">
                                <i class="fas fa-print"></i> Print
                            </button>
                            
                            <?php
                            // Determine if order is cancellable
                            $orderDate = new DateTime($orderDetails['created_at']);
                            $now = new DateTime();
                            $hoursSinceOrder = $now->diff($orderDate)->h + ($now->diff($orderDate)->days * 24);
                            $isCancellable = ($orderDetails['order_status'] == 'pending' || $orderDetails['order_status'] == 'processing') && $hoursSinceOrder < 24;
                            
                            if ($isCancellable): ?>
                                <button id="cancel-order-btn" class="btn btn-sm btn-danger">
                                    <i class="fas fa-times-circle"></i> Cancel Order
                                </button>
                            <?php endif; ?>

                            <?php if ($orderDetails['order_status'] == 'shipped'): ?>
                                <button id="confirm-delivery-btn" class="btn btn-success btn-sm">
                                    <i class="fas fa-box"></i> Receive Delivery
                                </button>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Order Details Section -->
        <div class="order-detail-sections">
            <!-- Order Summary -->
            <div class="order-detail-card">
                <div class="card-header">
                    <h3>Order Summary</h3>
                </div>
                <div class="card-content">
                    <div class="summary-info">
                        <div class="info-group">
                            <div class="info-item">
                                <span class="info-label"><i class="fas fa-credit-card"></i> Payment Method:</span>
                                <span class="info-value">
                                    <?php echo Order::formatText(htmlspecialchars($orderDetails['payment_method'])); ?>
                                </span>
                            </div>
                            <div class="info-item">
                                <span class="info-label"><i class="fas fa-money-check-alt"></i> Payment Status:</span>
                                <span class="info-value <?php echo Order::getColorClass($orderDetails['payment_status']); ?>">
                                    <?php echo Order::formatText(htmlspecialchars($orderDetails['payment_status'])); ?>
                                </span>
                            </div>
                            <?php if ($payment): ?>
                                <div class="info-item">
                                    <span class="info-label">Transaction ID:</span>
                                    <span class="info-value"><?php echo htmlspecialchars($payment['transaction_id'] ?? 'N/A'); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="info-group">
                            <div class="info-item">
                                <span class="info-label"><i class="fas fa-calendar-alt"></i> Order Date:</span>
                                <span class="info-value"><?php echo date('F j, Y', strtotime($orderDetails['created_at'])); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label"><i class="fas fa-truck"></i> Order Status:</span>
                                <span class="info-value <?php echo Order::getColorClass($orderDetails['order_status']); ?>">
                                    <?php echo Order::formatText(htmlspecialchars($orderDetails['order_status'])); ?>
                                </span>
                            </div>
                            <?php if ($orderDetails['order_status'] === 'shipped'): ?>
                                <div class="info-item">
                                    <span class="info-label">Tracking:</span>
                                    <span class="info-value">Track your order</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Shipping & Billing Information -->
            <div class="address-cards">
                <!-- Shipping Address -->
                <div class="order-detail-card">
                    <div class="card-header">
                        <h3>Shipping Address</h3>
                    </div>
                    <div class="card-content">
                        <div class="address-info">
                            <p class="recipient-name"><?php echo htmlspecialchars($orderDetails['shipping_recipient']); ?></p>
                            <p><?php echo htmlspecialchars($orderDetails['shipping_street']); ?></p>
                            <p>
                                <?php echo htmlspecialchars($orderDetails['shipping_city']); ?>, 
                                <?php echo htmlspecialchars($orderDetails['shipping_state']); ?> 
                                <?php echo htmlspecialchars($orderDetails['shipping_postal']); ?>
                            </p>
                            <p><?php echo htmlspecialchars($orderDetails['shipping_country']); ?></p>
                            <p><?php echo htmlspecialchars($orderDetails['shipping_phone']); ?></p>
                        </div>
                    </div>
                </div>
                
                <!-- Billing Address -->
                <div class="order-detail-card">
                    <div class="card-header">
                        <h3>Billing Address</h3>
                    </div>
                    <div class="card-content">
                        <div class="address-info">
                            <p class="recipient-name"><?php echo htmlspecialchars($orderDetails['billing_recipient']); ?></p>
                            <p><?php echo htmlspecialchars($orderDetails['billing_street']); ?></p>
                            <p>
                                <?php echo htmlspecialchars($orderDetails['billing_city']); ?>, 
                                <?php echo htmlspecialchars($orderDetails['billing_state']); ?> 
                                <?php echo htmlspecialchars($orderDetails['billing_postal']); ?>
                            </p>
                            <p><?php echo htmlspecialchars($orderDetails['billing_country']); ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Order Items -->
            <div class="order-detail-card">
                <div class="card-header">
                    <h3>Order Items</h3>
                </div>
                <div class="card-content">
                    <div class="order-items">
                        <?php foreach ($orderItems as $item):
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
                        ?>
                            <div class="order-item">
                                <div class="item-info">
                                    <div class="item-image">
                                        <img src="<?php echo $imageUrl; ?>" alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                                    </div>
                                    <div class="item-details">
                                        <h4 class="item-name"><?php echo htmlspecialchars($item['product_name']); ?></h4>
                                        <p class="item-vendor">Sold by: <?php echo htmlspecialchars($item['vendor_name']); ?></p>
                                        <div class="item-meta">
                                            <span class="item-quantity">Qty: <?php echo htmlspecialchars($item['quantity']); ?></span>
                                            <span class="item-price">RM<?php echo htmlspecialchars(number_format($item['price_at_purchase'], 2)); ?>/<?php echo htmlspecialchars($item['unit']); ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="item-total">
                                    <span class="total-label">Subtotal:</span>
                                    <span class="total-value">RM<?php echo htmlspecialchars(number_format($item['price_at_purchase'] * $item['quantity'], 2)); ?></span>
                                    
                                    <?php if ($orderDetails['order_status'] === 'delivered'): ?>
                                        <?php if ($item['has_review'] == 0): ?>
                                            <button class="btn btn-sm btn-accent mt-sm show-review-form" data-product="<?php echo $item['product_id']; ?>" style="margin-top: -4px;">
                                                Write Review
                                            </button>
                                        <?php else: ?>
                                            <span class="review-submitted" onclick="showExistingReview(<?php echo $item['product_id']; ?>)">
                                                <i class="fas fa-check-circle"></i> Reviewed
                                            </span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if ($orderDetails['order_status'] === 'delivered'): ?>
                                    <!-- Review Form (Hidden by Default) -->
                                    <div class="review-form-container" id="review-form-<?php echo $item['product_id']; ?>">
                                        <h4 class="review-title">Your Review for <?php echo htmlspecialchars($item['product_name']); ?></h4>
                                        <form action="orderdetail-page.php?id=<?php echo $orderId; ?>" method="post" class="review-form">
                                            <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                            <input type="hidden" name="order_item_id" value="<?php echo $item['order_item_id']; ?>">
                                            
                                            <div class="form-group">
                                                <label>Rating:</label>
                                                <div class="star-rating">
                                                    <input type="radio" id="star5-<?php echo $item['product_id']; ?>" name="rating" value="5" required>
                                                    <label for="star5-<?php echo $item['product_id']; ?>"><i class="far fa-star"></i><i class="fas fa-star"></i></label>
                                                    
                                                    <input type="radio" id="star4-<?php echo $item['product_id']; ?>" name="rating" value="4">
                                                    <label for="star4-<?php echo $item['product_id']; ?>"><i class="far fa-star"></i><i class="fas fa-star"></i></label>
                                                    
                                                    <input type="radio" id="star3-<?php echo $item['product_id']; ?>" name="rating" value="3">
                                                    <label for="star3-<?php echo $item['product_id']; ?>"><i class="far fa-star"></i><i class="fas fa-star"></i></label>
                                                    
                                                    <input type="radio" id="star2-<?php echo $item['product_id']; ?>" name="rating" value="2">
                                                    <label for="star2-<?php echo $item['product_id']; ?>"><i class="far fa-star"></i><i class="fas fa-star"></i></label>
                                                    
                                                    <input type="radio" id="star1-<?php echo $item['product_id']; ?>" name="rating" value="1">
                                                    <label for="star1-<?php echo $item['product_id']; ?>"><i class="far fa-star"></i><i class="fas fa-star"></i></label>
                                                </div>
                                            </div>
                                            
                                            <div class="form-group">
                                                <label for="comment-<?php echo $item['product_id']; ?>">Your Review (optional):</label>
                                                <textarea id="comment-<?php echo $item['product_id']; ?>" name="comment" class="form-control" rows="3" placeholder="Share your experience with this product"></textarea>
                                            </div>
                                            
                                            <div class="form-actions">
                                                <button type="button" class="btn btn-sm cancel-review">Cancel</button>
                                                <button type="submit" name="submit_review" class="btn btn-sm btn-primary">Submit Review</button>
                                            </div>
                                        </form>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($item['has_review'] > 0): ?>
                                    <!-- Existing Review Display (Hidden by Default) -->
                                    <div class="existing-review-container" id="existing-review-<?php echo $item['product_id']; ?>">
                                        <div class="existing-review">
                                            <h4>Your Review</h4>
                                            <div class="review-rating">
                                                <?php 
                                                for ($i = 1; $i <= 5; $i++) {
                                                    if ($i <= $item['user_rating']) {
                                                        echo '<i class="fas fa-star"></i>';
                                                    } else {
                                                        echo '<i class="far fa-star"></i>';
                                                    }
                                                }
                                                ?>
                                                <span class="rating-value"><?php echo $item['user_rating']; ?>/5</span>
                                            </div>
                                            <div class="review-text">
                                                <p><?php echo htmlspecialchars($item['user_comment']); ?></p>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-primary edit-review-btn" 
                                                    onclick="editReview(<?php echo $item['product_id']; ?>, <?php echo $item['user_rating']; ?>, '<?php echo addslashes($item['user_comment']); ?>')">
                                                Edit Review
                                            </button>
                                            <button type="button" class="btn btn-sm close-review-btn" onclick="closeExistingReview(<?php echo $item['product_id']; ?>)">
                                                Close
                                            </button>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <!-- Order Total -->
            <div class="order-detail-card">
                <div class="card-header">
                    <h3>Order Total</h3>
                </div>
                <div class="card-content">
                    <div class="order-total">
                        <div class="total-row">
                            <span class="total-label">Subtotal:</span>
                            <span class="total-value">RM<?php echo number_format($orderDetails['total_amount'] - 5.00, 2); ?></span>
                        </div>
                        <div class="total-row">
                            <span class="total-label">Shipping:</span>
                            <span class="total-value">RM5.00</span>
                        </div>
                        <div class="total-row">
                            <span class="total-label">Tax:</span>
                            <span class="total-value">Included</span>
                        </div>
                        <div class="total-row grand-total">
                            <span class="total-label">Grand Total:</span>
                            <span class="total-value">RM<?php echo htmlspecialchars(number_format($orderDetails['total_amount'], 2)); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (isset($isCancellable) && $isCancellable): ?>
<div id="cancel-order-modal" class="modal hidden">
    <div class="modal-content">
        <span class="close-modal">&times;</span>
        <h3>Confirm Order Cancellation</h3>
        <p>Are you sure you want to cancel this order?</p>
        
        <?php if ($orderDetails['payment_status'] == 'paid'): ?>
            <div class="alert alert-info" style="margin-bottom: 15px;">
                <i class="fas fa-info-circle"></i> 
                If you've already paid, a refund will be processed according to our refund policy.
            </div>
        <?php endif; ?>
        
        <p class="text-muted">This action cannot be undone.</p>
        
        <div class="modal-buttons">
            <button type="button" id="confirm-cancel-order" class="btn btn-danger">Yes, Cancel Order</button>
            <button type="button" class="btn btn-secondary cancel-action">No, Keep Order</button>
        </div>
    </div>
</div>
<?php endif; ?>

<style>
    .order-number {
        color: #FF9800;
        font-weight: bold;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Show review form when "Write Review" button is clicked
        const reviewButtons = document.querySelectorAll('.show-review-form');
        reviewButtons.forEach(button => {
            button.addEventListener('click', function() {
                const productId = this.getAttribute('data-product');
                const reviewForm = document.getElementById(`review-form-${productId}`);
                reviewForm.style.display = 'block';
                this.style.display = 'none';
            });
        });
        
        // Hide review form when "Cancel" button is clicked
        const cancelButtons = document.querySelectorAll('.cancel-review');
        cancelButtons.forEach(button => {
            button.addEventListener('click', function() {
                const formContainer = this.closest('.review-form-container');
                const productId = formContainer.id.replace('review-form-', '');
                const showReviewBtn = document.querySelector(`.show-review-form[data-product="${productId}"]`);
                
                formContainer.style.display = 'none';
                showReviewBtn.style.display = 'inline-block';
            });
        });

        // Handle cancel order button click
        const cancelOrderBtn = document.getElementById('cancel-order-btn');
        const cancelOrderModal = document.getElementById('cancel-order-modal');
        const confirmCancelBtn = document.getElementById('confirm-cancel-order');

        if (cancelOrderBtn && cancelOrderModal) {
            const closeModalBtn = cancelOrderModal.querySelector('.close-modal');
            const keepOrderBtn = cancelOrderModal.querySelector('.cancel-action');
            
            // Open modal when cancel button is clicked
            cancelOrderBtn.addEventListener('click', function() {
                cancelOrderModal.classList.remove('hidden');
            });
            
            // Close modal when X is clicked
            if (closeModalBtn) {
                closeModalBtn.addEventListener('click', function() {
                    cancelOrderModal.classList.add('hidden');
                });
            }
            
            // Close modal when "No, Keep Order" is clicked
            if (keepOrderBtn) {
                keepOrderBtn.addEventListener('click', function() {
                    cancelOrderModal.classList.add('hidden');
                });
            }
            
            // Handle order cancellation
            if (confirmCancelBtn) {
                confirmCancelBtn.addEventListener('click', function() {
                    // Send AJAX request to cancel the order
                    fetch('components/includes/cancel-order-ajax.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'order_id=<?php echo $orderId; ?>'
                    })
                    .then(response => response.json())
                    .then(data => {
                        cancelOrderModal.classList.add('hidden');
                        
                        if (data.success) {
                            // Use the AgriMarketNotification system instead of alert
                            if (typeof window.AgriMarketNotification !== 'undefined') {
                                window.AgriMarketNotification.show(data.message, 'success', 3000);
                            } else {
                                // Fallback if notification system is not available
                                alert(data.message);
                            }
                            
                            // Reload the page to show updated order status
                            setTimeout(function() {
                                window.location.reload();
                            }, 3000); // Wait a bit to let the user see the notification
                        } else {
                            // Show error message
                            if (typeof window.AgriMarketNotification !== 'undefined') {
                                window.AgriMarketNotification.show(data.message, 'error', 5000);
                            } else {
                                alert(data.message);
                            }
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        if (typeof window.AgriMarketNotification !== 'undefined') {
                            window.AgriMarketNotification.show('An error occurred while cancelling the order.', 'error', 5000);
                        } else {
                            alert('An error occurred while cancelling the order.');
                        }
                        cancelOrderModal.classList.add('hidden');
                    });
                });
            }
            
            // Close modal when clicking outside
            cancelOrderModal.addEventListener('click', function(e) {
                if (e.target === cancelOrderModal) {
                    cancelOrderModal.classList.add('hidden');
                }
            });
        }

        // Handle confirm delivery button click
        const confirmDeliveryBtn = document.getElementById('confirm-delivery-btn');
        const confirmDeliveryModal = document.getElementById('confirm-delivery-modal');

        if (confirmDeliveryBtn && confirmDeliveryModal) {
            const closeModalBtn = confirmDeliveryModal.querySelector('.close-modal');
            const cancelBtn = confirmDeliveryModal.querySelector('.cancel-action');
            const confirmBtn = document.getElementById('confirm-delivery-action');
            
            // Show modal when confirm delivery button is clicked
            confirmDeliveryBtn.addEventListener('click', function() {
                confirmDeliveryModal.classList.remove('hidden');
            });
            
            // Close modal when X is clicked
            if (closeModalBtn) {
                closeModalBtn.addEventListener('click', function() {
                    confirmDeliveryModal.classList.add('hidden');
                });
            }
            
            // Close modal when "Not Yet" is clicked
            if (cancelBtn) {
                cancelBtn.addEventListener('click', function() {
                    confirmDeliveryModal.classList.add('hidden');
                });
            }
            
            // Handle confirm delivery action
            if (confirmBtn) {
                confirmBtn.addEventListener('click', function() {
                    // Show loading state
                    this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                    this.disabled = true;
                    
                    // Send AJAX request to confirm delivery
                    fetch('components/includes/confirm-delivery-ajax.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'order_id=<?php echo $orderId; ?>'
                    })
                    .then(response => response.json())
                    .then(data => {
                        confirmDeliveryModal.classList.add('hidden');
                        
                        if (data.success) {
                            // Show success message
                            if (typeof window.AgriMarketNotification !== 'undefined') {
                                window.AgriMarketNotification.show(data.message, 'success', 3000);
                            } else {
                                alert(data.message);
                            }
                            
                            // Reload the page to show updated order status
                            setTimeout(function() {
                                window.location.reload();
                            }, 2000);
                        } else {
                            // Show error message
                            if (typeof window.AgriMarketNotification !== 'undefined') {
                                window.AgriMarketNotification.show(data.message, 'error', 5000);
                            } else {
                                alert(data.message);
                            }
                            
                            // Reset button
                            confirmBtn.innerHTML = 'Yes, I\'ve Received My Order';
                            confirmBtn.disabled = false;
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        confirmDeliveryModal.classList.add('hidden');
                        
                        if (typeof window.AgriMarketNotification !== 'undefined') {
                            window.AgriMarketNotification.show('An error occurred while confirming delivery.', 'error', 5000);
                        } else {
                            alert('An error occurred while confirming delivery.');
                        }
                        
                        // Reset button
                        confirmBtn.innerHTML = 'Yes, I\'ve Received My Order';
                        confirmBtn.disabled = false;
                    });
                });
            }
            
            // Close modal when clicking outside
            confirmDeliveryModal.addEventListener('click', function(e) {
                if (e.target === confirmDeliveryModal) {
                    confirmDeliveryModal.classList.add('hidden');
                }
            });
        }
    });
    
    // Function to show existing review
    function showExistingReview(productId) {
        const reviewContainer = document.getElementById(`existing-review-${productId}`);
        reviewContainer.style.display = 'block';
    }
    
    // Function to close existing review display
    function closeExistingReview(productId) {
        const reviewContainer = document.getElementById(`existing-review-${productId}`);
        reviewContainer.style.display = 'none';
    }
    
    // Function to edit an existing review
    function editReview(productId, rating, comment) {
        const reviewForm = document.getElementById(`review-form-${productId}`);
        const existingReview = document.getElementById(`existing-review-${productId}`);
        
        // Set the existing rating
        const ratingInput = document.getElementById(`star${rating}-${productId}`);
        if (ratingInput) {
            ratingInput.checked = true;
        }
        
        // Set the existing comment
        const commentInput = document.getElementById(`comment-${productId}`);
        if (commentInput) {
            commentInput.value = comment;
        }
        
        // Show the edit form and hide the review display
        reviewForm.style.display = 'block';
        existingReview.style.display = 'none';
    }
</script>

<!-- Confirm Delivery Modal -->
<div id="confirm-delivery-modal" class="modal hidden">
    <div class="modal-content">
        <span class="close-modal">&times;</span>
        <h3>Confirm Order Delivery</h3>
        <p>Are you sure you have received this order?</p>
        
        <div class="alert alert-info" style="margin-bottom: 15px;">
            <i class="fas fa-info-circle"></i> 
            Once confirmed, this order will be marked as "Delivered" and cannot be changed.
        </div>
        
        <div class="modal-buttons">
            <button type="button" id="confirm-delivery-action" class="btn btn-success">Yes, I've Received My Order</button>
            <button type="button" class="btn btn-secondary cancel-action">Not Yet</button>
        </div>
    </div>
</div>

<?php
include 'components/footer.php';
?>