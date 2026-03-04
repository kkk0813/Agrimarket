<?php
/**
 * AgriMarket Cart Functions
 * 
 * This file contains wrapper functions that use the Cart class
 * to maintain backward compatibility with existing code
 */

// Include the Cart class
require_once __DIR__ . '/../../classes/Cart.php';

/**
 * Adds a product to the user's cart
 * 
 * @param PDO $pdo Database connection
 * @param int $userId User ID
 * @param int $productId Product ID
 * @param int $quantity Quantity to add
 * @return array Response with success status and message
 */
function addToCart($pdo, $userId, $productId, $quantity = 1) {
    $cart = new Cart($pdo, $userId);
    return $cart->addToCart($productId, $quantity);
}

/**
 * Updates the quantity of an item in the cart
 * 
 * @param PDO $pdo Database connection
 * @param int $userId User ID
 * @param int $itemId Cart item ID
 * @param int $quantity New quantity
 * @return array Response with success status and message
 */
function updateCartItem($pdo, $userId, $itemId, $quantity) {
    $cart = new Cart($pdo, $userId);
    return $cart->updateItem($itemId, $quantity);
}

/**
 * Removes an item from the cart
 * 
 * @param PDO $pdo Database connection
 * @param int $userId User ID
 * @param int $itemId Cart item ID
 * @return array Response with success status and message
 */
function removeCartItem($pdo, $userId, $itemId) {
    $cart = new Cart($pdo, $userId);
    return $cart->removeItem($itemId);
}

/**
 * Gets the active cart ID for a user or creates a new one
 * This is kept for backward compatibility but uses the Cart class internally
 * 
 * @param PDO $pdo Database connection
 * @param int $userId User ID
 * @return int Cart ID
 */
function getOrCreateCart($pdo, $userId) {
    $cart = new Cart($pdo, $userId);
    return $cart->getActiveCartId();
}

/**
 * Gets the total and count for a cart
 * Kept for compatibility
 * 
 * @param PDO $pdo Database connection
 * @param int $cartId Cart ID
 * @return array Cart statistics (total and count)
 */
function getCartStats($pdo, $cartId) {
    // We need the user_id to create a Cart object
    $userQuery = "
        SELECT user_id FROM shopping_carts
        WHERE cart_id = ?
        LIMIT 1
    ";
    
    $userStmt = $pdo->prepare($userQuery);
    $userStmt->execute([$cartId]);
    $userData = $userStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$userData) {
        return [
            'total' => 0,
            'count' => 0
        ];
    }
    
    $cart = new Cart($pdo, $userData['user_id']);
    return $cart->getCartStats();
}

/**
 * Gets the current cart items for a user
 * 
 * @param PDO $pdo Database connection
 * @param int $userId User ID
 * @return array Cart items and total
 */
function getCartItems($pdo, $userId) {
    $cart = new Cart($pdo, $userId);
    return $cart->getItems();
}

/**
 * Gets the cart count for a user
 * 
 * @param PDO $pdo Database connection
 * @param int $userId User ID
 * @return int Cart count
 */
function getCartCount($pdo, $userId) {
    $cart = new Cart($pdo, $userId);
    return $cart->getCartCount();
}