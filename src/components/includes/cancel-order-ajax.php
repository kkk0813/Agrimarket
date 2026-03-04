<?php
session_start();
require_once 'PDOconn.php';
require_once '../../classes/Order.php';

// Set content type to JSON
header('Content-Type: application/json');

// Verify user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Please log in to cancel your order'
    ]);
    exit;
}

// Verify order ID was provided
if (!isset($_POST['order_id']) || empty($_POST['order_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid order information'
    ]);
    exit;
}

$orderId = (int)$_POST['order_id'];
$userId = $_SESSION['user_id'];

// Create Order object
$order = new Order($pdo, $userId, null, $orderId);

// Execute cancel order method
$result = $order->cancelOrder();

// Return the result as JSON
echo json_encode($result);
?>