<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    $response = [
        'success' => false,
        'message' => 'User not logged in',
        'all_ready' => false
    ];
    echo json_encode($response);
    exit;
}

// Check if order_id is provided
if (!isset($_POST['order_id'])) {
    $response = [
        'success' => false,
        'message' => 'Missing required parameters',
        'all_ready' => false
    ];
    echo json_encode($response);
    exit;
}

// Include database connection
require_once '../../components/includes/PDOconn.php';

$order_id = intval($_POST['order_id']);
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
            'message' => 'Vendor account not found',
            'all_ready' => false
        ];
        echo json_encode($response);
        exit;
    }
    
    $vendorRow = $vendorStmt->fetch(PDO::FETCH_ASSOC);
    $vendor_id = $vendorRow['vendor_id'];
    
    // Check if all items are ready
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
    
    $allReady = ($readyCheckResult['total_items'] > 0 && $readyCheckResult['ready_items'] == $readyCheckResult['total_items']);
    
    $response = [
        'success' => true,
        'all_ready' => $allReady,
        'total_items' => $readyCheckResult['total_items'],
        'ready_items' => $readyCheckResult['ready_items']
    ];
    
} catch (PDOException $e) {
    $response = [
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage(),
        'all_ready' => false
    ];
}

echo json_encode($response);
?>