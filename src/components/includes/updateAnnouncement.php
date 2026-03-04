<?php
// updateAnnouncement.php
session_start();
require_once 'PDOconn.php'; // Ensure correct path

// Check if the form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Basic validation
    if (isset($_POST['announcement_id'], $_POST['announcement_text'])) {
        $id = trim($_POST['announcement_id']);
        $text = trim($_POST['announcement_text']); // Trim whitespace

        // Further validation (e.g., check if ID is numeric, text is not empty)
        if (!empty($id) && is_numeric($id) && !empty($text)) {
            try {
                $updateQuery = "UPDATE announcements SET text = :text, updated_at = NOW() WHERE id = :id";
                $stmt = $pdo->prepare($updateQuery);

                $stmt->bindParam(':text', $text, PDO::PARAM_STR);
                $stmt->bindParam(':id', $id, PDO::PARAM_INT);

                if ($stmt->execute()) {
                    $_SESSION['message'] = ['type' => 'success', 'text' => 'Announcement updated successfully.'];
                } else {
                    $_SESSION['message'] = ['type' => 'error', 'text' => 'Failed to update announcement.'];
                }
            } catch (PDOException $e) {
                // Log the error for debugging
                error_log("Database error updating announcement: " . $e->getMessage());
                $_SESSION['message'] = ['type' => 'error', 'text' => 'A database error occurred. Could not update announcement.'];
            }
        } else {
            // Invalid input
            $_SESSION['message'] = ['type' => 'error', 'text' => 'Invalid data provided for update. Text cannot be empty.'];
        }
    } else {
        // Required fields missing
        $_SESSION['message'] = ['type' => 'error', 'text' => 'Missing required data to update announcement.'];
    }
} else {
    // Not a POST request
    $_SESSION['message'] = ['type' => 'error', 'text' => 'Invalid request method.'];
}

// Redirect back to the settings page
header('Location: ../../websiteSettings-page.php'); // Adjust path as needed
exit();
?>