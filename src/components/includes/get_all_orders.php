<?php
// components/includes/get_all_orders.php
require_once 'PDOconn.php'; // Adjust path if needed

header('Content-Type: application/json'); // Set header for JSON response

$response = [];

try {
    // Fetch ALL orders, joining with users table for customer name
    // Add pagination later if needed for performance
    $query = "SELECT o.order_id, u.username AS customer_name, o.total_amount, o.order_status, o.created_at
              FROM orders o
              JOIN users u ON o.user_id = u.user_id
              -- WHERE u.user_type = 'customer' -- Optional: Ensure user is a customer
              ORDER BY o.created_at DESC";

    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $response = $orders; // Assign fetched data directly

} catch (PDOException $e) {
    error_log("Error fetching all orders: " . $e->getMessage());
    $response = ['error' => 'Database error fetching orders.'];
}

echo json_encode($response);
exit();
?>