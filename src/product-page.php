<?php
require_once 'components/includes/PDOconn.php';
require_once 'classes/Database.php';
require_once 'classes/Product.php';
require_once 'classes/Review.php';
require_once 'classes/Vendor.php';
include 'components/header.php';

// Get product ID from URL
$productId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($productId <= 0) {
    // Redirect to shop page if no valid product ID
    header('Location: shop-page.php');
    exit;
}

// Initialize database and objects
$db = Database::getInstance();
$productManager = new Product($db);
$reviewManager = new Review($db);
$vendorManager = new Vendor($db);

// Get product details
$product = $productManager->getProductDetails($productId);

if (!$product) {
    // Product not found
    header('Location: shop-page.php');
    exit;
}

// Get vendor rating
$vendorRating = $vendorManager->getVendorRating($product['vendor_id']);

// Format price and get image URL (for easier access in template)
$formattedPrice = $productManager->getFormattedPrice($product);
$imageUrl = $productManager->getMainImageUrl($product);

// Get reviews for display
$reviews = $reviewManager->getProductReviews($productId, 10, 0);
$reviewsWithComments = $reviewManager->getReviewsWithComments($reviews);
?>

<div class="container">
    <!-- Breadcrumb -->
    <div class="breadcrumb my-md">
        <a href="home-page.php">Home</a> &gt; 
        <a href="shop-page.php">Shop</a> &gt; 
        <?php if (!empty($product['category_name'])): ?>
        <a href="shop-page.php?category=<?php echo $product['category_id']; ?>"><?php echo htmlspecialchars($product['category_name']); ?></a> &gt; 
        <?php endif; ?>
        <span><?php echo htmlspecialchars($product['name']); ?></span>
    </div>
    
    <!-- Product Detail Container -->
    <div class="product-detail-container">
        <!-- Product Image Section -->
        <div class="product-image-section">
            <img src="<?php echo htmlspecialchars($imageUrl); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
        </div>
        
        <!-- Product Info Section -->
        <div class="product-info-section">
            <h1 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h1>
            
            <!-- Product Rating -->
            <?php if ($product['rating_average'] > 0): ?>
            <div class="product-rating">
                <?php
                $rating = round($product['rating_average'] * 2) / 2; // Round to nearest 0.5
                $fullStars = floor($rating);
                $halfStar = ($rating - $fullStars) >= 0.5;
                $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);
                
                // Display full stars
                for ($i = 0; $i < $fullStars; $i++) {
                    echo '<i class="fas fa-star"></i>';
                }
                
                // Display half star if applicable
                if ($halfStar) {
                    echo '<i class="fas fa-star-half-alt"></i>';
                }
                
                // Display empty stars
                for ($i = 0; $i < $emptyStars; $i++) {
                    echo '<i class="far fa-star"></i>';
                }
                ?>
                <span><?php echo number_format($product['rating_average'], 1); ?> out of 5</span>
                <?php if ($product['rating_count'] > 0): ?>
                <span>(<?php echo $product['rating_count']; ?> reviews)</span>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <!-- Product Category -->
            <?php if (!empty($product['category_name'])): ?>
            <div class="product-category">
                <span class="badge badge-accent"><?php echo htmlspecialchars($product['category_name']); ?></span>
            </div>
            <?php endif; ?>
            
            <!-- Product Price -->
            <div class="product-price">
                <?php echo $formattedPrice; ?> <span class="product-unit">/ <?php echo htmlspecialchars($product['unit']); ?></span>
            </div>
            
            <!-- Quantity Selector -->
            <div class="quantity-selector">
                <button class="quantity-btn decrease-qty">
                    <i class="fas fa-minus"></i>
                </button>
                <input type="text" class="quantity-input" value="1" readonly id="product-quantity">
                <button class="quantity-btn increase-qty">
                    <i class="fas fa-plus"></i>
                </button>
            </div>
            
            <!-- Product Description -->
            <?php if (!empty($product['description'])): ?>
            <div class="product-section">
                <h3 class="product-section-title">Description:</h3>
                <p class="product-description">
                    <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                </p>
            </div>
            <?php endif; ?>
            
            <!-- Additional product details could be added here -->
            
            <!-- Stock Information -->
            <div class="product-section">
                <h3 class="product-section-title">Stock:</h3>
                <p class="product-description">
                    <?php if ($product['quantity_available'] > 0): ?>
                        In stock (<?php echo $product['quantity_available'].' x '.htmlspecialchars($product['unit']); ?> available)
                    <?php else: ?>
                        Out of stock
                    <?php endif; ?>
                </p>
            </div>
            
            <!-- Product Actions -->
            <div class="product-detail-actions">
                <?php if ($product['quantity_available'] > 0 && $product['status'] != 'out_of_stock'): ?>
                    <button class="action-btn buy-now <?php echo (!$isLoggedIn) ? 'auth-required' : ''; ?>" 
                            data-product-id="<?php echo $productId; ?>">
                        <i class="fas fa-bolt"></i> Buy Now
                    </button>
                    <button class="action-btn add-to-cart <?php echo (!$isLoggedIn) ? 'auth-required' : ''; ?>" 
                            data-product-id="<?php echo $productId; ?>"
                            onclick="<?php echo ($isLoggedIn) ? 'event.stopPropagation(); addToCart(' . $productId . ', parseInt(document.getElementById(\'product-quantity\').value))' : 'return checkAuth(event, this)'; ?>">
                        <i class="fas fa-shopping-cart"></i> Add to Cart
                    </button>
                <?php else: ?>
                <button class="action-btn" disabled>
                    Out of Stock
                </button>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Product Sidebar -->
        <div class="product-sidebar">
            <!-- Delivery Info -->
            <div class="sidebar-box">
                <h3 class="sidebar-header">Delivery</h3>
                
                <?php if (isset($_SESSION['user_id'])): ?>
                    <!-- If user is logged in, show their delivery options -->
                    <div class="delivery-item">
                        <div class="delivery-label">
                            <i class="fas fa-map-marker-alt"></i>
                            Delivery Address
                        </div>
                        <a href="userprofile-page.php?section=address-section" class="change-link">Change</a>
                    </div>
                    
                    <div class="delivery-item">
                        <div class="delivery-label">
                            <i class="fas fa-calendar-alt"></i>
                            Estimated Delivery Date
                        </div>
                        <span><?php echo htmlspecialchars($product['delivery_estimate'] ?? 'Within 3 hours'); ?></span>
                    </div>
                    
                    <div class="delivery-item">
                        <div class="delivery-label">
                            <i class="fas fa-money-bill-wave"></i>
                            Payment Method
                        </div>
                        <a href="#" id="payment-change-link" class="change-link">Change</a>
                    </div>
                    
                    <div class="delivery-item">
                        <div class="delivery-label">
                            <i class="fas fa-truck"></i>
                            Delivery Cost
                        </div>
                        <span>RM 5.00</span>
                    </div>
                <?php else: ?>
                    <!-- If user is not logged in, show login prompt -->
                    <p>Please <a href="../login-page.php">log in</a> to view delivery options.</p>
                <?php endif; ?>
            </div>
            
            <!-- Seller Info -->
            <div class="sidebar-box">
                <h3 class="sidebar-header">Seller Shop</h3>
                
                <div class="seller-info">
                    <?php if (!empty($product['business_logo'])): ?>
                    <img src="<?php echo htmlspecialchars($product['business_logo']); ?>" alt="<?php echo htmlspecialchars($product['business_name']); ?>" class="seller-logo">
                    <?php else: ?>
                    <div class="seller-logo">
                        <i class="fas fa-store"></i>
                    </div>
                    <?php endif; ?>
                    
                    <div>
                        <h4><?php echo htmlspecialchars($product['business_name']); ?></h4>
                        <?php if ($vendorRating['vendor_rating'] > 0): ?>
                        <div class="product-rating">
                            <?php
                            $rating = round($vendorRating['vendor_rating'] * 2) / 2;
                            $fullStars = floor($rating);
                            $halfStar = ($rating - $fullStars) >= 0.5;
                            $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);
                            
                            for ($i = 0; $i < $fullStars; $i++) {
                                echo '<i class="fas fa-star"></i>';
                            }
                            
                            if ($halfStar) {
                                echo '<i class="fas fa-star-half-alt"></i>';
                            }
                            
                            for ($i = 0; $i < $emptyStars; $i++) {
                                echo '<i class="far fa-star"></i>';
                            }
                            ?>
                            <span><?php echo number_format($vendorRating['vendor_rating'], 1); ?> (<?php echo $vendorRating['review_count']; ?>)</span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <a href="shop-page.php?vendor=<?php echo $product['vendor_id']; ?>" class="visit-store-btn">
                    Visit Store
                </a>
            </div>
        </div>
        
        <!-- Product Reviews Section - NEW ADDITION -->
        <div class="reviews-section">
            <h2 class="section-title">Customer Reviews</h2>
            
            <!-- Reviews summary -->
            <div class="reviews-summary">
                <div class="rating-summary">
                    <div class="average-rating">
                        <?php if ($product['rating_average'] > 0): ?>
                            <div class="rating-value"><?php echo number_format($product['rating_average'], 1); ?></div>
                            <div class="rating-stars">
                                <?php
                                $rating = round($product['rating_average'] * 2) / 2; // Round to nearest 0.5
                                $fullStars = floor($rating);
                                $halfStar = ($rating - $fullStars) >= 0.5;
                                $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);
                                
                                // Display full stars
                                for ($i = 0; $i < $fullStars; $i++) {
                                    echo '<i class="fas fa-star"></i>';
                                }
                                
                                // Display half star if applicable
                                if ($halfStar) {
                                    echo '<i class="fas fa-star-half-alt"></i>';
                                }
                                
                                // Display empty stars
                                for ($i = 0; $i < $emptyStars; $i++) {
                                    echo '<i class="far fa-star"></i>';
                                }
                                ?>
                            </div>
                            <div class="rating-count"><?php echo $product['rating_count']; ?> reviews</div>
                        <?php else: ?>
                            <div class="rating-empty">No reviews yet</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Reviews list -->
            <div class="reviews-list">
                <?php
                // Fetch reviews for this product
                $reviewsQuery = "
                    SELECT pr.*, u.username, up.first_name, up.last_name, up.profile_image
                    FROM product_reviews pr
                    JOIN users u ON pr.user_id = u.user_id
                    LEFT JOIN user_profiles up ON u.user_id = up.user_id
                    WHERE pr.product_id = ?
                    GROUP BY pr.review_id
                    ORDER BY pr.created_at DESC
                    LIMIT 10";
                        
                $reviewsStmt = $pdo->prepare($reviewsQuery);
                $reviewsStmt->execute([$productId]);
                $reviews = $reviewsStmt->fetchAll(PDO::FETCH_ASSOC);
                
                if (count($reviews) > 0):
                    // Count reviews with actual comments
                    $reviewsWithComments = array_filter($reviews, function($review) {
                        return !empty($review['comment']);
                    });
                    
                    if (count($reviewsWithComments) > 0):
                        foreach ($reviewsWithComments as $review):
                            // Get reviewer name
                            $reviewerName = !empty($review['first_name']) ? 
                                $review['first_name'] . ' ' . substr($review['last_name'], 0, 1) . '.' : 
                                $review['username'];
                            
                            // Format date
                            $reviewDate = date('M d, Y', strtotime($review['created_at']));
                ?>
                    <div class="review-item">
                        <div class="review-header">
                            <div class="reviewer-info">
                                <div class="reviewer-avatar">
                                    <?php if (!empty($review['profile_image'])): ?>
                                        <img src="<?php echo htmlspecialchars($review['profile_image']); ?>" alt="<?php echo htmlspecialchars($reviewerName); ?>">
                                    <?php else: ?>
                                        <i class="fas fa-user-circle"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="reviewer-details">
                                    <div class="reviewer-name"><?php echo htmlspecialchars($reviewerName); ?></div>
                                    <div class="review-date"><?php echo $reviewDate; ?></div>
                                </div>
                            </div>
                            <div class="review-rating">
                                <?php 
                                for ($i = 1; $i <= 5; $i++) {
                                    echo ($i <= $review['rating']) ? 
                                        '<i class="fas fa-star"></i>' : 
                                        '<i class="far fa-star"></i>';
                                }
                                ?>
                            </div>
                        </div>
                        <div class="review-content">
                            <?php echo nl2br(htmlspecialchars($review['comment'])); ?>
                        </div>
                    </div>
                <?php 
                        endforeach;
                    else:
                ?>
                    <div class="no-reviews-message">
                        This product has ratings but no written reviews yet.
                    </div>
                <?php 
                    endif;
                else:
                    if ($product['rating_average'] > 0):
                ?>
                    <div class="no-reviews-message">
                        This product has ratings but no written reviews yet.
                    </div>
                <?php 
                    else:
                ?>
                    <div class="no-reviews-message">
                        This product hasn't been reviewed yet. Be the first to review after purchase!
                    </div>
                <?php 
                    endif;
                endif;
                ?>
            </div>
            
            <?php if (count($reviews) > 0 && $product['rating_count'] > count($reviews)): ?>
                <div class="view-more-reviews">
                    <button class="btn" id="load-more-reviews" data-product="<?php echo $productId; ?>" data-offset="10">
                        Load More Reviews <i class="fas fa-chevron-down"></i>
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    function buyNowAction(event, element) {
        event.preventDefault();
        const productId = element.dataset.productId;
        const quantity = document.querySelector('.quantity-input').value;
        window.location.href = `checkout-page.php?product_id=${productId}&quantity=${quantity}`;
    }
    
    document.addEventListener('DOMContentLoaded', function() {
        // Quantity selector functionality
        const decreaseBtn = document.querySelector('.decrease-qty');
        const increaseBtn = document.querySelector('.increase-qty');
        const quantityInput = document.querySelector('.quantity-input');
        const maxQuantity = <?php echo $product['quantity_available']; ?>;
        
        decreaseBtn.addEventListener('click', function() {
            let currentValue = parseInt(quantityInput.value);
            if (currentValue > 1) {
                quantityInput.value = currentValue - 1;
            }
        });
        
        increaseBtn.addEventListener('click', function() {
            let currentValue = parseInt(quantityInput.value);
            if (currentValue < maxQuantity) {
                quantityInput.value = currentValue + 1;
            }
        });
        
        // Buy now functionality
        const buyNowBtn = document.querySelector('.buy-now');
        if (buyNowBtn) {
            buyNowBtn.addEventListener('click', function(e) {
                // Check if user is logged in
                const isLoggedIn = <?php echo $isLoggedIn ? 'true' : 'false'; ?>;
                
                if (!isLoggedIn) {
                    // IMPORTANT: Prevent both default action and propagation
                    e.preventDefault();
                    e.stopPropagation();
                    
                    // Show login modal
                    const loginModal = document.getElementById('login-prompt-modal');
                    if (loginModal) {
                        loginModal.classList.remove('hidden');
                    }
                    
                    // Explicitly return false to stop further execution
                    return false;
                } else {
                    // User is logged in, proceed with buy now
                    const productId = this.dataset.productId;
                    const quantity = document.querySelector('.quantity-input').value;
                    
                    // Redirect to checkout
                    window.location.href = `checkout-page.php?product_id=${productId}&quantity=${quantity}`;
                }
            });
        }

        const paymentChangeLink = document.getElementById('payment-change-link');
        if (paymentChangeLink) {
            paymentChangeLink.addEventListener('click', function(e) {
                e.preventDefault();
                const productId = <?php echo $productId; ?>;
                const quantity = document.querySelector('.quantity-input').value;
                
                // Redirect to checkout with the current quantity
                window.location.href = `checkout-page.php?product_id=${productId}&quantity=${quantity}`;
            });
        }
        
        // Load more reviews functionality
        const loadMoreBtn = document.getElementById('load-more-reviews');
        if (loadMoreBtn) {
            loadMoreBtn.addEventListener('click', function() {
                const productId = this.dataset.product;
                const offset = this.dataset.offset;
                
                // Show loading indicator
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
                this.disabled = true;
                
                // Fetch more reviews
                fetch(`components/includes/get-more-reviews.php?product_id=${productId}&offset=${offset}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Append reviews to the list
                            const reviewsList = document.querySelector('.reviews-list');
                            reviewsList.innerHTML += data.html;
                            
                            // Update offset for next load
                            this.dataset.offset = parseInt(offset) + data.count;
                            
                            // Hide button if no more reviews
                            if (data.hasMore === false) {
                                this.style.display = 'none';
                            } else {
                                this.innerHTML = 'Load More Reviews <i class="fas fa-chevron-down"></i>';
                                this.disabled = false;
                            }
                        } else {
                            this.innerHTML = 'Error loading reviews. Try again.';
                            this.disabled = false;
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        this.innerHTML = 'Error loading reviews. Try again.';
                        this.disabled = false;
                    });
            });
        }
    });
</script>

<?php
// Include footer
include 'components/footer.php';
?>