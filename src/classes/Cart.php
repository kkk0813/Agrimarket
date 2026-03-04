<?php
// classes/Cart.php
class Cart {
    private $db;
    private $userId;
    
    /**
     * Constructor
     * 
     * @param PDO $db Database connection
     * @param int|null $userId User ID
     */
    public function __construct($db, $userId = null) {
        if (!$db) {
            throw new Exception("Database connection is required");
        }
        $this->db = $db;
        $this->userId = $userId;
    }
    
    /**
     * Gets the count of items in the cart
     * 
     * @return int Number of items in cart
     */
    public function getCartCount() {
        if (!$this->userId) return 0;
        
        $query = "
            SELECT SUM(ci.quantity) as count
            FROM cart_items ci
            JOIN shopping_carts sc ON ci.cart_id = sc.cart_id
            WHERE sc.user_id = ? AND sc.status = 'active'";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute([$this->userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result['count'] ?? 0;
    }
    
    /**
     * Gets the active cart ID or creates a new one
     * 
     * @return int|null Cart ID or null if user not set
     */
    public function getActiveCartId() {
        if (!$this->userId) return null;
        
        // First, try to find an existing active cart
        $cartQuery = "
            SELECT cart_id FROM shopping_carts 
            WHERE user_id = ? AND status = 'active'
            LIMIT 1";
        
        $stmt = $this->db->prepare($cartQuery);
        $stmt->execute([$this->userId]);
        $cart = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($cart) {
            return $cart['cart_id'];
        }
        
        // If no active cart, create a new one
        $createQuery = "
            INSERT INTO shopping_carts (user_id, created_at, status)
            VALUES (?, NOW(), 'active')";
        
        $stmt = $this->db->prepare($createQuery);
        $stmt->execute([$this->userId]);
        
        return $this->db->lastInsertId();
    }
    
    /**
     * Adds a product to the cart
     * 
     * @param int $productId Product ID
     * @param int $quantity Quantity to add
     * @return array Response with success status and message
     */
    public function addToCart($productId, $quantity = 1) {
        if (!$this->userId) {
            return [
                'success' => false,
                'message' => 'User ID not set'
            ];
        }
        
        try {
            $this->db->beginTransaction();
            
            // 1. Check if product exists and get current price
            $productQuery = "
                SELECT p.product_id, p.base_price, p.name, p.quantity_available, p.status
                FROM products p
                WHERE p.product_id = ? AND p.status = 'available'
            ";
            
            $productStmt = $this->db->prepare($productQuery);
            $productStmt->execute([$productId]);
            $product = $productStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$product) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Product not found or unavailable'];
            }
            
            // Check if quantity is available
            if ($product['quantity_available'] < $quantity) {
                $this->db->rollBack();
                return [
                    'success' => false, 
                    'message' => 'Not enough stock available. Only ' . $product['quantity_available'] . ' items left.'
                ];
            }
            
            $cartId = $this->getActiveCartId();
            
            // 3. Check if product is already in the cart
            $checkItemQuery = "
                SELECT cart_item_id, quantity FROM cart_items
                WHERE cart_id = ? AND product_id = ?
                LIMIT 1
            ";
            
            $checkItemStmt = $this->db->prepare($checkItemQuery);
            $checkItemStmt->execute([$cartId, $productId]);
            $existingItem = $checkItemStmt->fetch(PDO::FETCH_ASSOC);
            
            // 4. Update or insert cart item
            if ($existingItem) {
                // Product already in cart, update quantity
                $newQuantity = $existingItem['quantity'] + $quantity;
                
                // Check if new quantity exceeds available stock
                if ($newQuantity > $product['quantity_available']) {
                    $this->db->rollBack();
                    return [
                        'success' => false, 
                        'message' => 'Cannot add more. You already have ' . $existingItem['quantity'] . 
                                    ' in your cart and only ' . $product['quantity_available'] . ' are available.'
                    ];
                }
                
                $updateItemQuery = "
                    UPDATE cart_items 
                    SET quantity = ?
                    WHERE cart_item_id = ?
                ";
                
                $updateItemStmt = $this->db->prepare($updateItemQuery);
                $updateItemStmt->execute([$newQuantity, $existingItem['cart_item_id']]);
                
                $action = 'updated';
            } else {
                // Add new product to cart
                $insertItemQuery = "
                    INSERT INTO cart_items (cart_id, product_id, quantity, price_at_addition)
                    VALUES (?, ?, ?, ?)
                ";
                
                $insertItemStmt = $this->db->prepare($insertItemQuery);
                $insertItemStmt->execute([$cartId, $productId, $quantity, $product['base_price']]);
                
                $action = 'added';
            }
            
            // Get updated cart stats
            $cartStats = $this->getCartStats();
            
            // Commit transaction
            $this->db->commit();
            
            // Return success response
            return [
                'success' => true,
                'message' => $product['name'] . ' ' . $action . ' to your cart',
                'cart_count' => $cartStats['count'],
                'cart_total' => $cartStats['total'],
                'action' => $action
            ];
            
        } catch (Exception $e) {
            // Roll back transaction on error
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            
            error_log("Add to cart error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error occurred'];
        }
    }
    
    /**
     * Update the quantity of an item in the cart
     * 
     * @param int $itemId Cart item ID
     * @param int $quantity New quantity
     * @return array Response with success status and message
     */
    public function updateItem($itemId, $quantity) {
        if (!$this->userId) {
            return ['success' => false, 'message' => 'User ID not set'];
        }
        
        try {
            // First, verify the cart item belongs to the logged-in user
            $verifyQuery = "
                SELECT ci.cart_item_id, ci.quantity, ci.price_at_addition, ci.product_id,
                       p.quantity_available
                FROM cart_items ci
                JOIN shopping_carts sc ON ci.cart_id = sc.cart_id
                JOIN products p ON ci.product_id = p.product_id
                WHERE ci.cart_item_id = ? AND sc.user_id = ? AND sc.status = 'active'
            ";
            
            $verifyStmt = $this->db->prepare($verifyQuery);
            $verifyStmt->execute([$itemId, $this->userId]);
            $item = $verifyStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$item) {
                return ['success' => false, 'message' => 'Item not found in your cart'];
            }
            
            // Check if requested quantity exceeds available stock
            if ($quantity > $item['quantity_available']) {
                return [
                    'success' => false, 
                    'message' => 'Only ' . $item['quantity_available'] . ' items available',
                    'current_quantity' => $item['quantity']
                ];
            }
            
            // Update the quantity
            $updateQuery = "UPDATE cart_items SET quantity = ? WHERE cart_item_id = ?";
            $updateStmt = $this->db->prepare($updateQuery);
            $updateStmt->execute([$quantity, $itemId]);
            
            // Get updated cart stats
            $cartStats = $this->getCartStats();
            
            return [
                'success' => true,
                'cart_total' => $cartStats['total'],
                'cart_count' => $cartStats['count']
            ];
            
        } catch (Exception $e) {
            error_log("Cart update error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error occurred'];
        }
    }
    
    /**
     * Remove an item from the cart
     * 
     * @param int $itemId Cart item ID
     * @return array Response with success status and message
     */
    public function removeItem($itemId) {
        if (!$this->userId) {
            return ['success' => false, 'message' => 'User ID not set'];
        }
        
        try {
            // First, verify the cart item belongs to the logged-in user
            $verifyQuery = "
                SELECT ci.cart_item_id
                FROM cart_items ci
                JOIN shopping_carts sc ON ci.cart_id = sc.cart_id
                WHERE ci.cart_item_id = ? AND sc.user_id = ? AND sc.status = 'active'
            ";
            
            $verifyStmt = $this->db->prepare($verifyQuery);
            $verifyStmt->execute([$itemId, $this->userId]);
            $item = $verifyStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$item) {
                return ['success' => false, 'message' => 'Item not found in your cart'];
            }
            
            // Remove the item
            $deleteQuery = "DELETE FROM cart_items WHERE cart_item_id = ?";
            $deleteStmt = $this->db->prepare($deleteQuery);
            $deleteStmt->execute([$itemId]);
            
            // Get updated cart stats
            $cartStats = $this->getCartStats();
            
            return [
                'success' => true,
                'cart_total' => $cartStats['total'],
                'cart_count' => $cartStats['count']
            ];
            
        } catch (Exception $e) {
            error_log("Cart remove error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error occurred'];
        }
    }
    
    /**
     * Get cart statistics (total and count)
     * 
     * @return array Cart statistics (total and count)
     */
    public function getCartStats() {
        if (!$this->userId) {
            return [
                'total' => 0,
                'count' => 0
            ];
        }
        
        $cartId = $this->getActiveCartId();
        
        $statsQuery = "
            SELECT SUM(ci.quantity * ci.price_at_addition) as total,
                   SUM(ci.quantity) as count
            FROM cart_items ci
            WHERE ci.cart_id = ?
        ";
        
        $statsStmt = $this->db->prepare($statsQuery);
        $statsStmt->execute([$cartId]);
        $result = $statsStmt->fetch(PDO::FETCH_ASSOC);
        
        return [
            'total' => $result['total'] ?? 0,
            'count' => $result['count'] ?? 0
        ];
    }
    
    /**
     * Get the current cart items
     * 
     * @return array Cart items and total
     */
    public function getItems() {
        if (!$this->userId) {
            return [
                'items' => [],
                'total' => 0
            ];
        }
        
        $cartId = $this->getActiveCartId();
        
        // Remove the LEFT JOIN to product_variations table
        $itemsQuery = "
            SELECT ci.cart_item_id, ci.quantity, ci.price_at_addition,
                   p.product_id, p.name, p.images, p.unit, p.base_price, p.quantity_available,
                   v.vendor_id, v.business_name
            FROM cart_items ci
            JOIN products p ON ci.product_id = p.product_id
            JOIN vendors v ON p.vendor_id = v.vendor_id
            WHERE ci.cart_id = ?
        ";
        
        $itemsStmt = $this->db->prepare($itemsQuery);
        $itemsStmt->execute([$cartId]);
        $cartItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculate cart total
        $cartTotal = 0;
        foreach ($cartItems as $item) {
            $itemTotal = $item['price_at_addition'] * $item['quantity'];
            $cartTotal += $itemTotal;
        }
        
        return [
            'items' => $cartItems,
            'total' => $cartTotal
        ];
    }
    
    /**
     * Alias for getCartCount for better readability
     * 
     * @return int Cart count
     */
    public function getCount() {
        return $this->getCartCount();
    }
}