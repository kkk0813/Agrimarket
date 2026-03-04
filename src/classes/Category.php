<?php
// classes/Category.php
class Category {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    public function getAllParentCategories() {
        $query = "
            SELECT pc.* 
            FROM product_categories pc
            WHERE pc.parent_category_id IS NULL
            ORDER BY pc.name";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getCategory($categoryId) {
        $query = "SELECT * FROM product_categories WHERE category_id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$categoryId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getSubcategories($parentId) {
        $query = "
            SELECT * FROM product_categories 
            WHERE parent_category_id = ?
            ORDER BY name";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([$parentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCategoriesWithProductCount() {
        $query = "
            SELECT pc.*, COUNT(p.product_id) as product_count
            FROM product_categories pc
            LEFT JOIN products p ON pc.category_id = p.category_id AND p.status = 'available'
            WHERE pc.parent_category_id IS NULL
            GROUP BY pc.category_id
            ORDER BY pc.name";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>