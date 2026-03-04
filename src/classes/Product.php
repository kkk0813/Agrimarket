<?php
// classes/Product.php
class Product {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    public function getProduct($productId) {
        $query = "
            SELECT p.*, pc.name as category_name, v.business_name,
                COALESCE(AVG(pr.rating), 0) as rating_average,
                COUNT(pr.review_id) as rating_count
            FROM products p
            LEFT JOIN product_categories pc ON p.category_id = pc.category_id
            LEFT JOIN vendors v ON p.vendor_id = v.vendor_id
            LEFT JOIN product_reviews pr ON p.product_id = pr.product_id
            WHERE p.product_id = ?
            GROUP BY p.product_id";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([$productId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getProductsByCategory($categoryId, $limit = 8) {
        // Cast to integers for security
        $limit = (int)$limit; 
        
        $query = "
            SELECT p.*, pc.name as category_name, v.business_name,
                COALESCE(AVG(pr.rating), 0) as rating_average,
                COUNT(pr.review_id) as rating_count
            FROM products p
            LEFT JOIN product_categories pc ON p.category_id = pc.category_id
            LEFT JOIN vendors v ON p.vendor_id = v.vendor_id
            LEFT JOIN product_reviews pr ON p.product_id = pr.product_id
            WHERE p.category_id = ? AND p.status = 'available'
            GROUP BY p.product_id
            ORDER BY p.created_at DESC
            LIMIT " . $limit;
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([$categoryId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function countProductsInCategory($categoryId) {
        $query = "
            SELECT COUNT(p.product_id) as total
            FROM products p
            WHERE p.category_id = ? AND p.status = 'available'";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([$categoryId]);
        return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    }

    public function getProductDetails($productId) {
        $query = "
            SELECT p.*, pc.name as category_name, v.vendor_id, v.business_name, v.business_logo
            FROM products p
            LEFT JOIN product_categories pc ON p.category_id = pc.category_id
            LEFT JOIN vendors v ON p.vendor_id = v.vendor_id
            WHERE p.product_id = ?";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([$productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($product) {
            // Get ratings separately
            $ratingsQuery = "
                SELECT 
                    COALESCE(AVG(rating), 0) as rating_average,
                    COUNT(review_id) as rating_count
                FROM product_reviews
                WHERE product_id = ?";
            
            $ratingsStmt = $this->db->prepare($ratingsQuery);
            $ratingsStmt->execute([$productId]);
            $ratings = $ratingsStmt->fetch(PDO::FETCH_ASSOC);
            
            // Merge ratings into product data
            $product['rating_average'] = $ratings['rating_average'];
            $product['rating_count'] = $ratings['rating_count'];
        }
        
        return $product;
    }
    
    public function getFormattedPrice($product) {
        return 'RM' . number_format($product['base_price'], 2);
    }
    
    public function getMainImageUrl($product) {
        $imageUrl = '/api/placeholder/300/225'; // Default placeholder
        if (!empty($product['images'])) {
            // Check if the images string looks like a JSON array
            if (substr(trim($product['images']), 0, 1) === '[') {
                // It's a JSON array, so decode it
                $decodedImages = json_decode($product['images'], true);
                if (is_array($decodedImages) && !empty($decodedImages)) {
                    $imageUrl = $decodedImages[0]; // Use the first image
                }
            } else {
                // Legacy format - comma separated string
                $imageArray = explode(",", $product['images']);
                $imageUrl = trim($imageArray[0]); // Use the first image
            }
        }
        return $imageUrl;
    }
    
    public function generateRatingStars($rating) {
        $html = '';
        
        $rating = round($rating * 2) / 2; // Round to nearest 0.5
        $fullStars = floor($rating);
        $halfStar = ($rating - $fullStars) >= 0.5;
        $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);
        
        // Display full stars
        for ($i = 0; $i < $fullStars; $i++) {
            $html .= '<i class="fas fa-star"></i>';
        }
        
        // Display half star if applicable
        if ($halfStar) {
            $html .= '<i class="fas fa-star-half-alt"></i>';
        }
        
        // Display empty stars
        for ($i = 0; $i < $emptyStars; $i++) {
            $html .= '<i class="far fa-star"></i>';
        }
        
        return $html;
    }

    public function getFilteredProducts($filters = [], $page = 1, $perPage = 12) {
        // Build query based on filters
        $baseQuery = "
            SELECT p.*, pc.name as category_name, v.business_name,
                COALESCE(AVG(pr.rating), 0) as rating_average,
                COUNT(DISTINCT pr.review_id) as rating_count";
        
        // Add view count for popular sorting
        if (isset($filters['sort']) && $filters['sort'] === 'popular') {
            $baseQuery .= ",
                COALESCE((SELECT COUNT(*) FROM product_views pv WHERE pv.product_id = p.product_id), 0) as view_count";
        }
        
        $baseQuery .= "
            FROM products p
            LEFT JOIN product_categories pc ON p.category_id = pc.category_id
            LEFT JOIN vendors v ON p.vendor_id = v.vendor_id
            LEFT JOIN product_reviews pr ON p.product_id = pr.product_id
            WHERE p.status = 'available'";
            
        $countQuery = "
            SELECT COUNT(DISTINCT p.product_id) as total
            FROM products p
            LEFT JOIN product_categories pc ON p.category_id = pc.category_id
            LEFT JOIN vendors v ON p.vendor_id = v.vendor_id
            WHERE p.status = 'available'";
            
        $queryParams = [];
        $countQueryParams = [];
        
        // Apply category filter
        if (!empty($filters['category'])) {
            $baseQuery .= " AND p.category_id = ?";
            $countQuery .= " AND p.category_id = ?";
            $queryParams[] = $filters['category'];
            $countQueryParams[] = $filters['category'];
        }
        
        // Apply search filter
        if (!empty($filters['search'])) {
            $searchTermSQL = " AND (p.name LIKE ? OR p.description LIKE ? OR pc.name LIKE ? OR v.business_name LIKE ?)";
            $baseQuery .= $searchTermSQL;
            $countQuery .= $searchTermSQL;
            
            $searchTerm = "%" . $filters['search'] . "%";
            // Add four times for each LIKE condition
            for ($i = 0; $i < 4; $i++) {
                $queryParams[] = $searchTerm;
                $countQueryParams[] = $searchTerm;
            }
        }

        // Apply vendor filters
        if (!empty($filters['vendor'])) {
            $baseQuery .= " AND p.vendor_id = ?";
            $countQuery .= " AND p.vendor_id = ?";
            $queryParams[] = $filters['vendor'];
            $countQueryParams[] = $filters['vendor'];
        }
        
        // Apply price filters
        if (isset($filters['min_price']) && $filters['min_price'] !== '') {
            $baseQuery .= " AND p.base_price >= ?";
            $countQuery .= " AND p.base_price >= ?";
            $queryParams[] = floatval($filters['min_price']);
            $countQueryParams[] = floatval($filters['min_price']);
        }
        
        if (isset($filters['max_price']) && $filters['max_price'] !== '') {
            $baseQuery .= " AND p.base_price <= ?";
            $countQuery .= " AND p.base_price <= ?";
            $queryParams[] = floatval($filters['max_price']);
            $countQueryParams[] = floatval($filters['max_price']);
        }
        
        // Group by product ID
        $baseQuery .= " GROUP BY p.product_id";
        
        // Add sorting
        $sortOption = $filters['sort'] ?? 'newest';
        switch ($sortOption) {
            case 'price_low':
                $baseQuery .= " ORDER BY p.base_price ASC";
                break;
            case 'price_high':
                $baseQuery .= " ORDER BY p.base_price DESC";
                break;
            case 'rating':
                $baseQuery .= " ORDER BY rating_average DESC";
                break;
            case 'popular':
                $baseQuery .= " ORDER BY (SELECT COUNT(*) FROM product_views pv WHERE pv.product_id = p.product_id) DESC, p.created_at DESC";
                break;
            case 'newest':
            default:
                $baseQuery .= " ORDER BY p.created_at DESC";
                break;
        }
        
        // Get total count for pagination
        $countStmt = $this->db->prepare($countQuery);
        $countStmt->execute($countQueryParams);
        $totalProducts = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Calculate pagination
        $totalPages = ceil($totalProducts / $perPage);
        $page = max(1, min($page, $totalPages ?: 1));
        $offset = ($page - 1) * $perPage;
        
        // Add pagination to query
        $baseQuery .= " LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;
        
        // Execute final query
        $stmt = $this->db->prepare($baseQuery);
        $stmt->execute($queryParams);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Return results with pagination info
        return [
            'products' => $products,
            'totalProducts' => $totalProducts,
            'totalPages' => $totalPages,
            'currentPage' => $page
        ];
    }
}
?>