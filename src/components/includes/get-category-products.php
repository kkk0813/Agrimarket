<?php
$projectRoot = dirname(dirname(dirname(__FILE__)));

require_once $projectRoot . '/classes/Database.php';
require_once $projectRoot . '/classes/Category.php';
require_once $projectRoot . '/classes/Product.php';

// Get category ID from request
$categoryId = isset($_GET['category_id']) ? intval($_GET['category_id']) : 0;

if ($categoryId <= 0) {
    echo json_encode(['error' => 'Invalid category ID']);
    exit;
}

try {
    // Use our Database class
    $db = Database::getInstance();
    
    // Use our Category and Product classes
    $categoryManager = new Category($db);
    $productManager = new Product($db);
    
    // Fetch category info
    $category = $categoryManager->getCategory($categoryId);
    
    if (!$category) {
        echo json_encode(['error' => 'Category not found']);
        exit;
    }
    
    // Fetch products for category
    $products = $productManager->getProductsByCategory($categoryId);
    
    // Get total product count
    $totalProducts = $productManager->countProductsInCategory($categoryId);
    
    // Return data as JSON
    echo json_encode([
        'category' => $category,
        'products' => $products,
        'totalProducts' => $totalProducts
    ]);
    
} catch (Exception $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>