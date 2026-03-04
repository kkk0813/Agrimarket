<?php

class ProductViewnSearch {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    /**
     * Record a product view
     * @param int $productId The product ID
     * @param int|null $userId The user ID (null if not logged in)
     * @param string|null $ipAddress The visitor's IP address
     * @return boolean Success status
     */
    public function recordView($productId, $userId = null, $ipAddress = null) {
        try {
            $query = "INSERT INTO product_views (product_id, user_id, ip_address) 
                     VALUES (?, ?, ?)";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute([$productId, $userId, $ipAddress]);
            
            return true;
        } catch (PDOException $e) {
            // Just return false on error - we don't want to disrupt the user experience
            // for a non-critical feature
            return false;
        }
    }
    
    /**
     * Get popular products based on view count
     * @param int $limit Number of products to return
     * @param int $days Number of days to look back
     * @return array Popular products
     */
    public function getPopularProducts($limit = 10, $days = 30) {
        try {
            // Cast to integers for security
            $limit = (int)$limit;
            $days = (int)$days;
            
            $query = "
                SELECT p.*, 
                       pc.name as category_name,
                       v.business_name,
                       COUNT(pv.view_id) as view_count
                FROM products p
                JOIN product_views pv ON p.product_id = pv.product_id
                LEFT JOIN product_categories pc ON p.category_id = pc.category_id
                LEFT JOIN vendors v ON p.vendor_id = v.vendor_id
                WHERE p.status = 'available'
                  AND pv.timestamp > DATE_SUB(NOW(), INTERVAL $days DAY)
                GROUP BY p.product_id
                ORDER BY view_count DESC
                LIMIT $limit";
            
            // Use prepare() and execute() since query() doesn't exist
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            error_log("Found " . count($results) . " popular products");
            
            return $results;
        } catch (PDOException $e) {
            error_log("Error in getPopularProducts: " . $e->getMessage());
            return [];
        }
    }

    public function recordSearch($searchQuery, $filters = null, $resultsCount = null, $userId = null) {
        try {
            $query = "INSERT INTO search_logs (user_id, search_query, filters_applied, results_count) 
                     VALUES (?, ?, ?, ?)";
            
            // Convert filters array to JSON string if provided
            $filtersJson = !empty($filters) ? json_encode($filters) : null;
            
            $stmt = $this->db->prepare($query);
            $stmt->execute([$userId, $searchQuery, $filtersJson, $resultsCount]);
            
            return true;
        } catch (PDOException $e) {
            // Just return false on error - we don't want to disrupt the user experience
            error_log("Error recording search log: " . $e->getMessage());
            return false;
        }
    }

    public function getPopularSearchTerms($limit = 10, $days = 30) {
        try {
            $query = "
                SELECT search_query, COUNT(*) as search_count
                FROM search_logs
                WHERE timestamp > DATE_SUB(NOW(), INTERVAL ? DAY)
                GROUP BY search_query
                ORDER BY search_count DESC
                LIMIT ?";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(1, $days, PDO::PARAM_INT);
            $stmt->bindParam(2, $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching popular search terms: " . $e->getMessage());
            return [];
        }
    }

    public function recordSearchResultClick($searchLogId, $productId = null, $vendorId = null, $userId = null) {
        try {
            $query = "INSERT INTO search_result_clicks (search_log_id, product_id, vendor_id, user_id) 
                     VALUES (?, ?, ?, ?)";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute([$searchLogId, $productId, $vendorId, $userId]);
            
            return true;
        } catch (PDOException $e) {
            error_log("Error recording search result click: " . $e->getMessage());
            return false;
        }
    }

    public function getLastSearchId() {
        try {
            $query = "SELECT search_id FROM search_logs 
                     ORDER BY search_id DESC LIMIT 1";
            
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            
            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("Error getting last search ID: " . $e->getMessage());
            return null;
        }
    }

    public function getProductVendorId($productId) {
        try {
            $query = "SELECT vendor_id FROM products WHERE product_id = ?";
            $stmt = $this->db->prepare($query);
            $stmt->execute([$productId]);
            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("Error getting product vendor ID: " . $e->getMessage());
            return null;
        }
    }
}
?>