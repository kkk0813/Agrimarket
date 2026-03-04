<?php
// components/includes/deleteCategory.php
session_start(); // Start session to store messages
require_once 'PDOconn.php'; // Ensure correct path to your PDO connection file

// Define the redirect location (relative to this script's location)
$redirect_location = '../../productCategories-page.php';

// --- Check if the request method is POST ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // --- Validate if category_id is set and is a number ---
    if (isset($_POST['category_id']) && is_numeric($_POST['category_id'])) {

        $category_id = trim($_POST['category_id']);

        // --- IMPORTANT CONSIDERATION: Foreign Key Constraints ---
        // Before deleting a category, you SHOULD check if any products
        // are linked to this category_id, especially if your database
        // has foreign key constraints set to RESTRICT or NO ACTION.
        // If you delete a category with linked products, it might cause
        // a database error or leave orphaned products depending on your setup.

        // --- Simple Deletion (Proceed with caution if you have constraints) ---
        try {
            // Prepare the DELETE statement
            $deleteQuery = "DELETE FROM product_categories WHERE category_id = :id";
            $stmt = $pdo->prepare($deleteQuery);

            // Bind the category ID parameter
            $stmt->bindParam(':id', $category_id, PDO::PARAM_INT);

            // Execute the delete operation
            if ($stmt->execute()) {
                // Check if a row was actually deleted
                if ($stmt->rowCount() > 0) {
                    $_SESSION['message'] = ['type' => 'success', 'text' => 'Category deleted successfully.'];
                } else {
                    // This could happen if the ID didn't exist (e.g., deleted in another tab)
                    $_SESSION['message'] = ['type' => 'error', 'text' => 'Category not found or already deleted.'];
                }
            } else {
                // Execution failed for some reason (rare if prepare worked)
                $_SESSION['message'] = ['type' => 'error', 'text' => 'Failed to execute the delete query.'];
            }

        } catch (PDOException $e) {
            // --- Handle potential database errors (like Foreign Key constraints) ---
            error_log("Database error deleting category (ID: $category_id): " . $e->getMessage()); // Log the detailed error

            // Check for foreign key constraint violation error code (e.g., 1451 for MySQL)
            if ($e->getCode() == '23000' || $e->getCode() == 1451) {
                 $_SESSION['message'] = ['type' => 'error', 'text' => 'Cannot delete category. It is currently linked to existing products. Please remove or reassign products first.'];
            } else {
                // Generic database error
                $_SESSION['message'] = ['type' => 'error', 'text' => 'A database error occurred. Could not delete category.'];
            }
        }

    } else {
        // category_id was missing or not numeric in the POST request
        $_SESSION['message'] = ['type' => 'error', 'text' => 'Invalid request. Category ID not provided or invalid.'];
    }

} else {
    // The request was not a POST request
    $_SESSION['message'] = ['type' => 'error', 'text' => 'Invalid request method.'];
}

// --- Redirect back to the categories page ---
header("Location: " . $redirect_location);
exit(); // Always exit after a header redirect
?>