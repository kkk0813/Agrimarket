<?php
// components/includes/record-search.php
require_once 'PDOconn.php';
require_once '../../classes/ProductViewnSearch.php';

// Set headers for AJAX response
header('Content-Type: application/json');

// Get search query from the request
$searchQuery = isset($_POST['search_query']) ? trim($_POST['search_query']) : '';

// Validate search query
if (empty($searchQuery)) {
    echo json_encode(['success' => false, 'message' => 'Empty search query']);
    exit;
}

// Get filters if they exist
$filters = isset($_POST['filters']) ? $_POST['filters'] : null;

// Get results count if available
$resultsCount = isset($_POST['results_count']) ? intval($_POST['results_count']) : null;

// Start session if not already started (to get user ID if logged in)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get user ID if logged in
$userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

// Initialize ProductViewnSearch object
$ProductViewnSearch = new ProductViewnSearch($pdo);

// Record the search
$result = $ProductViewnSearch->recordSearch($searchQuery, $filters, $resultsCount, $userId);

// Return response
echo json_encode(['success' => $result]);
?>