<?php
// components/includes/process_refund.php

// Must be at the very top
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json'); // Set header for JSON response
require_once 'PDOconn.php'; // Ensure correct path relative to THIS file

// --- Security Check: Ensure ADMIN is logged in ---
// *** ADJUST 'admin' IF YOUR ADMIN USER TYPE IS DIFFERENT ***
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    error_log("Unauthorized refund attempt by user ID: " . ($_SESSION['user_id'] ?? 'Guest'));
    // Set HTTP response code for unauthorized access
    http_response_code(403); // Forbidden
    echo json_encode(['success' => false, 'message' => 'Unauthorized: Admin access required.']);
    exit;
}

$response = ['success' => false, 'message' => 'Invalid request.']; // Default error

// --- Get Input Data ---
// Use INPUT_POST since the JS fetch uses method: 'POST'
$orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);

// --- Validate Input ---
if (empty($orderId)) {
    $response['message'] = 'Invalid or missing Order ID.';
     // Set HTTP response code for bad request
    http_response_code(400); // Bad Request
    echo json_encode($response);
    exit;
}

// --- Database Operation (using Transaction) ---
// Check if $pdo object exists from PDOconn.php
if (!isset($pdo) || !$pdo instanceof PDO) {
     error_log("Database connection object (\$pdo) not available in process_refund.php.");
     http_response_code(500); // Internal Server Error
     echo json_encode(['success' => false, 'message' => 'Database connection error.']);
     exit;
}

$pdo->beginTransaction();

try {
    // Prepare the UPDATE statement with specific conditions
    // *** MAKE SURE 'canceled' SPELLING MATCHES YOUR DATABASE ***
    $updateSql = "UPDATE orders
                  SET payment_status = 'refunded',
                      updated_at = NOW() -- Update timestamp
                  WHERE order_id = :order_id
                    AND order_status = 'canceled' -- CORRECTED SPELLING if needed
                    AND payment_status = 'paid'";   // IMPORTANT: Must have been paid

    $updateStmt = $pdo->prepare($updateSql);
    $updateStmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
    $success = $updateStmt->execute();

    if (!$success) {
        // Catches execution errors (syntax, connection issue, etc.)
        throw new PDOException("Database execution failed while updating refund status. Info: " . implode(":", $updateStmt->errorInfo()));
    }

    // Check if any row was actually updated
    $rowCount = $updateStmt->rowCount();

    if ($rowCount === 1) {
        // Successfully updated one row
        
        // Get the user_id for the refunded order
        $userQuery = "SELECT user_id FROM orders WHERE order_id = :order_id";
        $userStmt = $pdo->prepare($userQuery);
        $userStmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
        $userStmt->execute();
        $userId = $userStmt->fetchColumn();
        
        // Create notification for the user
        if ($userId) {
            require_once '../../classes/Notification.php';
            require_once '../../classes/Database.php';
            
            $db = Database::getInstance();
            $notificationManager = new Notification($db, $userId);
            
            // Create notification message
            $message = "Your refund for Order #{$orderId} has been processed successfully.";
            $link = "orderhistory-page.php"; // Link to order history page
            
            // Send notification
            $notificationManager->createNotification($message, 'order', $link);
        }
        
        $pdo->commit(); // Commit Transaction
        $response = ['success' => true, 'message' => "Order #{$orderId} payment status updated to refunded."];
    } elseif ($rowCount === 0) {
        // No rows updated - likely didn't meet the WHERE conditions
        $pdo->rollBack(); // Rollback (though nothing changed)
        // Check the current status to give a better message
        $checkStmt = $pdo->prepare("SELECT order_status, payment_status FROM orders WHERE order_id = :order_id");
        $checkStmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
        $checkStmt->execute();
        $currentStatus = $checkStmt->fetch(PDO::FETCH_ASSOC);

        if ($currentStatus && $currentStatus['payment_status'] === 'refunded') {
             $response['message'] = "Order #{$orderId} has already been refunded.";
        } elseif ($currentStatus && $currentStatus['order_status'] !== 'canceled') { // Check spelling here too!
             $response['message'] = "Order #{$orderId} could not be refunded because its status is not 'canceled'. Current status: " . $currentStatus['order_status'];
        } elseif ($currentStatus && $currentStatus['payment_status'] !== 'paid') {
            $response['message'] = "Order #{$orderId} could not be refunded because its payment status was not 'paid'. Current status: " . $currentStatus['payment_status'];
        } elseif (!$currentStatus) {
             $response['message'] = "Order #{$orderId} not found.";
              http_response_code(404); // Not Found
        } else {
             $response['message'] = "Could not process refund for Order #{$orderId}. Order status or payment status did not meet criteria.";
              http_response_code(409); // Conflict - state prevents action
        }
    } else {
        // Should not happen with primary key, but safety check
        $pdo->rollBack();
        $response['message'] = "Unexpected error: Multiple rows affected.";
        error_log("Refund Warning: Multiple rows ({$rowCount}) affected for order ID {$orderId}.");
         http_response_code(500); // Internal Server Error
    }

} catch (PDOException $e) {
    $pdo->rollBack(); // Rollback on database errors
    error_log("Database error processing refund (Order ID: $orderId): " . $e->getMessage());
    $response['message'] = 'Database error. Could not process refund.';
     http_response_code(500); // Internal Server Error
} catch (Exception $e) {
    $pdo->rollBack(); // Rollback on general errors
    error_log("General error processing refund (Order ID: $orderId): " . $e->getMessage());
    $response['message'] = 'An unexpected error occurred.';
     http_response_code(500); // Internal Server Error
}

// Ensure response code is set based on success/failure if not already set by specific errors
if (!headers_sent() && !isset($response['success'])) { // Set default error if no specific code was hit
    http_response_code(500);
} elseif ($response['success'] === true && !headers_sent()) {
     http_response_code(200); // OK
}


echo json_encode($response);
exit();
?>