<?php
/**
 * Process Order
 * 
 * This file processes the checkout form submission
 */

// Start session and include necessary files
ob_start();
session_start();
require_once 'PDOconn.php';
require_once '../../classes/Cart.php';
require_once '../../classes/Order.php';
require_once '../../classes/Address.php';
require_once '../../classes/Checkout.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login-page.php?redirect=checkout-page.php");
    exit;
}

$userId = $_SESSION['user_id'];

// Validate form submission
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['errors'] = ['Invalid request method'];
    header("Location: ../../checkout-page.php");
    exit;
}

// Process the checkout using our Checkout class
$checkout = new Checkout($pdo, $userId);

// Setup checkout based on whether it's a direct buy or cart checkout
if (isset($_POST['is_direct_buy']) && $_POST['is_direct_buy'] == 1) {
    // Direct buy
    $productId = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity']);
    $result = $checkout->setupDirectBuy($productId, $quantity);
    
    if (!$result) {
        $_SESSION['errors'] = ['Invalid product or quantity'];
        header("Location: ../../shop-page.php");
        exit;
    }
} else {
    // Cart checkout
    $checkout->setupCartCheckout();
}

// Process the checkout
$result = $checkout->processCheckout($_POST);

if ($result['success']) {
    // Set success message and redirect
    $_SESSION['success_message'] = $result['message'];
    header("Location: ../../" . $result['redirect']);
    exit;
} else {
    // Set error message and redirect back to checkout
    $_SESSION['errors'] = [$result['message']];
    header("Location: ../../checkout-page.php");
    exit;
}

ob_end_flush();