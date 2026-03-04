<?php
// order-confirmation.php
require_once 'components/includes/PDOconn.php';
include 'components/header.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login-page.php");
    exit;
}

// Get order IDs from URL parameters
$orderIds = [];
if (isset($_GET['id'])) {
    // Single order ID
    $orderIds[] = intval($_GET['id']);
} elseif (isset($_GET['ids'])) {
    // Multiple order IDs separated by commas
    $orderIds = array_map('intval', explode(',', $_GET['ids']));
}

// If no valid order IDs found, redirect to home
if (empty($orderIds)) {
    header("Location: home-page.php");
    exit;
}

// Fetch orders data
$orders = [];
$orderTotal = 0;
$vendorCount = 0;
$paymentMethod = '';

foreach ($orderIds as $orderId) {
    $orderQuery = "SELECT o.*, 
                         v.business_name AS vendor_name,
                         p.payment_method AS payment_method_name,
                         (SELECT COUNT(*) FROM order_items WHERE order_id = o.order_id) AS item_count 
                  FROM orders o
                  LEFT JOIN vendors v ON o.vendor_id = v.vendor_id
                  LEFT JOIN payments p ON o.order_id = p.order_id
                  WHERE o.order_id = ? AND o.user_id = ?";
    $orderStmt = $pdo->prepare($orderQuery);
    $orderStmt->execute([$orderId, $_SESSION['user_id']]);
    $order = $orderStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($order) {
        $orders[] = $order;
        $orderTotal += floatval($order['total_amount']);
        $vendorCount++;
        
        // Just use payment method from first order
        if (empty($paymentMethod) && !empty($order['payment_method'])) {
            $paymentMethod = $order['payment_method'];
        }
    }
}

// If no valid orders found, redirect to home
if (empty($orders)) {
    header("Location: home-page.php");
    exit;
}

// Format the IDs for easier linking
$orderIdsString = implode(',', $orderIds);
?>

<div class="container">
    <div class="order-confirmation">
        <div class="confirmation-icon">
            <i class="fas fa-check-circle"></i>
            <h1>Thank You for Your Order<?php echo count($orders) > 1 ? 's' : ''; ?>!</h1>
            <p><?php echo count($orders) > 1 ? 'Your orders have been placed successfully!' : 'Your order has been placed successfully!'; ?></p>
        </div>
        
        <?php if (count($orders) > 1): ?>
        <!-- Multiple orders info -->
        <div class="multi-order-info" style="text-align: center; margin-bottom: 30px;">
            <div style="background-color: #e8f5e9; border-radius: 8px; padding: 15px; display: inline-block; margin: 0 auto; border-left: 4px solid #4CAF50;">
                <p style="margin: 0; color: #2e7d32;">
                    <i class="fas fa-info-circle"></i> 
                    We've created <strong><?php echo count($orders); ?></strong> separate orders from 
                    <strong><?php echo count($orders); ?></strong> different vendors.
                </p>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Order cards -->
        <div class="orders-container" style="margin: 30px 0;">
            <?php foreach ($orders as $index => $order): ?>
            <div class="order-card" style="background-color: white; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); padding: 20px; margin-bottom: 20px; border-left: 4px solid #4CAF50;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px;">
                    <div>
                        <h3 style="margin: 0 0 5px 0; color: #2e7d32;">Order #<?php echo $order['order_id']; ?></h3>
                        <p style="margin: 0; color: #666; font-size: 0.9rem;">
                            Vendor: <strong><?php echo htmlspecialchars($order['vendor_name'] ?? 'Unknown Vendor'); ?></strong>
                        </p>
                    </div>
                    <div style="text-align: right;">
                        <p style="margin: 0; font-weight: bold;">RM<?php echo number_format($order['total_amount'], 2); ?></p>
                        <p style="margin: 5px 0 0 0; color: #666; font-size: 0.85rem;">
                            <?php echo $order['item_count']; ?> item<?php echo $order['item_count'] > 1 ? 's' : ''; ?>
                        </p>
                    </div>
                </div>
                
                <div style="display: flex; justify-content: space-between; padding: 10px 0; border-top: 1px solid #eee; font-size: 0.9rem;">
                    <div>
                        <p style="margin: 0; color: #666;">Status: <span style="color: #2e7d32; font-weight: 500;"><?php echo ucfirst($order['order_status']); ?></span></p>
                    </div>
                    <div>
                        <a href="orderdetail-page.php?id=<?php echo $order['order_id']; ?>" style="color: #4CAF50; text-decoration: none;">
                            View Details <i class="fas fa-chevron-right" style="font-size: 0.8rem;"></i>
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Payment information -->
        <div class="payment-info" style="background-color: white; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); padding: 20px; margin-bottom: 30px;">
            <h3>Payment Information</h3>
            <p>Method: <?php echo ucfirst(str_replace('_', ' ', $paymentMethod)); ?></p>
            <p>Status: <?php echo ucfirst($orders[0]['payment_status']); ?></p>
            <?php if (count($orders) > 1): ?>
            <p>Total Amount: <strong>RM<?php echo number_format($orderTotal, 2); ?></strong> (across <?php echo count($orders); ?> orders)</p>
            <?php endif; ?>
        </div>
        
        <div class="next-steps">
            <h3>What's Next?</h3>
            <p>You'll receive confirmation emails shortly for <?php echo count($orders) > 1 ? 'each of your orders' : 'your order'; ?>.</p>
            <p>You can track <?php echo count($orders) > 1 ? 'all your orders' : 'your order'; ?> in <a href="orderhistory-page.php">Order History</a>.</p>
        </div>
        
        <div class="action-buttons">
            <a href="home-page.php" class="btn btn-primary">Continue Shopping</a>
            <?php if (count($orders) == 1): ?>
                <a href="orderdetail-page.php?id=<?php echo $orders[0]['order_id']; ?>" class="btn">View Order Details</a>
            <?php else: ?>
                <a href="orderhistory-page.php" class="btn">View All Orders</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
    .order-confirmation {
        max-width: 800px;
        margin: 0 auto;
        padding: 30px 0;
    }
    
    .confirmation-icon {
        text-align: center;
        margin-bottom: 30px;
    }
    
    .confirmation-icon i {
        font-size: 5rem;
        color: #4CAF50;
        margin-bottom: 20px;
    }
    
    .confirmation-icon h1 {
        color: #2e7d32;
        margin-bottom: 10px;
    }
    
    .next-steps, .payment-info {
        margin-bottom: 30px;
    }
    
    .action-buttons {
        display: flex;
        gap: 15px;
        justify-content: center;
        margin-top: 30px;
    }
    
    .btn {
        min-width: 150px;
        text-align: center;
    }
</style>

<?php include 'components/footer.php'; ?>