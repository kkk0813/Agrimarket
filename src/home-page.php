<?php
require_once 'classes/Database.php';
require_once 'classes/Category.php';
require_once 'classes/Product.php';
require_once 'classes/ProductViewnSearch.php';
include 'components/header.php';
include 'components/promotion-banner.php';

// Use Database singleton
$db = Database::getInstance();

// Create Category and Product objects
$categoryManager = new Category($db);
$productManager = new Product($db);

// Fetch categories
$categories = $categoryManager->getAllParentCategories();

// Get active category (default to first category if not specified)
$activeCategoryId = isset($_GET['active_category']) ? intval($_GET['active_category']) : 
                   (count($categories) > 0 ? $categories[0]['category_id'] : 0);

$productView = new ProductViewnSearch($db);
$popularProducts = $productView->getPopularProducts(4, 30); // Get top 4 popular products from last 30 days
?>

<!-- Hero Section -->
<section class="hero">
    <div class="container">
        <div class="hero-content">
            <div class="hero-text">
                <h1>Fresh Agricultural Products Direct From Farmers</h1>
                <p>AgriMarket connects you directly with local farmers for the freshest produce, livestock, and agricultural products with transparent pricing and sustainable practices.</p>
                <a href="shop-page.php" class="btn btn-primary btn-lg" style="color: white;">Shop Now</a>
            </div>
        </div>
    </div>
</section>

<?php include 'components/announcements-display.php'; ?>

<!-- Horizontal Category Tabs -->
<?php if (count($categories) > 0): ?>
<div class="container">
    <div class="category-tabs-container">
        <div class="category-tabs">
            <?php foreach ($categories as $category): ?>
                <a href="javascript:void(0);" 
                   data-category-id="<?php echo $category['category_id']; ?>"
                   class="category-tab <?php echo ($activeCategoryId == $category['category_id']) ? 'active' : ''; ?>">
                    <?php echo htmlspecialchars($category['name']); ?>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="category-scroll-buttons">
            <button class="scroll-btn prev"><i class="fas fa-chevron-left"></i></button>
            <button class="scroll-btn next"><i class="fas fa-chevron-right"></i></button>
        </div>
    </div>
</div>

<!-- Products Grid for Active Category - Content will be loaded via AJAX -->
<section class="section">
    <div class="container">
        <div id="category-content">
            <!-- Initial content will be populated here -->
            <?php 
           // Find active category
            $activeCategory = null;
            foreach ($categories as $category) {
                if ($category['category_id'] == $activeCategoryId) {
                    $activeCategory = $category;
                    break;
                }
            }
            
            if ($activeCategory): 
                // Fetch products for active category using the Product class
                $products = $productManager->getProductsByCategory($activeCategory['category_id']);
                $totalProducts = $productManager->countProductsInCategory($activeCategory['category_id']);
            ?>
                <h2 class="section-title"><?php echo htmlspecialchars($activeCategory['name']); ?></h2>
                
                <div class="product-grid home-product-grid">
                    <?php if (count($products) > 0): ?>
                        <?php foreach ($products as $product): ?>
                            <?php include 'components/productcard.php'; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-products">
                            <p>No products available in this category</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <?php if ($totalProducts > count($products)): ?>
                    <div class="view-all-container">
                        <a href="shop-page.php?category=<?php echo $activeCategory['category_id']; ?>" class="btn btn-accent view-all-btn">
                            View All <?php echo htmlspecialchars($activeCategory['name']); ?> 
                            <span class="view-all-count">(<?php echo $totalProducts; ?>)</span>
                        </a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <!-- Popular Products Section -->
        <section style="margin-top: 50px;">
            <h2 class="section-title">Popular Products</h2>
            <div class="product-grid home-product-grid">
                <?php if (!empty($popularProducts)): ?>
                    <?php foreach ($popularProducts as $product): ?>
                        <?php include 'components/productcard.php'; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No popular products found.</p>
                <?php endif; ?>
            </div>
        </section>
    </div>
</section>

<?php else: ?>
    <div class="container">
        <div class="empty-state">
            <div class="empty-state-icon">
                <i class="fas fa-tags"></i>
            </div>
            <h3 class="empty-state-title">No categories found</h3>
            <p class="empty-state-message">Categories will appear here once they are added.</p>
        </div>
    </div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Tab scrolling functionality
    const tabsContainer = document.querySelector('.category-tabs');
    const prevBtn = document.querySelector('.scroll-btn.prev');
    const nextBtn = document.querySelector('.scroll-btn.next');
    
    if (tabsContainer && prevBtn && nextBtn) {
        // Scroll category tabs left
        prevBtn.addEventListener('click', function() {
        tabsContainer.scrollBy({ left: -300, behavior: 'smooth' });
        });
        
        // Scroll category tabs right
        nextBtn.addEventListener('click', function() {
        tabsContainer.scrollBy({ left: 300, behavior: 'smooth' });
        });
        
        // Show/hide scroll buttons based on scroll position
        function updateScrollButtons() {
        const isScrollable = tabsContainer.scrollWidth > tabsContainer.clientWidth;
        
        if (!isScrollable) {
            prevBtn.style.display = 'none';
            nextBtn.style.display = 'none';
            return;
        } else {
            prevBtn.style.display = 'flex';
            nextBtn.style.display = 'flex';
        }
        
        const isAtStart = tabsContainer.scrollLeft <= 10;
        const isAtEnd = tabsContainer.scrollLeft >= tabsContainer.scrollWidth - tabsContainer.clientWidth - 10;
        
        prevBtn.style.opacity = isAtStart ? '0.5' : '1';
        prevBtn.style.cursor = isAtStart ? 'default' : 'pointer';
        
        nextBtn.style.opacity = isAtEnd ? '0.5' : '1';
        nextBtn.style.cursor = isAtEnd ? 'default' : 'pointer';
        }
        
        // Run on page load
        updateScrollButtons();
        
        // Update when scrolling or resizing
        tabsContainer.addEventListener('scroll', updateScrollButtons);
        window.addEventListener('resize', updateScrollButtons);
    }
    
    // AJAX category switching
    const categoryTabs = document.querySelectorAll('.category-tab');
    const categoryContent = document.getElementById('category-content');
    
    // Loading indicator
    const loadingIndicator = document.createElement('div');
    loadingIndicator.className = 'loading-indicator';
    loadingIndicator.innerHTML = '<div class="spinner"></div><p>Loading products...</p>';
    
    categoryTabs.forEach(tab => {
        tab.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Update active tab styling
            categoryTabs.forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            
            const categoryId = this.getAttribute('data-category-id');
            
            // Show loading indicator
            categoryContent.innerHTML = '';
            categoryContent.appendChild(loadingIndicator);
            
            // Update URL without refreshing the page
            const url = new URL(window.location);
            url.searchParams.set('active_category', categoryId);
            window.history.pushState({}, '', url);
            
            // Fetch category products via AJAX
            fetch(`components/includes/get-category-products.php?category_id=${categoryId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        throw new Error(data.error);
                    }
                    
                    // Build new content HTML
                    let html = `<h2 class="section-title">${data.category.name}</h2>
                                <div class="product-grid home-product-grid">`;
                    
                    if (data.products && data.products.length > 0) {
                        // We need to manually build product cards since we can't include PHP files via AJAX
                        data.products.forEach(product => {
                            html += buildProductCard(product);
                        });
                    } else {
                        html += `<div class="empty-products">
                                    <p>No products available in this category</p>
                                </div>`;
                    }
                    
                    html += `</div>`;
                    
                    if (data.totalProducts > data.products.length) {
                        html += `<div class="view-all-container">
                                    <a href="shop-page.php?category=${data.category.category_id}" class="btn btn-accent view-all-btn">
                                        View All ${data.category.name} 
                                        <span class="view-all-count">(${data.totalProducts})</span>
                                    </a>
                                </div>`;
                    }
                    
                    // Update the content
                    categoryContent.innerHTML = html;
                    
                    // Initialize add to cart buttons
                    initAddToCartButtons();
                })
                .catch(error => {
                    categoryContent.innerHTML = `
                        <div class="error-message">
                            <p>Error loading products: ${error.message}</p>
                        </div>
                    `;
                });
        });
    });
    
    // Helper function to build product card HTML
    function buildProductCard(product) {
        const imageUrl = product.images || '/api/placeholder/300/225';
        const formattedPrice = `RM${parseFloat(product.base_price).toFixed(2)}`;
        const unitText = product.unit ? `<span class="product-unit">/ ${product.unit}</span>` : '';
        const ratingAvg = parseFloat(product.rating_average).toFixed(1);
        const ratingCount = parseInt(product.rating_count);
        
        // Check if product is featured or new
        let statusBadge = '';
        if (product.featured == 1) {
            statusBadge = '<div class="product-badge badge badge-primary">Featured</div>';
        } else if (product.status === 'out_of_stock') {
            statusBadge = '<div class="product-badge badge status-outofstock">Out of Stock</div>';
        } else {
            // Check if product is new (less than 30 days old)
            const createdDate = new Date(product.created_at);
            const thirtyDaysAgo = new Date();
            thirtyDaysAgo.setDate(thirtyDaysAgo.getDate() - 30);
            
            if (createdDate > thirtyDaysAgo) {
                statusBadge = '<div class="product-badge badge badge-new">New</div>';
            }
        }
        
        return `
            <div class="product-card card" data-product-id="${product.product_id}" onclick="window.location.href='product-page.php?id=${product.product_id}'">
                <div class="product-image-container">
                    <img src="${imageUrl}" alt="${product.name}" class="product-image">
                    ${statusBadge}
                </div>
                <div class="product-content">
                    ${product.business_name ? `<div class="product-vendor">${product.business_name}</div>` : ''}
                    <h3 class="product-title-card">${product.name}</h3>
                    <div class="product-category">
                        ${product.category_name ? `<span class="badge badge-accent">${product.category_name}</span>` : ''}
                        ${ratingAvg > 0 ? `
                            <div class="product-rating">
                                <i class="fas fa-star"></i>
                                <span>${ratingAvg}</span>
                                ${ratingCount > 0 ? `<span class="product-rating-count">(${ratingCount})</span>` : ''}
                            </div>
                        ` : ''}
                    </div>
                    <p class="product-description">${product.description || ''}</p>
                    <div class="product-price">${formattedPrice} ${unitText}</div>
                    <div class="product-actions">
                        ${product.status !== 'out_of_stock' && product.quantity_available > 0 ? `
                            <button class="btn btn-primary btn-sm btn-icon add-to-cart ${!<?php echo $isLoggedIn ? 'true' : 'false'; ?> ? 'auth-required' : ''}" 
                                data-product-id="${product.product_id}"
                                ${<?php echo $isLoggedIn ? 'true' : 'false'; ?> ? 'onclick="addToCart(' + product.product_id + ')"' : ''}>
                                <i class="fas fa-shopping-cart"></i> Add to Cart
                            </button>
                        ` : `
                            <button class="btn btn-sm" disabled>Out of Stock</button>
                        `}
                    </div>
                </div>
            </div>
        `;
    }
    
    // Initialize Add to Cart buttons after AJAX loads
    function initAddToCartButtons() {
        // If cart.js has an initialization function, call it here
        if (typeof initializeCartButtons === 'function') {
            initializeCartButtons();
        }
        
        // Or manually attach event listeners if needed
        document.querySelectorAll('.add-to-cart:not(.auth-required)').forEach(button => {
            button.addEventListener('click', function(e) {
                e.stopPropagation(); // Prevent card click
                const productId = this.getAttribute('data-product-id');
                if (productId && typeof addToCart === 'function') {
                    addToCart(productId);
                }
            });
        });
    }
});
</script>

<?php
// Include footer
include 'components/footer.php';
?>