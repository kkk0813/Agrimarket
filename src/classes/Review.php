<?php
// classes/Review.php
class Review {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    public function getProductReviews($productId, $limit = 10, $offset = 0) {
        // Cast to integers for security
        $limit = (int)$limit;
        $offset = (int)$offset;
        
        $query = "
            SELECT pr.*, u.username, up.first_name, up.last_name, up.profile_image
            FROM product_reviews pr
            JOIN users u ON pr.user_id = u.user_id
            LEFT JOIN user_profiles up ON u.user_id = up.user_id
            WHERE pr.product_id = ?
            GROUP BY pr.review_id
            ORDER BY pr.created_at DESC
            LIMIT " . $limit . " OFFSET " . $offset;
            
        $stmt = $this->db->prepare($query);
        $stmt->execute([$productId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function countProductReviews($productId) {
        $query = "
            SELECT COUNT(*) as total
            FROM product_reviews
            WHERE product_id = ?";
            
        $stmt = $this->db->prepare($query);
        $stmt->execute([$productId]);
        return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    }
    
    public function getReviewsWithComments($reviews) {
        return array_filter($reviews, function($review) {
            return !empty($review['comment']);
        });
    }
    
    public function formatReviewerName($review) {
        return !empty($review['first_name']) ? 
            $review['first_name'] . ' ' . substr($review['last_name'], 0, 1) . '.' : 
            $review['username'];
    }
    
    public function generateReviewsHtml($reviews) {
        $html = '';
        foreach ($reviews as $review) {
            // Skip reviews without comments
            if (empty($review['comment'])) continue;
            
            // Get reviewer name
            $reviewerName = $this->formatReviewerName($review);
            
            // Format date
            $reviewDate = date('M d, Y', strtotime($review['created_at']));
            
            // Build HTML for a single review
            $html .= '
            <div class="review-item">
                <div class="review-header">
                    <div class="reviewer-info">
                        <div class="reviewer-avatar">';
            
            if (!empty($review['profile_image'])) {
                $html .= '<img src="' . htmlspecialchars($review['profile_image']) . '" alt="' . htmlspecialchars($reviewerName) . '">';
            } else {
                $html .= '<i class="fas fa-user-circle"></i>';
            }
            
            $html .= '
                        </div>
                        <div class="reviewer-details">
                            <div class="reviewer-name">' . htmlspecialchars($reviewerName) . '</div>
                            <div class="review-date">' . $reviewDate . '</div>
                        </div>
                    </div>
                    <div class="review-rating">';
            
            for ($i = 1; $i <= 5; $i++) {
                $html .= ($i <= $review['rating']) ? 
                    '<i class="fas fa-star"></i>' : 
                    '<i class="far fa-star"></i>';
            }
            
            $html .= '
                    </div>
                </div>';
            
            if (!empty($review['comment'])) {
                $html .= '
                <div class="review-content">
                    ' . nl2br(htmlspecialchars($review['comment'])) . '
                </div>';
            }
            
            $html .= '
            </div>';
        }
        
        return $html;
    }
}
?>