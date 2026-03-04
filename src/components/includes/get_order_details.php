<?php
// components/includes/get_order_details.php

// Add error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Keep 0 for production, 1 for debugging
ini_set('log_errors', 1);     // Log errors instead of displaying

header('Content-Type: application/json'); // Ensure correct content type

// Start session if not already started (important for potential auth checks)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once 'PDOconn.php'; // Make sure the path is correct

// Check if $pdo was created
if (!isset($pdo) || !$pdo instanceof PDO) {
    error_log("CRITICAL: PDO variable not set correctly after including PDOconn.php in get_order_details.php");
    echo json_encode(['error' => 'Database connection failed to initialize. Check server logs.']);
    exit;
}

$response = ['error' => 'Invalid request']; // Default error response

if (isset($_GET['id'])) {
    $orderId_raw = $_GET['id'];
    $orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    error_log("Attempting to fetch details for raw ID: $orderId_raw, Filtered ID: " . var_export($orderId, true));

    if ($orderId) {
        try {
            // --- Fetch Order Core Details and JOIN with Addresses ---
            $queryOrder = "SELECT
                o.order_id, o.user_id, o.created_at,
                o.total_amount, o.order_status,
                o.shipping_address_id,
                u.username AS customer_name,
                a.recipient_name, a.street_address, a.city, a.state, a.postal_code, a.country,
                a.phone_number AS shipping_phone_number
            FROM orders o
            JOIN users u ON o.user_id = u.user_id
            LEFT JOIN addresses a ON o.shipping_address_id = a.address_id
            WHERE o.order_id = :order_id"; // Use placeholder in PHP

            $stmtOrder = $pdo->prepare($queryOrder);
            $stmtOrder->bindParam(':order_id', $orderId, PDO::PARAM_INT); // Binding the value
            $stmtOrder->execute();

            // ***** THIS LINE NEEDS TO BE HERE *****
            $orderDetails = $stmtOrder->fetch(PDO::FETCH_ASSOC); // Fetch the result row
            // **************************************

            if ($orderDetails) { // NOW check if $orderDetails received data
                // --- Fetch Order Items ---
                // Using price_at_purchase as requested in previous messages
                // MAKE SURE this column exists in your order_items table
                $queryItems = "SELECT
                                   oi.quantity,
                                   oi.price_at_purchase AS price_per_unit,
                                   p.name AS product_name
                               FROM order_items oi
                               JOIN products p ON oi.product_id = p.product_id
                               WHERE oi.order_id = :order_id";

                $stmtItems = $pdo->prepare($queryItems);
                $stmtItems->bindParam(':order_id', $orderId, PDO::PARAM_INT);
                $stmtItems->execute();
                $orderItems = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

                // Combine order details and items
                $response = $orderDetails;
                $response['items'] = $orderItems ?: [];

            } else {
                // This means the first fetch returned false (no row found for that ID)
                $response = ['error' => 'Order not found.'];
            }

        } catch (PDOException $e) {
            error_log("Database error fetching order details (ID: $orderId): " . $e->getMessage()); // Log the detailed error
            $response = ['error' => 'Database error fetching order details. Please check logs.'];
        } catch (Exception $e) {
            error_log("General error fetching order details (ID: $orderId): " . $e->getMessage());
            $response = ['error' => 'An unexpected error occurred.'];
        }
    } else {
        error_log("Invalid Order ID format received. Raw: $orderId_raw");
        $response = ['error' => 'Invalid Order ID format.'];
    }
} else {
     error_log("Order ID not provided in request.");
     $response = ['error' => 'Order ID not provided.'];
}

// Output the JSON response
echo json_encode($response);
exit;
?>