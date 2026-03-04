<?php
// components/includes/get-more-reviews.php
require_once '../../classes/Database.php';
require_once '../../classes/Review.php';

// Default response
$response = [
    'success' => false,
    'html' => '',
    'count' => 0,
    'hasMore' => false
];

// Check if product ID and offset are provided
if (isset($_GET['product_id']) && isset($_GET['offset'])) {
    $productId = intval($_GET['product_id']);
    $offset = intval($_GET['offset']);
    $limit = 5; // Number of reviews to load each time
    
    try {
        // Get database connection
        $db = Database::getInstance();
        
        // Create review manager
        $reviewManager = new Review($db);
        
        // Fetch more reviews
        $reviews = $reviewManager->getProductReviews($productId, $limit, $offset);
        
        // Count total reviews
        $totalCount = $reviewManager->countProductReviews($productId);
        
        // Get only reviews with comments
        $reviewsWithComments = $reviewManager->getReviewsWithComments($reviews);
        
        // Generate HTML
        $html = $reviewManager->generateReviewsHtml($reviewsWithComments);
        
        // Update response
        $response = [
            'success' => true,
            'html' => $html,
            'count' => count($reviewsWithComments),
            'hasMore' => ($offset + $limit < $totalCount)
        ];
    } catch (Exception $e) {
        // Keep default failure response
        error_log('Error fetching more reviews: ' . $e->getMessage());
    }
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response);
?>