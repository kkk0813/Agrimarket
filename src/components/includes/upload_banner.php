<?php
// components/includes/upload_banner.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'PDOconn.php';

// --- Configuration ---
$redirect_location = '../../websiteSettings-page.php'; 

// UPDATED PATHS to match your folder structure
$absolute_upload_dir = 'D:/INTI/INTI sem 5/IBM4202 Web Programming/Group Assignment/Agrimarket/pictures/promotion_banner/';
$relative_web_path_base = '/pictures/promotion_banner/';

$allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
$max_size = 5 * 1024 * 1024; // 5 MB

// --- Helper Function for Redirecting with Error ---
function fail_upload($message, $log_message = null) {
    global $redirect_location;
    $_SESSION['message'] = ['type' => 'error', 'text' => $message];
    if ($log_message) {
        error_log('Banner Upload Error: ' . $log_message);
    } else {
        error_log('Banner Upload Error: ' . $message);
    }
    header("Location: " . $redirect_location);
    exit();
}

// --- Normalize and Check Directory ---
$normalized_upload_dir = rtrim(str_replace('\\', '/', $absolute_upload_dir), '/') . '/';

// 1. Check if directory exists, try to create if not
if (!is_dir($normalized_upload_dir)) {
    // Create parent directory first if needed
    $parent_dir = dirname($normalized_upload_dir);
    if (!is_dir($parent_dir) && !mkdir($parent_dir, 0777, true)) {
        fail_upload(
            'Server configuration error: Failed to create parent directory.',
            'Failed to create directory: ' . $parent_dir
        );
    }
    
    // Now create the promotion_banner directory
    if (!mkdir($normalized_upload_dir, 0777, true)) {
        fail_upload(
            'Server configuration error: Failed to create upload directory.',
            'Failed to create directory: ' . $normalized_upload_dir . ' - Check parent directory permissions and path validity.'
        );
    }
    clearstatcache();
    if (!is_dir($normalized_upload_dir)) {
         fail_upload(
            'Server configuration error: Upload directory could not be created.',
            'Directory creation reported success, but is_dir check failed for: ' . $normalized_upload_dir
        );
    }
}

// 2. Check if directory is writable
if (!is_writable($normalized_upload_dir)) {
    fail_upload(
        'Server configuration error: Upload directory is not writable.',
        'Directory not writable: ' . $normalized_upload_dir . ' - Check file system permissions for the web server user (e.g., Apache user).'
    );
}

// --- Process Upload Request ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail_upload('Invalid request method.');
}
if (!isset($_FILES['banner_image'])) {
    fail_upload('No banner image file was received. Check the form name attribute.');
}
$image = $_FILES['banner_image'];

// --- File Validation ---
// 1. Upload Errors
if ($image['error'] !== UPLOAD_ERR_OK) {
    // ... (error handling code as before) ...
    $error_message = 'Unknown upload error.'; // Simplified for brevity
    switch ($image['error']) { /* ... cases ... */ }
    fail_upload('File upload failed: ' . $error_message, 'PHP Upload Error Code: ' . $image['error']);
}
// 2. File Size
if ($image['size'] > $max_size) {
    fail_upload('File is too large. Maximum size allowed is ' . ($max_size / 1024 / 1024) . 'MB.');
}
// 3. File Extension
$file_info = pathinfo($image['name']);
if (!isset($file_info['extension'])) {
    fail_upload('Invalid file: Could not determine file extension.');
}
$extension = strtolower($file_info['extension']);
if (!in_array($extension, $allowed_types)) {
    fail_upload('Invalid file type. Allowed types are: ' . implode(', ', $allowed_types) . '.');
}

// --- Sanitize Other Inputs ---
$alt_text = filter_input(INPUT_POST, 'alt_text', FILTER_SANITIZE_STRING);

// --- Generate Unique Filename & Construct Paths ---
$new_filename = uniqid('banner_', true) . '.' . $extension;
$absolute_destination_path = $normalized_upload_dir . $new_filename; // Full server path to save the file
$relative_path_for_db = rtrim($relative_web_path_base, '/') . '/' . $new_filename; // Web-accessible path for DB/HTML

// --- *** MOVE THE UPLOADED FILE *** --- <<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<< ADD THIS BLOCK
error_log("Attempting to move uploaded file from: " . $image['tmp_name'] . " to: " . $absolute_destination_path);
if (!move_uploaded_file($image['tmp_name'], $absolute_destination_path)) {
    // Log more details if the move fails
    $last_error = error_get_last();
    fail_upload(
        'Failed to save uploaded file. Check server permissions and paths.',
        'move_uploaded_file failed. Source: ' . $image['tmp_name'] . ' Dest: ' . $absolute_destination_path .
        ' Check directory permissions for web server user. Last PHP error: ' . ($last_error['message'] ?? 'N/A')
    );
}
error_log("File successfully moved to: " . $absolute_destination_path);
// --- *** END OF MOVE BLOCK *** ---

// --- Insert into Database ---
try {
    $sql = "INSERT INTO promotion_banners (image_path, alt_text, is_active, uploaded_at) VALUES (:path, :alt, FALSE, NOW())";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':path', $relative_path_for_db, PDO::PARAM_STR); // Use the WEB path
    $stmt->bindParam(':alt', $alt_text, PDO::PARAM_STR);

    if ($stmt->execute()) {
        $_SESSION['message'] = ['type' => 'success', 'text' => 'Promotion banner uploaded successfully. Activate it below.'];
        error_log("Banner DB record created successfully for: " . $relative_path_for_db);
    } else {
        // DB insert failed AFTER file move succeeded. Attempt to clean up the moved file.
        if (file_exists($absolute_destination_path)) {
            unlink($absolute_destination_path);
            error_log("Cleaned up file after DB failure: " . $absolute_destination_path);
        }
        fail_upload(
            'Banner file saved, but failed to record information in database. Upload cancelled.',
            'PDO execute failed for banner insert (but no exception thrown?). SQL: ' . $sql . ' Params: path=' . $relative_path_for_db
        );
    }
} catch (PDOException $e) {
    // DB exception occurred AFTER file move succeeded. Attempt to clean up the moved file.
     if (file_exists($absolute_destination_path)) {
        unlink($absolute_destination_path);
        error_log("Cleaned up file after DB exception: " . $absolute_destination_path);
    }
    fail_upload(
        'Database error occurred while saving the banner information. Upload cancelled.',
        'PDOException: ' . $e->getMessage() . ' SQL: ' . $sql
    );
}

// --- Redirect on Success ---
header("Location: " . $redirect_location);
exit();
?>