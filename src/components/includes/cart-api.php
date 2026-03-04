<?php
/**
 * AgriMarket Cart API
 * 
 * This file serves as an endpoint for cart operations
 */

session_start();
require_once 'PDOconn.php';
require_once 'cart-functions.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to access cart features']);
    exit;
}

$userId = $_SESSION['user_id'];

// Handle different actions based on the 'action' parameter
$action = $_POST['action'] ?? '';

switch ($action) {
    case 'add':
        // Check required parameters
        if (!isset($_POST['product_id'])) {
            echo json_encode(['success' => false, 'message' => 'Missing product ID']);
            exit;
        }
        
        $productId = intval($_POST['product_id']);
        $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
        
        if ($quantity < 1) {
            echo json_encode(['success' => false, 'message' => 'Quantity must be at least 1']);
            exit;
        }
        
        $result = addToCart($pdo, $userId, $productId, $quantity);
        echo json_encode($result);
        break;
        
    case 'update':
        // Check required parameters
        if (!isset($_POST['item_id']) || !isset($_POST['quantity'])) {
            echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
            exit;
        }
        
        $itemId = intval($_POST['item_id']);
        $quantity = intval($_POST['quantity']);
        
        if ($quantity < 1) {
            echo json_encode(['success' => false, 'message' => 'Quantity must be at least 1']);
            exit;
        }
        
        $result = updateCartItem($pdo, $userId, $itemId, $quantity);
        echo json_encode($result);
        break;
        
    case 'remove':
        // Check required parameters
        if (!isset($_POST['item_id'])) {
            echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
            exit;
        }
        
        $itemId = intval($_POST['item_id']);
        $result = removeCartItem($pdo, $userId, $itemId);
        echo json_encode($result);
        break;
        
    case 'get_count':
        // Get cart count for the user
        $count = getCartCount($pdo, $userId);
        echo json_encode(['success' => true, 'count' => $count]);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action specified']);
        break;
}