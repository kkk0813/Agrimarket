<?php
// components/includes/addAnnouncement.php

session_start(); // Start session to store messages

// 1. Include database connection
require_once 'PDOconn.php'; // Adjust path if needed

// 2. Check if the form was submitted using POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 3. Get the announcement text from the form
    $announcement_text = trim($_POST['announcement_text'] ?? '');

    // 4. Validate the input
    if (empty($announcement_text)) {
        $_SESSION['message'] = ['type' => 'error', 'text' => 'Announcement text cannot be empty.'];
        header('Location: ../../websiteSettings-page.php'); // Adjust path back
        exit;
    }

    // 5. Prepare and Execute Database Insert
    try {
        // Prepare SQL statement for the 'announcements' table
        // 'created_at' and 'updated_at' should have default values in the DB schema
        $sql = "INSERT INTO announcements (text) VALUES (:text)";
        $stmt = $pdo->prepare($sql);

        // Bind the text parameter
        $stmt->bindParam(':text', $announcement_text, PDO::PARAM_STR);

        // Execute
        if ($stmt->execute()) {
            $_SESSION['message'] = ['type' => 'success', 'text' => 'Announcement added successfully!'];
        } else {
            $_SESSION['message'] = ['type' => 'error', 'text' => 'Failed to add announcement. Database execution error.'];
        }

    } catch (PDOException $e) {
        // Handle potential database errors
        $_SESSION['message'] = ['type' => 'error', 'text' => 'Database error: ' . $e->getMessage()];
        // In production, log the error: error_log("Add Announcement Error: " . $e->getMessage());
    }

    // 6. Redirect back to the settings page
    header('Location: ../../websiteSettings-page.php'); // Adjust path
    exit;

} else {
    // If not a POST request, redirect away
    $_SESSION['message'] = ['type' => 'error', 'text' => 'Invalid request method.'];
    header('Location: ../../websiteSettings-page.php'); // Adjust path
    exit;
}
?>