<?php
// Make sure $isLoggedIn is defined
$isLoggedIn = isset($_SESSION['user_id']);

// Set default values in case any product data is missing
$productId = isset($product['product_id']) ? $product['product_id'] : '';
$name = isset($product['name']) ? htmlspecialchars($product['name']) : 'Unnamed Product';
$vendorName = isset($product['business_name']) ? htmlspecialchars($product['business_name']) : '';
$description = isset($product['description']) ? htmlspecialchars($product['description']) : '';
$price = isset($product['base_price']) ? $product['base_price'] : 0;
$unit = isset($product['unit']) ? htmlspecialchars($product['unit']) : '';
$categoryName = isset($product['category_name']) ? htmlspecialchars($product['category_name']) : '';
$images = isset($product['images']) ? $product['images'] : '';
$featured = isset($product['featured']) && $product['featured'] == 1;
$status = isset($product['status']) ? strtolower($product['status']) : 'available';
$ratingAvg = isset($product['rating_average']) ? $product['rating_average'] : 0;
$ratingCount = isset($product['rating_count']) ? $product['rating_count'] : 0;
$quantityAvailable = isset($product['quantity_available']) ? $product['quantity_available'] : 0;

// Parse image URL
$imageUrl = '/api/placeholder/300/225'; // Default placeholder
if (!empty($images)) {
    // Check if the images string looks like a JSON array
    if (substr(trim($images), 0, 1) === '[') {
        // It's a JSON array, so decode it
        $decodedImages = json_decode($images, true);
        if (is_array($decodedImages) && !empty($decodedImages)) {
            $imageUrl = $decodedImages[0]; // Use the first image
        }
    } else {
        // Legacy format - comma separated string
        $imageArray = explode(",", $images);
        $imageUrl = trim($imageArray[0]); // Use the first image
    }
}

// Determine product status badge
$statusBadge = '';
if ($featured) {
    $statusBadge = '<div class="product-badge badge badge-primary">Featured</div>';
} elseif ($status == 'out_of_stock') {
    $statusBadge = '<div class="product-badge badge status-outofstock">Out of Stock</div>';
} elseif (strtotime($product['created_at'] ?? '') > strtotime('-30 days')) {
    $statusBadge = '<div class="product-badge badge badge-new">New</div>';
}

// Format price
$formattedPrice = 'RM' . number_format($price, 2);

// Add "per unit" text if unit is provided
$unitText = !empty($unit) ? '<span class="product-unit">/ ' . $unit . '</span>' : '';
?>

<div class="product-card card" data-product-id="<?php echo $productId; ?>" onclick="trackProductView(<?php echo $productId; ?>)">
    <div class="product-image-container">
        <img src="<?php echo $imageUrl; ?>" alt="<?php echo $name; ?>" class="product-image">
        <?php echo $statusBadge; ?>
    </div>
    <div class="product-content">
        <?php if (!empty($vendorName)): ?>
        <div class="product-vendor"><?php echo $vendorName; ?></div>
        <?php endif; ?>
        
        <h3 class="product-title-card"><?php echo $name; ?></h3>
        
        <div class="product-category">
            <?php if (!empty($categoryName)): ?>
            <span class="badge badge-accent"><?php echo $categoryName; ?></span>
            <?php endif; ?>
            
            <?php if ($ratingAvg > 0): ?>
            <div class="product-rating">
                <i class="fas fa-star"></i>
                <span><?php echo number_format($ratingAvg, 1); ?></span>
                <?php if ($ratingCount > 0): ?>
                <span class="product-rating-count">(<?php echo $ratingCount; ?>)</span>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        
        <p class="product-description" title="<?php echo $description; ?>"><?php echo $description; ?></p>
        
        <div class="product-meta">
            <div class="product-price"><?php echo $formattedPrice; ?> <?php echo $unitText; ?></div>
            
            <?php if ($status != 'out_of_stock' && $quantityAvailable > 0): ?>
            <div class="product-actions">
                <button class="btn btn-primary btn-sm btn-icon add-to-cart <?php echo (!$isLoggedIn) ? 'auth-required' : ''; ?>" data-product-id="<?php echo $productId; ?>"
                    <?php if ($isLoggedIn): ?>
                        onclick="addToCart(<?php echo $productId; ?>); event.stopPropagation();"
                    <?php endif; ?>
                    >
                    <i class="fas fa-shopping-cart"></i> Add to Cart
                </button>
            </div>
            <?php else: ?>
            <div class="product-actions">
                <button class="btn btn-sm" disabled>Out of Stock</button>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Function to track product view and then navigate to product page
function trackProductView(productId) {
    // Make AJAX call to record the view
    const formData = new FormData();
    formData.append('product_id', productId);
    
    fetch('components/includes/record-product-view.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        // Navigate to product page after tracking (or even if tracking fails)
        window.location.href = 'product-page.php?id=' + productId;
    })
    .catch(error => {
        // Still navigate to product page even if there's an error
        window.location.href = 'product-page.php?id=' + productId;
    });
    
    // Prevent default onclick behavior
    return false;
}
</script>