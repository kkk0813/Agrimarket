<?php
// Include database connection
require_once 'components/includes/PDOconn.php';
require_once 'classes/Database.php';
require_once 'classes/Category.php';
require_once 'classes/Product.php';
include 'components/header.php';

// Initialize database
$db = Database::getInstance();

// Create objects
$categoryManager = new Category($db);
$product = new Product($db);

// Get all categories with product counts
$categories = $categoryManager->getCategoriesWithProductCount();

// Get filter parameters
$filters = [
    'category' => isset($_GET['category']) ? intval($_GET['category']) : 0,
    'search' => isset($_GET['search']) ? trim($_GET['search']) : '',
    'sort' => isset($_GET['sort']) ? $_GET['sort'] : 'newest',
    'min_price' => isset($_GET['min_price']) ? $_GET['min_price'] : '',
    'max_price' => isset($_GET['max_price']) ? $_GET['max_price'] : '',
    'vendor' => isset($_GET['vendor']) ? intval($_GET['vendor']) : 0,
];

$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$perPage = 12;

// Get filtered products with pagination
$result = $product->getFilteredProducts($filters, $page, $perPage);
$products = $result['products'];
$totalProducts = $result['totalProducts'];
$totalPages = $result['totalPages'];

// Record search if search query is not empty
if (!empty($filters['search'])) {
    // Clear any previous search session before setting new ones
    unset($_SESSION['from_search']);
    unset($_SESSION['current_search_id']);

    require_once 'classes/ProductViewnSearch.php';
    $ProductViewnSearch = new ProductViewnSearch($db);
    
    // Remove empty values from filters
    $cleanFilters = array_filter($filters, function($value) {
        return $value !== "" && $value !== 0;
    });
    
    // Record search with all information
    $ProductViewnSearch->recordSearch(
        $filters['search'],
        !empty($cleanFilters) ? $cleanFilters : null,
        $totalProducts,
        $_SESSION['user_id'] ?? null
    );

    $searchId = $ProductViewnSearch->getLastSearchId();
    
    // Store in session for tracking clicks from this search
    $_SESSION['current_search_id'] = $searchId;
    $_SESSION['from_search'] = true;
}

// For backward compatibility, set values that might be expected elsewhere
$selectedCategory = $filters['category'];
$searchQuery = $filters['search'];
$sortOption = $filters['sort'];
?>

<div class="container">
    <div class="shop-container">
        <!-- Shop Sidebar -->
        <aside class="shop-sidebar">
            <div class="sidebar-section" style="margin-bottom: 20px;">
                <h3 class="sidebar-title">Categories</h3>
                <div class="categories-list">
                    <div class="category-item <?php echo $selectedCategory === 0 ? 'active' : ''; ?>">
                        <a href="shop-page.php">All Categories</a>
                    </div>
                    
                    <?php foreach ($categories as $category): ?>
                        <div class="category-item <?php echo $selectedCategory === $category['category_id'] ? 'active' : ''; ?>">
                            <a href="shop-page.php?category=<?php echo $category['category_id']; ?>">
                                <?php echo htmlspecialchars($category['name']); ?>
                            </a>
                            <span class="category-count">(<?php echo $category['product_count']; ?>)</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Price filter section -->
            <div class="sidebar-section">
                <h3 class="sidebar-title">Filter by Price</h3>
                <form class="price-filter" action="shop-page.php" method="GET">
                    <!-- Price filter form content remains the same -->
                    <?php if ($selectedCategory > 0): ?>
                        <input type="hidden" name="category" value="<?php echo $selectedCategory; ?>">
                    <?php endif; ?>
                    <?php if (!empty($searchQuery)): ?>
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($searchQuery); ?>">
                    <?php endif; ?>
                    <div class="price-inputs">
                        <div class="form-group">
                            <label for="min-price">Min (RM)</label>
                            <input type="number" id="min-price" name="min_price" min="0" 
                                value="<?php echo isset($_GET['min_price']) ? floatval($_GET['min_price']) : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label for="max-price">Max (RM)</label>
                            <input type="number" id="max-price" name="max_price" min="0"
                                value="<?php echo isset($_GET['max_price']) ? floatval($_GET['max_price']) : ''; ?>">
                        </div>
                    </div>
                    <div class="filter-buttons">
                        <button type="submit" class="btn btn-primary btn-sm">Apply Filter</button>
                        <a href="<?php echo $selectedCategory > 0 ? 'shop-page.php?category=' . $selectedCategory : 'shop-page.php'; ?>" class="btn btn-sm btn-reset">
                            <i class="fas fa-undo-alt"></i> Reset
                        </a>
                    </div>
                </form>
            </div>
        </aside>

        <!-- Main Product Content -->
        <main class="shop-main">
            <!-- Shop Header -->
            <div class="shop-header">
                <h1 class="shop-title">
                    <?php 
                    // Display search results indicator if search is active
                    if (!empty($searchQuery)) {
                        echo '<div class="search-results-indicator">
                                <p>Search results for: <strong>' . htmlspecialchars($searchQuery) . '</strong></p>
                                <a href="shop-page.php' . 
                                    ($selectedCategory > 0 ? '?category=' . $selectedCategory : '') . 
                                    '" class="clear-search-btn">
                                    <i class="fas fa-times"></i> Clear search
                                </a>
                            </div>';
                    }

                    if (!empty($filters['vendor'])) {
                        try {
                            require_once 'classes/Vendor.php';
                            $vendorManager = new Vendor($db);
                            $vendorInfo = $vendorManager->getVendorDetails($filters['vendor']);
                            
                            if ($vendorInfo) {
                                echo "Products from " . htmlspecialchars($vendorInfo['business_name']);
                            } else {
                                echo "All Products";
                            }
                        } catch (Exception $e) {
                            echo "All Products";
                        }
                    } else if ($selectedCategory > 0) {
                        foreach ($categories as $category) {
                            if ($category['category_id'] == $selectedCategory) {
                                echo htmlspecialchars($category['name']);
                                break;
                            }
                        }
                    } else {
                        echo 'All Products';
                    }
                    ?>
                </h1>
                
                <div class="shop-filters">
                    <div class="product-count">
                        Showing <?php echo count($products); ?> of <?php echo $totalProducts; ?> products
                    </div>
                    
                    <div class="sort-options">
                        <label for="sort">Sort by:</label>
                        <select id="sort" class="sort-select" onchange="location = this.value;">
                            <option value="shop-page.php?<?php echo http_build_query(array_merge($_GET, ['sort' => 'newest', 'page' => 1])); ?>" 
                                    <?php echo $sortOption === 'newest' ? 'selected' : ''; ?>>
                                Newest
                            </option>
                            <option value="shop-page.php?<?php echo http_build_query(array_merge($_GET, ['sort' => 'popular', 'page' => 1])); ?>" 
                                    <?php echo $sortOption === 'popular' ? 'selected' : ''; ?>>
                                Popular
                            </option>
                            <option value="shop-page.php?<?php echo http_build_query(array_merge($_GET, ['sort' => 'price_low', 'page' => 1])); ?>" 
                                    <?php echo $sortOption === 'price_low' ? 'selected' : ''; ?>>
                                Price: Low to High
                            </option>
                            <option value="shop-page.php?<?php echo http_build_query(array_merge($_GET, ['sort' => 'price_high', 'page' => 1])); ?>" 
                                    <?php echo $sortOption === 'price_high' ? 'selected' : ''; ?>>
                                Price: High to Low
                            </option>
                            <option value="shop-page.php?<?php echo http_build_query(array_merge($_GET, ['sort' => 'rating', 'page' => 1])); ?>" 
                                    <?php echo $sortOption === 'rating' ? 'selected' : ''; ?>>
                                Customer Rating
                            </option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Products Grid -->
            <?php if (count($products) > 0): ?>
                <div class="product-grid">
                    <?php foreach ($products as $product): ?>
                        <?php include 'components/productcard.php'; ?>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="shop-page.php?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" class="page-link prev">
                                <i class="fas fa-chevron-left"></i> Previous
                            </a>
                        <?php endif; ?>
                        
                        <div class="page-numbers">
                            <?php
                            $startPage = max(1, $page - 2);
                            $endPage = min($totalPages, $page + 2);
                            
                            if ($startPage > 1) {
                                echo '<a href="shop-page.php?' . http_build_query(array_merge($_GET, ['page' => 1])) . '" class="page-link">1</a>';
                                if ($startPage > 2) {
                                    echo '<span class="page-ellipsis">...</span>';
                                }
                            }
                            
                            for ($i = $startPage; $i <= $endPage; $i++) {
                                $activeClass = ($i === $page) ? 'active' : '';
                                echo '<a href="shop-page.php?' . http_build_query(array_merge($_GET, ['page' => $i])) . '" class="page-link ' . $activeClass . '">' . $i . '</a>';
                            }
                            
                            if ($endPage < $totalPages) {
                                if ($endPage < $totalPages - 1) {
                                    echo '<span class="page-ellipsis">...</span>';
                                }
                                echo '<a href="shop-page.php?' . http_build_query(array_merge($_GET, ['page' => $totalPages])) . '" class="page-link">' . $totalPages . '</a>';
                            }
                            ?>
                        </div>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="shop-page.php?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" class="page-link next">
                                Next <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fas fa-shopping-basket"></i>
                    </div>
                    <h3 class="empty-state-title">No products found</h3>
                    <p class="empty-state-message">Try adjusting your search or filter criteria.</p>
                    <a href="shop-page.php" class="btn btn-primary">View All Products</a>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const priceFilterForm = document.querySelector('.price-filter');
        
        if (priceFilterForm) {
            priceFilterForm.addEventListener('submit', function(e) {
                const minPrice = parseFloat(document.getElementById('min-price').value) || 0;
                const maxPrice = parseFloat(document.getElementById('max-price').value) || 0;
                
                if (maxPrice > 0 && minPrice > maxPrice) {
                    e.preventDefault();
                    AgriMarketNotification.show('Minimum price cannot be greater than maximum price', 'error');
                    return false;
                }
                
                if (minPrice < 0) {
                    e.preventDefault();
                    AgriMarketNotification.show('Price cannot be negative', 'error');
                    return false;
                }
                // If both fields are empty, prevent form submission
                if (minPrice === '' && maxPrice === '') {
                    e.preventDefault();
                }
                return true;
            });
        }
    });
</script>

<?php
// Include footer
include 'components/footer.php';
?>