<?php
/**
 * Order Class
 * 
 * Handles orders creation, management and processing
 */
class Order {
    private $pdo;
    private $userId;
    private $orderId;
    private $vendorId;
    private $totalAmount;
    private $paymentMethod;
    private $paymentStatus;
    private $orderStatus;
    private $shippingAddressId;
    private $billingAddressId;
    private $specialInstructions;
    private $items = [];
    private $orderDetails;
    
    /**
     * Constructor
     * 
     * @param PDO $pdo Database connection
     * @param int $userId User ID
     * @param int|null $vendorId Vendor ID (if creating for specific vendor)
     * @param int|null $orderId Order ID (if loading existing order)
     */
    public function __construct($pdo, $userId, $vendorId = null, $orderId = null) {
        $this->pdo = $pdo;
        $this->userId = $userId;
        $this->vendorId = $vendorId;
        $this->orderId = $orderId;
        $this->paymentStatus = 'pending';
        $this->orderStatus = 'pending';
        
        // If orderId is provided, load the order details
        if ($this->orderId) {
            $this->loadOrderDetails();
        }
    }
    
    /**
     * Load order details for an existing order
     */
    private function loadOrderDetails() {
        try {
            $orderQuery = "
                SELECT o.*, 
                       a_ship.recipient_name AS shipping_recipient,
                       a_ship.street_address AS shipping_street,
                       a_ship.city AS shipping_city,
                       a_ship.state AS shipping_state,
                       a_ship.country AS shipping_country,
                       a_ship.postal_code AS shipping_postal,
                       a_ship.phone_number AS shipping_phone,
                       a_bill.recipient_name AS billing_recipient,
                       a_bill.street_address AS billing_street,
                       a_bill.city AS billing_city,
                       a_bill.state AS billing_state,
                       a_bill.country AS billing_country,
                       a_bill.postal_code AS billing_postal
                FROM orders o
                LEFT JOIN addresses a_ship ON o.shipping_address_id = a_ship.address_id
                LEFT JOIN addresses a_bill ON o.billing_address_id = a_bill.address_id
                WHERE o.order_id = ? AND o.user_id = ?
            ";
            
            $orderStmt = $this->pdo->prepare($orderQuery);
            $orderStmt->execute([$this->orderId, $this->userId]);
            
            if ($orderStmt->rowCount() === 0) {
                return false;
            }
            
            $this->orderDetails = $orderStmt->fetch(PDO::FETCH_ASSOC);
            
            // Set class properties
            $this->totalAmount = $this->orderDetails['total_amount'];
            $this->paymentMethod = $this->orderDetails['payment_method'];
            $this->paymentStatus = $this->orderDetails['payment_status'];
            $this->orderStatus = $this->orderDetails['order_status'];
            $this->shippingAddressId = $this->orderDetails['shipping_address_id'];
            $this->billingAddressId = $this->orderDetails['billing_address_id'];
            $this->specialInstructions = $this->orderDetails['special_instructions'];
            $this->vendorId = $this->orderDetails['vendor_id'];
            
            return true;
        } catch (Exception $e) {
            error_log("Load order details error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get order items
     * 
     * @return array Order items with product details
     */
    public function getOrderItems() {
        if (!$this->orderId) {
            return [];
        }
        
        try {
            $itemsQuery = "
                SELECT oi.*,
                       p.name AS product_name,
                       p.images,
                       p.unit,
                       v.business_name AS vendor_name,
                       (SELECT COUNT(*) FROM product_reviews pr 
                        WHERE pr.product_id = oi.product_id 
                        AND pr.user_id = ? 
                        AND pr.order_id = ?) AS has_review,
                       COALESCE((SELECT rating FROM product_reviews pr 
                                 WHERE pr.product_id = oi.product_id 
                                 AND pr.user_id = ? 
                                 AND pr.order_id = ? LIMIT 1), 0) AS user_rating, 
                       COALESCE((SELECT comment FROM product_reviews pr 
                                 WHERE pr.product_id = oi.product_id 
                                 AND pr.user_id = ? 
                                 AND pr.order_id = ? LIMIT 1), '') AS user_comment
                FROM order_items oi
                JOIN products p ON oi.product_id = p.product_id
                JOIN vendors v ON p.vendor_id = v.vendor_id
                WHERE oi.order_id = ?
            ";
            
            $itemsStmt = $this->pdo->prepare($itemsQuery);
            $itemsStmt->execute([$this->userId, $this->orderId, $this->userId, $this->orderId, $this->userId, $this->orderId, $this->orderId]);
            return $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Get order items error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get payment details for the order
     * 
     * @return array|boolean Payment details or false if none found
     */
    public function getPaymentDetails() {
        if (!$this->orderId) {
            return false;
        }
        
        try {
            $paymentQuery = "SELECT * FROM payments WHERE order_id = ? ORDER BY payment_date DESC LIMIT 1";
            $paymentStmt = $this->pdo->prepare($paymentQuery);
            $paymentStmt->execute([$this->orderId]);
            
            if ($paymentStmt->rowCount() === 0) {
                return false;
            }
            
            return $paymentStmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Get payment details error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get all orders for a user
     * 
     * @param PDO $pdo Database connection
     * @param int $userId User ID
     * @return array User's order history
     */
    public static function getUserOrderHistory($pdo, $userId) {
        try {
            $ordersQuery = "
                SELECT o.*, 
                       COUNT(oi.order_item_id) as item_count,
                       (SELECT p.images FROM order_items oi2 
                        JOIN products p ON oi2.product_id = p.product_id 
                        WHERE oi2.order_id = o.order_id 
                        LIMIT 1) as sample_image,
                       (SELECT COUNT(DISTINCT v.vendor_id) 
                        FROM order_items oi3
                        JOIN products p ON oi3.product_id = p.product_id
                        JOIN vendors v ON p.vendor_id = v.vendor_id
                        WHERE oi3.order_id = o.order_id) as vendor_count,
                       (SELECT v.business_name 
                        FROM order_items oi4
                        JOIN products p ON oi4.product_id = p.product_id
                        JOIN vendors v ON p.vendor_id = v.vendor_id
                        WHERE oi4.order_id = o.order_id
                        LIMIT 1) as primary_vendor
                FROM orders o
                LEFT JOIN order_items oi ON o.order_id = oi.order_id
                WHERE o.user_id = ?
                GROUP BY o.order_id
                ORDER BY o.created_at DESC
            ";
            
            $ordersStmt = $pdo->prepare($ordersQuery);
            $ordersStmt->execute([$userId]);
            return $ordersStmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Get user order history error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Cancel an order
     * 
     * @return array Result with success status and message
     */
    public function cancelOrder() {
        if (!$this->orderId) {
            return [
                'success' => false,
                'message' => 'Invalid order ID'
            ];
        }
        
        try {
            // Check if the order is in a cancellable state
            $cancellableStatuses = ['pending', 'processing'];
            if (!in_array($this->orderStatus, $cancellableStatuses)) {
                return [
                    'success' => false,
                    'message' => 'This order cannot be cancelled because it has already been ' . $this->orderStatus
                ];
            }
            
            // Check if within cancellation timeframe (24 hours)
            $orderDate = new DateTime($this->orderDetails['created_at']);
            $now = new DateTime();
            $hoursSinceOrder = $now->diff($orderDate)->h + ($now->diff($orderDate)->days * 24);
            
            if ($hoursSinceOrder >= 24) {
                return [
                    'success' => false,
                    'message' => 'This order cannot be cancelled because it was placed over 24 hours ago'
                ];
            }
            
            // Begin transaction
            $this->pdo->beginTransaction();
            
            // Update order status
            $updateOrderQuery = "UPDATE orders SET order_status = 'canceled', updated_at = NOW() WHERE order_id = ?";
            $updateOrderStmt = $this->pdo->prepare($updateOrderQuery);
            $updateOrderStmt->execute([$this->orderId]);
            
            // Get order items to restore inventory
            $orderItems = $this->getOrderItems();
            
            // Restore inventory for each item
            foreach ($orderItems as $item) {
                $updateInventoryQuery = "UPDATE products SET quantity_available = quantity_available + ? WHERE product_id = ?";
                $updateInventoryStmt = $this->pdo->prepare($updateInventoryQuery);
                $updateInventoryStmt->execute([$item['quantity'], $item['product_id']]);
            }
            
            // Handle payment status update if applicable
            if ($this->paymentStatus == 'paid') {
                // Update payment status in orders table
                $updatePaymentQuery = "UPDATE orders SET payment_status = 'refunded' WHERE order_id = ?";
                $updatePaymentStmt = $this->pdo->prepare($updatePaymentQuery);
                $updatePaymentStmt->execute([$this->orderId]);
                
                // Update status in payments table
                $updatePaymentRecordQuery = "UPDATE payments SET status = 'refunded' WHERE order_id = ?";
                $updatePaymentRecordStmt = $this->pdo->prepare($updatePaymentRecordQuery);
                $updatePaymentRecordStmt->execute([$this->orderId]);
                
                // Subtract from vendor's total_sales if vendorId exists
                if ($this->vendorId) {
                    // Calculate subtotal without shipping
                    $subtotal = 0;
                    foreach ($orderItems as $item) {
                        $subtotal += $item['price_at_purchase'] * $item['quantity'];
                    }
                    
                    $updateVendorSalesQuery = "UPDATE vendors SET total_sales = total_sales - ? WHERE vendor_id = ?";
                    $updateVendorSalesStmt = $this->pdo->prepare($updateVendorSalesQuery);
                    $updateVendorSalesStmt->execute([$subtotal, $this->vendorId]);
                }
            }
            
            // Format order number consistently
            $orderNumber = 'ORD-' . str_pad($this->orderId, 6, '0', STR_PAD_LEFT);

            // Create a notification for the user
            $notificationQuery = "INSERT INTO notifications (user_id, type, message, link) 
                                VALUES (?, 'order', 'Your order " . $orderNumber . " has been cancelled.', ?)";
            $notificationStmt = $this->pdo->prepare($notificationQuery);
            $notificationStmt->execute([$this->userId, 'orderdetail-page.php?id=' . $this->orderId]);

            // Create a notification for the vendor
            if ($this->vendorId) {
                $vendorUserIdQuery = "SELECT user_id FROM vendors WHERE vendor_id = ?";
                $vendorUserIdStmt = $this->pdo->prepare($vendorUserIdQuery);
                $vendorUserIdStmt->execute([$this->vendorId]);
                $vendorUser = $vendorUserIdStmt->fetch(PDO::FETCH_ASSOC);
                
                if ($vendorUser) {
                    // Create notification for vendor
                    $vendorNotificationMsg = "Order " . $orderNumber . " has been cancelled by customer.";
                    $vendorNotificationLink = "order_details-page.php?order_id=" . $this->orderId;
                    
                    $vendorNotificationQuery = "INSERT INTO notifications (user_id, type, message, link) 
                                            VALUES (?, 'order', ?, ?)";
                    $vendorNotificationStmt = $this->pdo->prepare($vendorNotificationQuery);
                    $vendorNotificationStmt->execute([
                        $vendorUser['user_id'],
                        $vendorNotificationMsg,
                        $vendorNotificationLink
                    ]);
                }
            }

            // Commit the transaction
            $this->pdo->commit();
            
            // Success message
            $message = 'Your order has been successfully cancelled';
            if ($this->paymentStatus == 'paid') {
                $message .= '. Your refund will be processed within 3-5 business days';
            }
            
            return [
                'success' => true,
                'message' => $message
            ];
            
        } catch (Exception $e) {
            // Rollback transaction on error
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            
            error_log("Cancel order error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred while cancelling your order: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Submit a product review
     * 
     * @param int $productId Product ID
     * @param int $orderItemId Order item ID
     * @param int $rating Rating (1-5)
     * @param string $comment Review comment
     * @return array Result with success status and message
     */
    public function submitReview($productId, $orderItemId, $rating, $comment) {
        if (!$this->orderId) {
            return [
                'success' => false,
                'message' => 'Invalid order ID'
            ];
        }
        
        try {
            // Validate inputs
            if ($rating < 1 || $rating > 5) {
                return [
                    'success' => false,
                    'message' => 'Please select a rating between 1 and 5'
                ];
            }
            
            // Check if user already reviewed this product for this specific order
            $checkReviewQuery = "SELECT review_id FROM product_reviews 
                                WHERE product_id = ? AND user_id = ? AND order_id = ?";
            $checkReviewStmt = $this->pdo->prepare($checkReviewQuery);
            $checkReviewStmt->execute([$productId, $this->userId, $this->orderId]);
            
            if ($checkReviewStmt->rowCount() > 0) {
                // Update existing review for this specific order
                $reviewId = $checkReviewStmt->fetchColumn();
                $updateReviewQuery = "UPDATE product_reviews 
                                    SET rating = ?, comment = ?, created_at = NOW() 
                                    WHERE review_id = ?";
                $updateReviewStmt = $this->pdo->prepare($updateReviewQuery);
                $updateReviewStmt->execute([$rating, $comment, $reviewId]);
                
                $message = 'Your review has been updated successfully';
            } else {
                // Insert new review with order information
                $insertReviewQuery = "INSERT INTO product_reviews 
                                    (product_id, user_id, rating, comment, order_id, order_item_id) 
                                    VALUES (?, ?, ?, ?, ?, ?)";
                $insertReviewStmt = $this->pdo->prepare($insertReviewQuery);
                $insertReviewStmt->execute([$productId, $this->userId, $rating, $comment, $this->orderId, $orderItemId]);
                
                $message = 'Your review has been submitted successfully';
            }
            
            // Update product rating statistics
            $this->updateProductRatingStats($productId);
            
            return [
                'success' => true,
                'message' => $message
            ];
            
        } catch (Exception $e) {
            error_log("Submit review error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'An error occurred while submitting your review: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Update product rating statistics
     * 
     * @param int $productId Product ID
     */
    private function updateProductRatingStats($productId) {
        try {
            // Calculate new average and count for product
            $statsQuery = "SELECT AVG(rating) as avg_rating, COUNT(*) as total_ratings 
                          FROM product_reviews 
                          WHERE product_id = ?";
            $statsStmt = $this->pdo->prepare($statsQuery);
            $statsStmt->execute([$productId]);
            $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
            
            // Update the products table
            $updateQuery = "UPDATE products 
                           SET rating_average = ?, rating_count = ? 
                           WHERE product_id = ?";
            $updateStmt = $this->pdo->prepare($updateQuery);
            $updateStmt->execute([
                $stats['avg_rating'] ?: 0,
                $stats['total_ratings'],
                $productId
            ]);
            
            // Get the vendor_id for this product
            $vendorQuery = "SELECT vendor_id FROM products WHERE product_id = ?";
            $vendorStmt = $this->pdo->prepare($vendorQuery);
            $vendorStmt->execute([$productId]);
            $vendorId = $vendorStmt->fetchColumn();
            
            if ($vendorId) {
                // Calculate vendor's overall rating across all their products
                $vendorRatingQuery = "SELECT AVG(pr.rating) as avg_rating
                                    FROM product_reviews pr
                                    JOIN products p ON pr.product_id = p.product_id
                                    WHERE p.vendor_id = ?";
                $vendorRatingStmt = $this->pdo->prepare($vendorRatingQuery);
                $vendorRatingStmt->execute([$vendorId]);
                $vendorRating = $vendorRatingStmt->fetch(PDO::FETCH_ASSOC);
                
                // Update vendor rating
                $updateVendorQuery = "UPDATE vendors 
                                   SET rating_average = ? 
                                   WHERE vendor_id = ?";
                $updateVendorStmt = $this->pdo->prepare($updateVendorQuery);
                $updateVendorStmt->execute([
                    $vendorRating['avg_rating'] ?: 0,
                    $vendorId
                ]);
            }
        } catch (Exception $e) {
            error_log("Update product rating stats error: " . $e->getMessage());
        }
    }
    
    /**
     * Get order details
     * 
     * @return array|boolean Order details or false if not found
     */
    public function getOrderDetails() {
        return $this->orderDetails;
    }
    
    /**
     * Format text for display
     * 
     * @param string $text Text to format
     * @return string Formatted text
     */
    public static function formatText($text) {
        return ucwords(str_replace('_', ' ', $text));
    }
    
    /**
     * Get appropriate badge class based on order status
     * 
     * @param string $status Order status
     * @return string CSS class
     */
    public static function getStatusClass($status) {
        switch ($status) {
            case 'pending':
                return 'warning';
            case 'processing':
                return 'info';
            case 'shipped':
                return 'primary';
            case 'delivered':
                return 'success';
            case 'canceled':
                return 'danger';
            default:
                return 'primary';
        }
    }
    
    /**
     * Get appropriate color class based on status
     * 
     * @param string $status Status
     * @return string CSS class
     */
    public static function getColorClass($status) {
        switch ($status) {
            case 'pending':
                return 'warning-text';
            case 'processing':
            case 'shipped':
                return '';
            case 'paid':
            case 'delivered':
                return 'success-text';
            case 'failed':
            case 'canceled':
                return 'danger-text';
            default:
                return '';
        }
    }
    
    /**
     * Get progress width percentage for order status
     * 
     * @param string $status Order status
     * @return int Width percentage
     */
    public static function getProgressWidth($status) {
        switch ($status) {
            case 'pending':
                return 25;
            case 'processing':
                return 50;
            case 'shipped':
                return 75;
            case 'delivered':
                return 100;
            case 'canceled':
                return 0;
            default:
                return 0;
        }
    }
    
    /**
     * Determine if a step is completed in the order process
     * 
     * @param string $step Step to check
     * @param string $currentStatus Current order status
     * @return boolean Whether step is completed
     */
    public static function isStepCompleted($step, $currentStatus) {
        $steps = ['pending', 'processing', 'shipped', 'delivered'];
        $stepIndex = array_search($step, $steps);
        $currentIndex = array_search($currentStatus, $steps);
        
        return $currentIndex !== false && $stepIndex !== false && $currentIndex >= $stepIndex;
    }
    
    /**
     * Determine if a step is active in the order process
     * 
     * @param string $step Step to check
     * @param string $currentStatus Current order status
     * @return boolean Whether step is active
     */
    public static function isStepActive($step, $currentStatus) {
        return $step === $currentStatus;
    }
    
    /**
     * Add item to the order
     * 
     * @param int $productId Product ID
     * @param int $quantity Quantity
     * @param float $price Price at purchase
     * @return bool Success status
     */
    public function addItem($productId, $quantity, $price) {
        // Check inventory
        $inventoryCheckQuery = "SELECT quantity_available FROM products WHERE product_id = ?";
        $inventoryCheckStmt = $this->pdo->prepare($inventoryCheckQuery);
        $inventoryCheckStmt->execute([$productId]);
        $product = $inventoryCheckStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$product) {
            return false;
        }
        
        if ($product['quantity_available'] < $quantity) {
            return false;
        }
        
        $this->items[] = [
            'product_id' => $productId,
            'quantity' => $quantity,
            'price' => $price
        ];
        
        return true;
    }
    
    /**
     * Set shipping address ID
     * 
     * @param int $addressId Address ID
     */
    public function setShippingAddress($addressId) {
        $this->shippingAddressId = $addressId;
    }
    
    /**
     * Set billing address ID
     * 
     * @param int $addressId Address ID
     */
    public function setBillingAddress($addressId) {
        $this->billingAddressId = $addressId;
    }
    
    /**
     * Set payment method
     * 
     * @param string $method Payment method
     */
    public function setPaymentMethod($method) {
        $this->paymentMethod = $method;
    }
    
    /**
     * Set special instructions for the order
     * 
     * @param string $instructions Special instructions
     */
    public function setSpecialInstructions($instructions) {
        $this->specialInstructions = $instructions;
    }
    
    /**
     * Set total amount
     * 
     * @param float $amount Total amount
     */
    public function setTotalAmount($amount) {
        $this->totalAmount = $amount;
    }
    
    /**
     * Calculate total amount based on items and shipping
     * 
     * @param float $shippingCost Shipping cost
     * @return float Total amount
     */
    public function calculateTotal($shippingCost = 0) {
        $subtotal = 0;
        foreach ($this->items as $item) {
            $subtotal += $item['price'] * $item['quantity'];
        }
        
        $this->totalAmount = $subtotal + $shippingCost;
        return $this->totalAmount;
    }
    
    /**
     * Create the order in the database
     * 
     * @return int|boolean Order ID or false on failure
     */
    public function create() {
        try {
            if (empty($this->items)) {
                return false;
            }
            
            $createOrderQuery = "
                INSERT INTO orders 
                (user_id, vendor_id, total_amount, payment_method, payment_status, order_status, 
                 shipping_address_id, billing_address_id, special_instructions)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ";
            
            $createOrderStmt = $this->pdo->prepare($createOrderQuery);
            $createOrderStmt->execute([
                $this->userId,
                $this->vendorId,
                $this->totalAmount,
                $this->paymentMethod,
                $this->paymentStatus,
                $this->orderStatus,
                $this->shippingAddressId,
                $this->billingAddressId,
                $this->specialInstructions
            ]);
            
            $this->orderId = $this->pdo->lastInsertId();
            
            // Add order items
            $addItemQuery = "
                INSERT INTO order_items 
                (order_id, product_id, quantity, price_at_purchase, status)
                VALUES (?, ?, ?, ?, 'not_ready')
            ";
            
            $addItemStmt = $this->pdo->prepare($addItemQuery);
            
            foreach ($this->items as $item) {
                $addItemStmt->execute([
                    $this->orderId,
                    $item['product_id'],
                    $item['quantity'],
                    $item['price']
                ]);
            }
            
            return $this->orderId;
        } catch (Exception $e) {
            error_log("Order creation error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update product inventory after order
     * 
     * @return bool Success status
     */
    public function updateInventory() {
        try {
            $updateProductQuery = "
                UPDATE products 
                SET quantity_available = quantity_available - ? 
                WHERE product_id = ? AND quantity_available >= ?
            ";
            
            $updateProductStmt = $this->pdo->prepare($updateProductQuery);
            
            foreach ($this->items as $item) {
                $updateProductStmt->execute([
                    $item['quantity'],
                    $item['product_id'],
                    $item['quantity']
                ]);
                
                // Check if update was successful
                if ($updateProductStmt->rowCount() === 0) {
                    throw new Exception('Failed to update inventory for product ID ' . $item['product_id']);
                }
            }
            
            return true;
        } catch (Exception $e) {
            error_log("Inventory update error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Process payment for this order
     * 
     * @return bool Success status
     */
    public function processPayment() {
        try {
            // Create payment record
            $createPaymentQuery = "
                INSERT INTO payments 
                (order_id, payment_method, amount, status)
                VALUES (?, ?, ?, 'pending')
            ";
            
            $createPaymentStmt = $this->pdo->prepare($createPaymentQuery);
            $createPaymentStmt->execute([
                $this->orderId,
                $this->paymentMethod,
                $this->totalAmount
            ]);
            
            // Handle different payment methods
            $paymentCompleted = false;
            
            switch ($this->paymentMethod) {
                case 'credit_card':
                    // For demo, we'll just consider it completed
                    $updatePaymentQuery = "UPDATE payments SET status = 'completed' WHERE order_id = ?";
                    $updatePaymentStmt = $this->pdo->prepare($updatePaymentQuery);
                    $updatePaymentStmt->execute([$this->orderId]);
                    
                    $this->updatePaymentStatus('paid');
                    $paymentCompleted = true;
                    break;
                    
                case 'e_wallet':
                    // For demo, we'll mark as completed
                    $updatePaymentQuery = "UPDATE payments SET status = 'completed' WHERE order_id = ?";
                    $updatePaymentStmt = $this->pdo->prepare($updatePaymentQuery);
                    $updatePaymentStmt->execute([$this->orderId]);
                    
                    $this->updatePaymentStatus('paid');
                    $paymentCompleted = true;
                    break;
                    
                case 'bank_transfer':
                case 'cash_on_delivery':
                    // Keep as pending
                    break;
            }
            
            // Update vendor total_sales if payment is completed
            if ($paymentCompleted && $this->vendorId) {
                // Calculate subtotal without shipping
                $subtotal = 0;
                foreach ($this->items as $item) {
                    $subtotal += $item['price'] * $item['quantity'];
                }
            
                $updateVendorQuery = "
                    UPDATE vendors 
                    SET total_sales = total_sales + ? 
                    WHERE vendor_id = ?
                ";
                
                $updateVendorStmt = $this->pdo->prepare($updateVendorQuery);
                $updateVendorStmt->execute([
                    $subtotal,  // Just the products cost, no shipping
                    $this->vendorId
                ]);
            }
            
            return true;
        } catch (Exception $e) {
            error_log("Payment processing error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update order payment status
     * 
     * @param string $status New payment status
     * @return bool Success status
     */
    public function updatePaymentStatus($status) {
        try {
            $this->paymentStatus = $status;
            
            $updateOrderQuery = "UPDATE orders SET payment_status = ? WHERE order_id = ?";
            $updateOrderStmt = $this->pdo->prepare($updateOrderQuery);
            $updateOrderStmt->execute([$status, $this->orderId]);
            
            return true;
        } catch (Exception $e) {
            error_log("Update payment status error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Create notifications for this order
     * 
     * @return bool Success status
     */
    public function createNotifications() {
        try {
            // Format order number consistently
            $orderNumber = 'ORD-' . str_pad($this->orderId, 6, '0', STR_PAD_LEFT);
            
            // Notification for vendor
            if ($this->vendorId) {
                $vendorUserIdQuery = "SELECT user_id FROM vendors WHERE vendor_id = ?";
                $vendorUserIdStmt = $this->pdo->prepare($vendorUserIdQuery);
                $vendorUserIdStmt->execute([$this->vendorId]);
                $vendorUser = $vendorUserIdStmt->fetch(PDO::FETCH_ASSOC);
                
                if ($vendorUser) {
                    $createNotificationQuery = "
                        INSERT INTO notifications 
                        (user_id, type, message, link)
                        VALUES (?, 'order', ?, ?)
                    ";
                    
                    $vendorNotification = "New order " . $orderNumber . " received from a customer";
                    $vendorNotificationLink = "order_details-page.php?order_id=" . $this->orderId;
                    
                    $createNotificationStmt = $this->pdo->prepare($createNotificationQuery);
                    $createNotificationStmt->execute([
                        $vendorUser['user_id'],
                        $vendorNotification,
                        $vendorNotificationLink
                    ]);
                }
            }
            
            // Notification for customer
            $createNotificationQuery = "
                INSERT INTO notifications 
                (user_id, type, message, link)
                VALUES (?, 'order', ?, ?)
            ";
            
            $customerNotification = "Your order " . $orderNumber . " has been placed successfully!";
            $customerNotificationLink = "orderdetail-page.php?id=" . $this->orderId;
            
            $createNotificationStmt = $this->pdo->prepare($createNotificationQuery);
            $createNotificationStmt->execute([
                $this->userId,
                $customerNotification,
                $customerNotificationLink
            ]);
            
            return true;
        } catch (Exception $e) {
            error_log("Create notifications error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get order ID
     * 
     * @return int Order ID
     */
    public function getOrderId() {
        return $this->orderId;
    }
    
    /**
     * Get order number (formatted ID for display)
     * 
     * @return string Formatted order number
     */
    public function getOrderNumber() {
        return 'ORD-' . str_pad($this->orderId, 6, '0', STR_PAD_LEFT);
    }
    
    /**
     * Create orders from cart items grouped by vendor
     * 
     * @param PDO $pdo Database connection
     * @param int $userId User ID
     * @param array $vendorsData Vendor data
     * @param string $paymentMethod Payment method
     * @param int $shippingAddressId Shipping address ID
     * @param int $billingAddressId Billing address ID
     * @param float $shippingCost Shipping cost per vendor
     * @param string|null $specialInstructions Special instructions
     * @return array|boolean Array of created order IDs or false on failure
     */
    public static function createOrdersFromCart($pdo, $userId, $vendorsData, $paymentMethod, $shippingAddressId, $billingAddressId, $shippingCost = 0, 
    $specialInstructions = null) {
        $createdOrderIds = [];
        
        foreach ($vendorsData as $vendorId => $vendorData) {
            $order = new Order($pdo, $userId, $vendorId);
            $order->setShippingAddress($shippingAddressId);
            $order->setBillingAddress($billingAddressId);
            $order->setPaymentMethod($paymentMethod);
            $order->setSpecialInstructions($specialInstructions);
            
            // Add items to order
            $items = $vendorData['items'] ?? [];
            foreach ($items as $item) {
                $productId = $item['product_id'];
                $quantity = $item['quantity'];
                $price = $item['price_at_addition'];
                
                if (!$order->addItem($productId, $quantity, $price)) {
                    throw new Exception('Failed to add item ' . $productId . ' to order');
                }
            }
            
            // Calculate total with shipping
            $order->calculateTotal($shippingCost);
            
            // Create the order
            $orderId = $order->create();
            if (!$orderId) {
                throw new Exception('Failed to create order for vendor ' . $vendorId);
            }
            
            // Update inventory
            if (!$order->updateInventory()) {
                throw new Exception('Failed to update inventory for vendor ' . $vendorId);
            }
            
            // Process payment
            if (!$order->processPayment()) {
                throw new Exception('Failed to process payment for vendor ' . $vendorId);
            }
            
            // Create notifications
            $order->createNotifications();
            
            $createdOrderIds[] = $orderId;
        }
        
        // Clear the cart
        $cart = new Cart($pdo, $userId);
        $cartId = $cart->getActiveCartId();
        
        $clearCartQuery = "DELETE FROM cart_items WHERE cart_id = ?";
        $clearCartStmt = $pdo->prepare($clearCartQuery);
        $clearCartStmt->execute([$cartId]);
        
        return $createdOrderIds;
    }
    
    /**
     * Create order from direct buy
     * 
     * @param PDO $pdo Database connection
     * @param int $userId User ID
     * @param int $productId Product ID
     * @param int $quantity Quantity
     * @param string $paymentMethod Payment method
     * @param int $shippingAddressId Shipping address ID
     * @param int $billingAddressId Billing address ID
     * @param float $shippingCost Shipping cost
     * @param string|null $specialInstructions Special instructions
     * @return int|boolean Order ID or false on failure
     */
    public static function createFromDirectBuy($pdo, $userId, $productId, $quantity, $paymentMethod, $shippingAddressId, $billingAddressId, $shippingCost = 0, $specialInstructions = null) {
        try {
            // Get product details
            $productQuery = "SELECT p.base_price, p.quantity_available, p.vendor_id 
                             FROM products p
                             WHERE p.product_id = ?";
            $productStmt = $pdo->prepare($productQuery);
            $productStmt->execute([$productId]);
            $product = $productStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$product) {
                throw new Exception('Product not found');
            }
            
            $order = new Order($pdo, $userId, $product['vendor_id']);
            $order->setShippingAddress($shippingAddressId);
            $order->setBillingAddress($billingAddressId);
            $order->setPaymentMethod($paymentMethod);
            $order->setSpecialInstructions($specialInstructions);
            
            // Add item
            if (!$order->addItem($productId, $quantity, $product['base_price'])) {
                throw new Exception('Failed to add item to order');
            }
            
            // Calculate total with shipping
            $order->calculateTotal($shippingCost);
            
            // Create order
            $orderId = $order->create();
            if (!$orderId) {
                throw new Exception('Failed to create order');
            }
            
            // Update inventory
            if (!$order->updateInventory()) {
                throw new Exception('Failed to update inventory');
            }
            
            // Process payment
            if (!$order->processPayment()) {
                throw new Exception('Failed to process payment');
            }
            
            // Create notifications
            $order->createNotifications();
            
            return $orderId;
            
        } catch (Exception $e) {
            error_log("Create from direct buy error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get available payment methods
     * 
     * @return array Payment methods
     */
    public static function getPaymentMethods() {
        return [
            'credit_card' => 'Debit/Credit Card',
            'bank_transfer' => 'Bank Transfer',
            'e_wallet' => 'E-Wallet',
            'cash_on_delivery' => 'Cash on Delivery'
        ];
    }
    
    /**
     * Get icon for payment method
     * 
     * @param string $method Payment method
     * @return string Icon class
     */
    public static function getPaymentIcon($method) {
        switch ($method) {
            case 'credit_card':
                return 'credit-card';
            case 'bank_transfer':
                return 'university';
            case 'e_wallet':
                return 'wallet';
            case 'cash_on_delivery':
                return 'money-bill-wave';
            default:
                return 'money-check';
        }
    }
}