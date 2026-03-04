<?php
// components/includes/get_vendor_details.php
require_once 'PDOconn.php'; // Adjust path if needed

header('Content-Type: application/json'); // Set header for JSON response

$response = ['error' => 'Invalid request or vendor not found.']; // Default error response

// Get Vendor ID from URL and Validate
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $vendor_id = (int)$_GET['id'];

    try {
        // Adjust columns based on your 'users' table and potentially a 'profiles' table
        $query = "SELECT user_id, username, email, created_at, status
                     -- Add other columns like full_name, phone, address if available
                     -- Example from a joined profiles table: p.business_name, p.address, p.phone
              FROM users u
              -- LEFT JOIN vendor_profiles p ON u.user_id = p.user_id -- Example join
              WHERE u.user_id = :id AND u.user_type = 'vendor'";

        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':id', $vendor_id, PDO::PARAM_INT);
        $stmt->execute();
        $vendor = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($vendor) {
            $response = $vendor; // Return the vendor data
        } else {
             $response['error'] = 'Vendor not found.'; // More specific error
        }

    } catch (PDOException $e) {
        error_log("Database Error fetching vendor details (ID: $vendor_id): " . $e->getMessage());
        $response['error'] = 'Database error fetching vendor details.';
    }
}

echo json_encode($response);
exit();
?>