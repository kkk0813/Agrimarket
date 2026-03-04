<?php
// classes/Vendor.php
class Vendor {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    public function getVendorRating($vendorId) {
        $query = "
            SELECT COALESCE(AVG(pr.rating), 0) as vendor_rating, COUNT(pr.review_id) as review_count
            FROM product_reviews pr
            JOIN products p ON pr.product_id = p.product_id
            WHERE p.vendor_id = ?";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([$vendorId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getVendorDetails($userId) {
        $query = "
            SELECT v.*, u.email, u.created_at as joined_date 
            FROM vendors v
            JOIN users u ON v.user_id = u.user_id
            WHERE v.user_id = ?";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getVendorProductCount($vendorId) {
        $query = "SELECT COUNT(*) FROM products WHERE vendor_id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$vendorId]);
        return $stmt->fetchColumn();
    }
    
    public function updateVendorInfo($vendorData) {
        try {
            // Begin transaction
            $this->db->beginTransaction();
            
            // Check if vendor profile already exists
            $checkStmt = $this->db->prepare("SELECT vendor_id FROM vendors WHERE user_id = ?");
            $checkStmt->execute([$vendorData['user_id']]);
            
            if ($checkStmt->rowCount() > 0) {
                // Update existing vendor profile
                $sql = "
                    UPDATE vendors 
                    SET business_name = ?, business_description = ?, 
                        business_address = ?, business_registration_number = ?
                ";
                
                // Add business_logo to the query if it was provided
                if (!empty($vendorData['business_logo'])) {
                    $sql .= ", business_logo = ? ";
                }
                
                $sql .= " WHERE user_id = ?";
                
                $updateStmt = $this->db->prepare($sql);
                
                $params = [
                    $vendorData['business_name'], 
                    $vendorData['business_description'] ?? null, 
                    $vendorData['business_address'] ?? null, 
                    $vendorData['business_registration_number'] ?? null
                ];
                
                if (!empty($vendorData['business_logo'])) {
                    $params[] = $vendorData['business_logo'];
                }
                
                $params[] = $vendorData['user_id'];
                
                $updateStmt->execute($params);
            } else {
                // Create new vendor profile
                $sql = "
                    INSERT INTO vendors 
                    (user_id, business_name, business_description, 
                     business_address, business_registration_number";
                
                // Add business_logo to the query if it was provided
                if (!empty($vendorData['business_logo'])) {
                    $sql .= ", business_logo";
                }
                
                $sql .= ") VALUES (?, ?, ?, ?, ?";
                
                if (!empty($vendorData['business_logo'])) {
                    $sql .= ", ?";
                }
                
                $sql .= ")";
                
                $insertStmt = $this->db->prepare($sql);
                
                $params = [
                    $vendorData['user_id'], 
                    $vendorData['business_name'], 
                    $vendorData['business_description'] ?? null, 
                    $vendorData['business_address'] ?? null, 
                    $vendorData['business_registration_number'] ?? null
                ];
                
                if (!empty($vendorData['business_logo'])) {
                    $params[] = $vendorData['business_logo'];
                }
                
                $insertStmt->execute($params);
            }
            
            // Commit transaction
            $this->db->commit();
            
            return [
                'success' => true, 
                'message' => 'Vendor profile updated successfully!'
            ];
        } catch (PDOException $e) {
            // Roll back transaction on error
            $this->db->rollBack();
            throw new Exception("Update failed: " . $e->getMessage());
        }
    }
}
?>