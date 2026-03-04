<?php
// components/includes/deleteAnnouncement.php
if (session_status() === PHP_SESSION_NONE) {
    session_start(); // Start session to store feedback messages
}

require_once 'PDOconn.php'; // Ensure correct path to your PDO connection

// Define the redirect location (back to the website settings page)
$redirect_location = '../../websiteSettings-page.php';

// Check if the request method is POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Check if announcement_id is set and is a number
    if (isset($_POST['announcement_id']) && is_numeric($_POST['announcement_id'])) {

        $announcement_id = trim($_POST['announcement_id']);

        try {
            // Prepare the DELETE SQL statement
            $deleteQuery = "DELETE FROM announcements WHERE id = :id";
            $stmt = $pdo->prepare($deleteQuery);

            // Bind the announcement ID parameter
            $stmt->bindParam(':id', $announcement_id, PDO::PARAM_INT);

            // Execute the delete operation
            if ($stmt->execute()) {
                // Check if a row was actually deleted
                if ($stmt->rowCount() > 0) {
                    $_SESSION['message'] = ['type' => 'success', 'text' => 'Announcement deleted successfully.'];
                } else {
                    // This might happen if the ID didn't exist (e.g., deleted in another browser tab)
                    $_SESSION['message'] = ['type' => 'error', 'text' => 'Announcement not found or already deleted.'];
                }
            } else {
                // Execution failed for some reason
                $_SESSION['message'] = ['type' => 'error', 'text' => 'Failed to execute the delete query.'];
            }

        } catch (PDOException $e) {
            // Handle potential database errors
            error_log("Database error deleting announcement (ID: $announcement_id): " . $e->getMessage()); // Log the detailed error
            $_SESSION['message'] = ['type' => 'error', 'text' => 'A database error occurred. Could not delete announcement.'];
        }

    } else {
        // announcement_id was missing or not numeric in the POST request
        $_SESSION['message'] = ['type' => 'error', 'text' => 'Invalid request. Announcement ID not provided or invalid.'];
    }

} else {    
    // The request was not a POST request
    $_SESSION['message'] = ['type' => 'error', 'text' => 'Invalid request method.'];
}

// Redirect back to the website settings page
header("Location: " . $redirect_location);
exit(); // Stop script execution after redirect
?>