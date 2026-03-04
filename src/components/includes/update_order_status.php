<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    $response = [
        'success' => false,
        'message' => 'User not logged in'
    ];
    echo json_encode($response);
    exit;
}

// Check if order_id and status are provided
if (!isset($_POST['order_id']) || !isset($_POST['status'])) {
    $response = [
        'success' => false,
        'message' => 'Missing required parameters'
    ];
    echo json_encode($response);
    exit;
}

// Include database connection
require_once '../../components/includes/PDOconn.php';

$order_id = intval($_POST['order_id']);
$status = $_POST['status'];
$update_type = isset($_POST['update_type']) ? $_POST['update_type'] : 'item_status';

// Validate status value based on update type
if ($update_type === 'order_status') {
    // Valid order statuses
    $valid_statuses = ['processing', 'shipped', 'delivered', 'canceled'];
} else {
    // Valid item statuses - using the original enum values
    $valid_statuses = ['ready', 'not_ready'];
}

if (!in_array($status, $valid_statuses)) {
    $response = [
        'success' => false,
        'message' => 'Invalid status value'
    ];
    echo json_encode($response);
    exit;
}

// Get vendor ID from session
$user_id = $_SESSION['user_id'];

try {
    // Find vendor_id from the vendors table based on user_id
    $vendorQuery = "SELECT vendor_id FROM vendors WHERE user_id = ?";
    $vendorStmt = $pdo->prepare($vendorQuery);
    $vendorStmt->bindParam(1, $user_id, PDO::PARAM_INT);
    $vendorStmt->execute();
    
    if ($vendorStmt->rowCount() == 0) {
        $response = [
            'success' => false,
            'message' => 'Vendor account not found'
        ];
        echo json_encode($response);
        exit;
    }
    
    $vendorRow = $vendorStmt->fetch(PDO::FETCH_ASSOC);
    $vendor_id = $vendorRow['vendor_id'];
    
    // Check if the order is already delivered or canceled
    $orderStatusQuery = "SELECT order_status FROM orders WHERE order_id = ?";
    $orderStatusStmt = $pdo->prepare($orderStatusQuery);
    $orderStatusStmt->bindParam(1, $order_id, PDO::PARAM_INT);
    $orderStatusStmt->execute();

    if ($orderStatusStmt->rowCount() > 0) {
        $orderStatusRow = $orderStatusStmt->fetch(PDO::FETCH_ASSOC);
        
        // Prevent status updates if the order is delivered or canceled
        if ($orderStatusRow['order_status'] === 'delivered' || $orderStatusRow['order_status'] === 'canceled') {
            $status_type = $orderStatusRow['order_status'] === 'delivered' ? 'delivered' : 'canceled';
            $response = [
                'success' => false,
                'message' => "Cannot update status for {$status_type} orders"
            ];
            echo json_encode($response);
            exit;
        }
    }

    if ($update_type === 'order_status' && $status === 'shipped') {
        // Check if all items for this order from this vendor are ready
        $readyCheckQuery = "
            SELECT 
                COUNT(*) as total_items,
                SUM(CASE WHEN oi.status = 'ready' THEN 1 ELSE 0 END) as ready_items
            FROM 
                order_items oi
            JOIN 
                products p ON oi.product_id = p.product_id
            WHERE 
                oi.order_id = ? AND p.vendor_id = ?";
        
        $readyCheckStmt = $pdo->prepare($readyCheckQuery);
        $readyCheckStmt->bindParam(1, $order_id, PDO::PARAM_INT);
        $readyCheckStmt->bindParam(2, $vendor_id, PDO::PARAM_INT);
        $readyCheckStmt->execute();
        $readyCheckResult = $readyCheckStmt->fetch(PDO::FETCH_ASSOC);
        
        // If not all items are ready, prevent shipping
        if ($readyCheckResult['total_items'] > 0 && $readyCheckResult['ready_items'] < $readyCheckResult['total_items']) {
            $response = [
                'success' => false,
                'message' => 'All items must be marked as "Ready" before the order can be shipped'
            ];
            echo json_encode($response);
            exit;
        }
    }
    
    // Verify that this order contains products from this vendor
    $verifyQuery = "
        SELECT 
            COUNT(*) as item_count
        FROM 
            order_items oi
        JOIN 
            products p ON oi.product_id = p.product_id
        WHERE 
            oi.order_id = ? AND p.vendor_id = ?";
            
    $verifyStmt = $pdo->prepare($verifyQuery);
    $verifyStmt->bindParam(1, $order_id, PDO::PARAM_INT);
    $verifyStmt->bindParam(2, $vendor_id, PDO::PARAM_INT);
    $verifyStmt->execute();
    $verifyRow = $verifyStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($verifyRow['item_count'] == 0) {
        $response = [
            'success' => false,
            'message' => 'You do not have permission to update this order'
        ];
        echo json_encode($response);
        exit;
    }
    
    // Determine what to update based on update_type
    if ($update_type === 'order_status') {
        // If trying to cancel, check if it's within 24 hours and has the right status
        if ($status === 'canceled') {
            // Get the current order details
            $orderQuery = "
                SELECT 
                    created_at, 
                    order_status
                FROM 
                    orders
                WHERE 
                    order_id = ?";
                    
            $orderStmt = $pdo->prepare($orderQuery);
            $orderStmt->bindParam(1, $order_id, PDO::PARAM_INT);
            $orderStmt->execute();
            $orderDetails = $orderStmt->fetch(PDO::FETCH_ASSOC);
            
            // Calculate time difference
            $orderTime = strtotime($orderDetails['created_at']);
            $currentTime = time();
            $hoursDiff = ($currentTime - $orderTime) / 3600;
            
            // Check if it's been more than 24 hours since order creation
            if ($hoursDiff > 24) {
                $response = [
                    'success' => false,
                    'message' => 'Orders can only be cancelled within 24 hours of being placed'
                ];
                echo json_encode($response);
                exit;
            }
            
            // Check if order is in a status that can be cancelled
            if (!in_array($orderDetails['order_status'], ['pending', 'processing'])) {
                $response = [
                    'success' => false,
                    'message' => 'Only pending or processing orders can be cancelled'
                ];
                echo json_encode($response);
                exit;
            }
        }
        
        // Update the order status in the orders table
        $updateOrderQuery = "
            UPDATE 
                orders
            SET 
                order_status = ?,
                updated_at = NOW()
            WHERE 
                order_id = ?";
                
        $updateOrderStmt = $pdo->prepare($updateOrderQuery);
        $updateOrderStmt->bindParam(1, $status, PDO::PARAM_STR);
        $updateOrderStmt->bindParam(2, $order_id, PDO::PARAM_INT);
        $result = $updateOrderStmt->execute();
        
        if ($result) {
            $response = [
                'success' => true,
                'message' => 'Order status updated successfully',
                'status' => $status,
                'order_id' => $order_id
            ];
            
            // If the order is being cancelled, set all items for this vendor to not ready
            if ($status === 'canceled') {
                $updateItemsQuery = "
                    UPDATE 
                        order_items oi
                    JOIN 
                        products p ON oi.product_id = p.product_id
                    SET 
                        oi.status = 'not_ready'
                    WHERE 
                        oi.order_id = ? AND p.vendor_id = ?";
                        
                $updateItemsStmt = $pdo->prepare($updateItemsQuery);
                $updateItemsStmt->bindParam(1, $order_id, PDO::PARAM_INT);
                $updateItemsStmt->bindParam(2, $vendor_id, PDO::PARAM_INT);
                $updateItemsStmt->execute();

                // Check if order was paid
                $paymentQuery = "SELECT payment_status FROM orders WHERE order_id = ?";
                $paymentStmt = $pdo->prepare($paymentQuery);
                $paymentStmt->bindParam(1, $order_id, PDO::PARAM_INT);
                $paymentStmt->execute();
                $paymentStatus = $paymentStmt->fetchColumn();
                
                if ($paymentStatus === 'paid') {
                    // Update payment status to refunded
                    $updatePaymentQuery = "UPDATE orders SET payment_status = 'refunded' WHERE order_id = ?";
                    $updatePaymentStmt = $pdo->prepare($updatePaymentQuery);
                    $updatePaymentStmt->bindParam(1, $order_id, PDO::PARAM_INT);
                    $updatePaymentStmt->execute();
                    
                    // Update payment record
                    $updatePaymentRecordQuery = "UPDATE payments SET status = 'refunded' WHERE order_id = ?";
                    $updatePaymentRecordStmt = $pdo->prepare($updatePaymentRecordQuery);
                    $updatePaymentRecordStmt->bindParam(1, $order_id, PDO::PARAM_INT);
                    $updatePaymentRecordStmt->execute();
                    
                    // Calculate total order value
                    $orderItemsQuery = "SELECT SUM(oi.quantity * oi.price_at_purchase) as total 
                                    FROM order_items oi
                                    JOIN products p ON oi.product_id = p.product_id
                                    WHERE oi.order_id = ? AND p.vendor_id = ?";
                    $orderItemsStmt = $pdo->prepare($orderItemsQuery);
                    $orderItemsStmt->bindParam(1, $order_id, PDO::PARAM_INT);
                    $orderItemsStmt->bindParam(2, $vendor_id, PDO::PARAM_INT);
                    $orderItemsStmt->execute();
                    $subtotal = $orderItemsStmt->fetchColumn();
                    
                    // Update vendor's total_sales
                    if ($subtotal > 0) {
                        $updateVendorSalesQuery = "UPDATE vendors SET total_sales = total_sales - ? WHERE vendor_id = ?";
                        $updateVendorSalesStmt = $pdo->prepare($updateVendorSalesQuery);
                        $updateVendorSalesStmt->bindParam(1, $subtotal, PDO::PARAM_STR);
                        $updateVendorSalesStmt->bindParam(2, $vendor_id, PDO::PARAM_INT);
                        $updateVendorSalesStmt->execute();
                    }
                }
            }
        } else {
            $response = [
                'success' => false,
                'message' => 'Failed to update order status'
            ];
        }
    } else {
        // Check if an item_id is provided for updating a single item
        if (isset($_POST['item_id']) && !empty($_POST['item_id'])) {
            $item_id = intval($_POST['item_id']);
            
            // Update the specific order item
            $updateItemQuery = "
                UPDATE 
                    order_items oi
                JOIN 
                    products p ON oi.product_id = p.product_id
                SET 
                    oi.status = ?
                WHERE 
                    oi.order_item_id = ? AND p.vendor_id = ?";
                    
            $updateItemStmt = $pdo->prepare($updateItemQuery);
            $updateItemStmt->bindParam(1, $status, PDO::PARAM_STR);
            $updateItemStmt->bindParam(2, $item_id, PDO::PARAM_INT);
            $updateItemStmt->bindParam(3, $vendor_id, PDO::PARAM_INT);
            $result = $updateItemStmt->execute();
            
            if ($result) {
                $response = [
                    'success' => true,
                    'message' => 'Order item status updated successfully',
                    'status' => $status,
                    'item_id' => $item_id
                ];
            } else {
                $response = [
                    'success' => false,
                    'message' => 'Failed to update order item'
                ];
            }
        } else {
            // Update all order items from this vendor to the new status
            $updateItemsQuery = "
                UPDATE 
                    order_items oi
                JOIN 
                    products p ON oi.product_id = p.product_id
                SET 
                    oi.status = ?
                WHERE 
                    oi.order_id = ? AND p.vendor_id = ?";
                    
            $updateItemsStmt = $pdo->prepare($updateItemsQuery);
            $updateItemsStmt->bindParam(1, $status, PDO::PARAM_STR);
            $updateItemsStmt->bindParam(2, $order_id, PDO::PARAM_INT);
            $updateItemsStmt->bindParam(3, $vendor_id, PDO::PARAM_INT);
            $itemsResult = $updateItemsStmt->execute();
    
            if ($itemsResult) {
                $response = [
                    'success' => true,
                    'message' => 'All order items status updated successfully',
                    'status' => $status,
                    'order_id' => $order_id
                ];
            } else {
                $response = [
                    'success' => false,
                    'message' => 'Failed to update order items status'
                ];
            }
        }
    }
} catch (PDOException $e) {
    $response = [
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ];
}

echo json_encode($response);
?>