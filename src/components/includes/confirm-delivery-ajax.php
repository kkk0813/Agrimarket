<?php
session_start();
require_once 'PDOconn.php';
require_once '../../classes/Order.php';
require_once '../../classes/Notification.php';

// Set content type to JSON
header('Content-Type: application/json');

// Verify user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Please log in to confirm delivery'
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

// Get order information
$orderQuery = "SELECT * FROM orders WHERE order_id = ? AND user_id = ?";
$orderStmt = $pdo->prepare($orderQuery);
$orderStmt->execute([$orderId, $userId]);
$order = $orderStmt->fetch(PDO::FETCH_ASSOC);

// Verify order exists and belongs to this user
if (!$order) {
    echo json_encode([
        'success' => false,
        'message' => 'Order not found or access denied'
    ]);
    exit;
}

// Verify order is in shipped status
if ($order['order_status'] !== 'shipped') {
    echo json_encode([
        'success' => false,
        'message' => 'Only shipped orders can be confirmed as delivered'
    ]);
    exit;
}

try {
    // Update order status to delivered
    $updateQuery = "UPDATE orders SET order_status = 'delivered', updated_at = NOW() WHERE order_id = ?";
    $updateStmt = $pdo->prepare($updateQuery);
    $updateStmt->execute([$orderId]);
    
    // Format order number for notifications
    $orderNumber = 'ORD-' . str_pad($orderId, 6, '0', STR_PAD_LEFT);
    
    // Create notification for customer
    $customerNotification = new Notification($pdo, $userId);
    $customerNotification->create(
        'order',
        "Your order {$orderNumber} has been marked as delivered.",
        "orderdetail-page.php?id={$orderId}"
    );
    
    // Create notification for vendor if applicable
    if ($order['vendor_id']) {
        $vendorUserQuery = "SELECT user_id FROM vendors WHERE vendor_id = ?";
        $vendorUserStmt = $pdo->prepare($vendorUserQuery);
        $vendorUserStmt->execute([$order['vendor_id']]);
        $vendorUser = $vendorUserStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($vendorUser) {
            $vendorNotification = new Notification($pdo, $vendorUser['user_id']);
            $vendorNotification->create(
                'order',
                "Order {$orderNumber} has been confirmed as delivered by the customer.",
                "order_details-page.php?order_id={$orderId}"
            );
        }
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Thank you for confirming delivery of your order!'
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error updating order: ' . $e->getMessage()
    ]);
}
?>