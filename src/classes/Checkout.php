<?php
/**
 * Checkout Class
 * 
 * Handles checkout process and displays checkout page
 */
class Checkout {
    private $pdo;
    private $userId;
    private $userProfile;
    private $addresses;
    private $checkoutItems;
    private $itemsByVendor;
    private $subtotal;
    private $shippingCostPerVendor;
    private $totalShippingCost;
    private $total;
    private $vendorCount;
    private $itemCount;
    private $paymentMethods;
    private $isDirectBuy = false;
    private $directBuyProductId;
    private $directBuyQuantity;
    
    /**
     * Constructor
     * 
     * @param PDO $pdo Database connection
     * @param int $userId User ID
     */
    public function __construct($pdo, $userId) {
        $this->pdo = $pdo;
        $this->userId = $userId;
        $this->shippingCostPerVendor = 5.00; // Default shipping cost
        $this->paymentMethods = Order::getPaymentMethods();
        
        $this->loadUserProfile();
        $this->loadUserAddresses();
    }
    
    /**
     * Load user profile information
     */
    private function loadUserProfile() {
        $profileQuery = "
            SELECT up.*, u.email
            FROM user_profiles up
            JOIN users u ON up.user_id = u.user_id
            WHERE up.user_id = ?
        ";
        
        $profileStmt = $this->pdo->prepare($profileQuery);
        $profileStmt->execute([$this->userId]);
        $this->userProfile = $profileStmt->fetch(PDO::FETCH_ASSOC);
        
        // If profile doesn't exist, create an empty template
        if (!$this->userProfile) {
            $this->userProfile = [
                'first_name' => '',
                'last_name' => '',
                'email' => '',
                'phone_number' => '',
                'address' => '',
                'city' => '',
                'state' => '',
                'country' => '',
                'postal_code' => ''
            ];
        }
    }
    
    /**
     * Load user's saved addresses
     */
    private function loadUserAddresses() {
        $this->addresses = Address::getUserAddresses($this->pdo, $this->userId);
    }
    
    /**
     * Setup for cart checkout
     */
    public function setupCartCheckout() {
        $cart = new Cart($this->pdo, $this->userId);
        $cartData = $cart->getItems();
        $this->checkoutItems = $cartData['items'];
        $this->subtotal = $cartData['total'];
        
        // Group items by vendor
        $this->groupItemsByVendor();
        
        // Calculate shipping and total
        $this->calculateTotals();
    }
    
    /**
     * Setup for direct buy
     * 
     * @param int $productId Product ID
     * @param int $quantity Quantity
     */
    public function setupDirectBuy($productId, $quantity) {
        $this->isDirectBuy = true;
        $this->directBuyProductId = $productId;
        $this->directBuyQuantity = $quantity;
        
        // Get product details
        $productQuery = "
            SELECT p.*, v.business_name, v.vendor_id
            FROM products p
            JOIN vendors v ON p.vendor_id = v.vendor_id
            WHERE p.product_id = ?
        ";
        
        $productStmt = $this->pdo->prepare($productQuery);
        $productStmt->execute([$productId]);
        $product = $productStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$product) {
            return false;
        }
        
        // Create a simple array similar to cart items
        $this->checkoutItems = [
            [
                'product_id' => $product['product_id'],
                'name' => $product['name'],
                'business_name' => $product['business_name'],
                'vendor_id' => $product['vendor_id'],
                'price_at_addition' => $product['base_price'],
                'quantity' => $quantity,
                'images' => $product['images'],
                'unit' => $product['unit']
            ]
        ];
        
        // Calculate subtotal
        $this->subtotal = $product['base_price'] * $quantity;
        
        // Group items by vendor - for direct buy, this is simple as there's only one vendor
        $this->itemsByVendor = [
            $product['vendor_id'] => [
                'vendor_name' => $product['business_name'],
                'items' => $this->checkoutItems,
                'subtotal' => $this->subtotal
            ]
        ];
        
        // Calculate shipping and total
        $this->calculateTotals();
        
        return true;
    }
    
    /**
     * Group items by vendor
     */
    private function groupItemsByVendor() {
        $this->itemsByVendor = [];
        
        foreach ($this->checkoutItems as $item) {
            $vendorId = $item['vendor_id'];
            if (!isset($this->itemsByVendor[$vendorId])) {
                $this->itemsByVendor[$vendorId] = [
                    'vendor_name' => $item['business_name'],
                    'items' => [],
                    'subtotal' => 0
                ];
            }
            
            $this->itemsByVendor[$vendorId]['items'][] = $item;
            $this->itemsByVendor[$vendorId]['subtotal'] += $item['price_at_addition'] * $item['quantity'];
        }
    }
    
    /**
     * Calculate shipping cost and total
     */
    private function calculateTotals() {
        $this->vendorCount = count($this->itemsByVendor);
        $this->itemCount = count($this->checkoutItems);
        
        // Calculate total shipping cost
        $this->totalShippingCost = $this->shippingCostPerVendor * $this->vendorCount;
        
        // Calculate total
        $this->total = $this->subtotal + $this->totalShippingCost;
    }
    
    /**
     * Process checkout form submission
     * 
     * @param array $formData Form data
     * @return array Result with success status and message/redirect
     */
    public function processCheckout($formData) {
        try {
            $this->pdo->beginTransaction();
            
            // Extract form data
            $firstName = $formData['first_name'] ?? '';
            $lastName = $formData['last_name'] ?? '';
            $email = $formData['email'] ?? '';
            $phone = $formData['phone'] ?? '';
            $address = $formData['address'] ?? '';
            $city = $formData['city'] ?? '';
            $state = $formData['state'] ?? '';
            $country = $formData['country'] ?? '';
            $postalCode = $formData['postal_code'] ?? '';
            $paymentMethod = $formData['payment_method'] ?? '';
            $specialInstructions = $formData['order_notes'] ?? null;
            
            // Update user profile
            $this->updateUserProfile($firstName, $lastName, $phone);
            
            // Create address for the order
            $shippingAddressId = Address::createOrderAddress(
                $this->pdo,
                $this->userId,
                $firstName,
                $lastName,
                $address,
                $city,
                $state,
                $country,
                $postalCode,
                $phone
            );
            
            if (!$shippingAddressId) {
                throw new Exception('Failed to create shipping address');
            }
            
            $createdOrderIds = [];
            
            if ($this->isDirectBuy) {
                // Process direct buy
                $orderId = Order::createFromDirectBuy(
                    $this->pdo,
                    $this->userId,
                    $this->directBuyProductId,
                    $this->directBuyQuantity,
                    $paymentMethod,
                    $shippingAddressId,
                    $shippingAddressId, // Same for billing
                    $this->shippingCostPerVendor,
                    $specialInstructions
                );
                
                if (!$orderId) {
                    throw new Exception('Failed to create direct buy order');
                }
                
                $createdOrderIds[] = $orderId;
                
            } else {
                // Process cart checkout
                $orderIds = Order::createOrdersFromCart(
                    $this->pdo,
                    $this->userId,
                    $this->itemsByVendor,
                    $paymentMethod,
                    $shippingAddressId,
                    $shippingAddressId, // Same for billing
                    $this->shippingCostPerVendor,
                    $specialInstructions
                );
                
                if (!$orderIds) {
                    throw new Exception('Failed to create orders from cart');
                }
                
                $createdOrderIds = $orderIds;
            }
            
            $this->pdo->commit();
            
            // Return success response with redirect info
            if (count($createdOrderIds) == 1) {
                return [
                    'success' => true,
                    'message' => 'Your order has been placed successfully!',
                    'redirect' => 'orderconfirmation-page.php?id=' . $createdOrderIds[0]
                ];
            } else {
                return [
                    'success' => true,
                    'message' => 'Your orders have been placed successfully!',
                    'redirect' => 'orderconfirmation-page.php?ids=' . implode(',', $createdOrderIds)
                ];
            }
            
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            
            return [
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Update user profile with form data
     * 
     * @param string $firstName First name
     * @param string $lastName Last name
     * @param string $phone Phone number
     */
    private function updateUserProfile($firstName, $lastName, $phone) {
        // Check if the user has a profile
        $checkProfileQuery = "SELECT profile_id FROM user_profiles WHERE user_id = ?";
        $checkProfileStmt = $this->pdo->prepare($checkProfileQuery);
        $checkProfileStmt->execute([$this->userId]);
        $profile = $checkProfileStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($profile) {
            // Update contact info only
            $updateProfileQuery = "UPDATE user_profiles SET first_name = ?, last_name = ?, phone_number = ? WHERE user_id = ?";
            $updateProfileStmt = $this->pdo->prepare($updateProfileQuery);
            $updateProfileStmt->execute([$firstName, $lastName, $phone, $this->userId]);
        } else {
            // Create new profile if doesn't exist
            $createProfileQuery = "INSERT INTO user_profiles (user_id, first_name, last_name, phone_number) VALUES (?, ?, ?, ?)";
            $createProfileStmt = $this->pdo->prepare($createProfileQuery);
            $createProfileStmt->execute([$this->userId, $firstName, $lastName, $phone]);
        }
    }
    
    /**
     * Get user profile
     * 
     * @return array User profile
     */
    public function getUserProfile() {
        return $this->userProfile;
    }
    
    /**
     * Get user addresses
     * 
     * @return array User addresses
     */
    public function getUserAddresses() {
        return $this->addresses;
    }
    
    /**
     * Get checkout items
     * 
     * @return array Checkout items
     */
    public function getCheckoutItems() {
        return $this->checkoutItems;
    }
    
    /**
     * Get items grouped by vendor
     * 
     * @return array Items by vendor
     */
    public function getItemsByVendor() {
        return $this->itemsByVendor;
    }
    
    /**
     * Get subtotal
     * 
     * @return float Subtotal
     */
    public function getSubtotal() {
        return $this->subtotal;
    }
    
    /**
     * Get shipping cost per vendor
     * 
     * @return float Shipping cost per vendor
     */
    public function getShippingCostPerVendor() {
        return $this->shippingCostPerVendor;
    }
    
    /**
     * Get total shipping cost
     * 
     * @return float Total shipping cost
     */
    public function getTotalShippingCost() {
        return $this->totalShippingCost;
    }
    
    /**
     * Get total
     * 
     * @return float Total
     */
    public function getTotal() {
        return $this->total;
    }
    
    /**
     * Get vendor count
     * 
     * @return int Vendor count
     */
    public function getVendorCount() {
        return $this->vendorCount;
    }
    
    /**
     * Get item count
     * 
     * @return int Item count
     */
    public function getItemCount() {
        return $this->itemCount;
    }
    
    /**
     * Get payment methods
     * 
     * @return array Payment methods
     */
    public function getPaymentMethods() {
        return $this->paymentMethods;
    }
    
    /**
     * Check if this is a direct buy
     * 
     * @return bool Is direct buy
     */
    public function isDirectBuy() {
        return $this->isDirectBuy;
    }
    
    /**
     * Get direct buy product ID
     * 
     * @return int|null Product ID
     */
    public function getDirectBuyProductId() {
        return $this->directBuyProductId;
    }
    
    /**
     * Get direct buy quantity
     * 
     * @return int|null Quantity
     */
    public function getDirectBuyQuantity() {
        return $this->directBuyQuantity;
    }
}