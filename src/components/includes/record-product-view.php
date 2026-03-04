<?php

require_once 'PDOconn.php';
require_once '../../classes/ProductViewnSearch.php';

// Set headers for AJAX response
header('Content-Type: application/json');

// Get the product ID from the request
$productId = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;

// Validate product ID
if ($productId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
    exit;
}

// Start session if not already started (to get user ID if logged in)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get user ID if logged in
$userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

// Get visitor's IP address
$ipAddress = $_SERVER['REMOTE_ADDR'];

// Initialize ProductView object
$productViewnSearch = new ProductViewnSearch($pdo);

// Record the view
$result = $productViewnSearch->recordView($productId, $userId, $ipAddress);

// Check if this view came from search results
if (isset($_SESSION['from_search']) && $_SESSION['from_search'] && isset($_SESSION['current_search_id'])) {
    // Get the vendor ID for this product
    $vendorId = $productViewnSearch->getProductVendorId($productId);
    
    // Record search result click with vendor ID
    $searchLogId = $_SESSION['current_search_id'];
    $productViewnSearch->recordSearchResultClick($searchLogId, $productId, $vendorId, $userId);
}

// Return response
echo json_encode(['success' => $result]);
?>