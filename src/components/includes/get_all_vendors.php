<?php
// components/includes/get_all_vendors.php
require_once 'PDOconn.php'; // Adjust path if needed

header('Content-Type: application/json'); // Set header for JSON response

$response = [];

try {
    // Fetch ALL vendors, you might add status filtering later
    // Consider adding pagination here if you have many vendors
    $query = "SELECT user_id, username, email, created_at, status
              FROM users
              WHERE user_type = 'vendor'
              ORDER BY created_at DESC"; // Or username ASC

    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $vendors = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $response = $vendors; // Assign fetched data directly

} catch (PDOException $e) {
    error_log("Error fetching all vendors: " . $e->getMessage());
    $response = ['error' => 'Database error fetching vendors.'];
}

echo json_encode($response);
exit();
?>