<?php
// components/includes/updateCategoryDescription.php
session_start();
// Ensure this path is correct relative to the script's location
require_once 'PDOconn.php';

// Define the redirect location (relative path from this script)
$redirect_location = '../../productCategories-page.php';

// --- Main Logic: Only proceed for POST requests ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // --- Input Validation ---
    if (isset($_POST['category_id'], $_POST['category_description']) && is_numeric($_POST['category_id'])) {

        $id = trim($_POST['category_id']);
        $description = trim($_POST['category_description']);

        // --- Database Interaction ---
        try {
            $updateQuery = "UPDATE product_categories SET description = :description WHERE category_id = :id";
            $stmt = $pdo->prepare($updateQuery);

            // Bind parameters (PDO::PARAM_INT for ID, PDO::PARAM_STR for description)
            $stmt->bindParam(':description', $description, PDO::PARAM_STR);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);

            // Execute and check results
            if ($stmt->execute()) {
                if ($stmt->rowCount() > 0) {
                    // Update successful
                    $_SESSION['message'] = ['type' => 'success', 'text' => 'Category description updated successfully.'];
                } else {
                    // Query executed, but no rows affected (description might be unchanged)
                    $_SESSION['message'] = ['type' => 'info', 'text' => 'No changes detected for the category description.'];
                }
            } else {
                // Execution failed (rare with PDO prepare/execute if no exception)
                $_SESSION['message'] = ['type' => 'error', 'text' => 'Failed to execute the update query.'];
            }
        } catch (PDOException $e) {
            // Log the detailed database error (important for debugging)
            error_log("Database error updating category description (ID: $id): " . $e->getMessage());
            // Set user-friendly error message
            $_SESSION['message'] = ['type' => 'error', 'text' => 'A database error occurred. Could not update description.'];
        }
    } else {
        // --- Handle Invalid Input ---
        $_SESSION['message'] = ['type' => 'error', 'text' => 'Invalid data received. Category ID and Description are required.'];
        // Refined error message slightly for clarity
    }
} else {
    // --- Handle Incorrect Request Method ---
    $_SESSION['message'] = ['type' => 'error', 'text' => 'Invalid request method. Please use the form.'];
     // Refined error message slightly for clarity
}

// --- Redirect ---
// Redirect back regardless of success or failure, using the session message for feedback
header("Location: " . $redirect_location);
exit(); // Ensure script termination after redirect
?>