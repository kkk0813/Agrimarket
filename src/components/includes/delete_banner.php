<?php
// components/includes/delete_banner.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'PDOconn.php';

$redirect_location = '../../websiteSettings-page.php';

// Define the web root on the server - VERIFY this is correct for your XAMPP setup
// It should point to C:/xampp/htdocs (or equivalent) typically. Use forward slashes.
$document_root = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']), '/');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['banner_id']) && is_numeric($_POST['banner_id'])) {

    $banner_id = (int)$_POST['banner_id'];
    $absolute_path_to_delete = null;

    try {
        // 1. Get the relative web path from the database
        $getSql = "SELECT image_path FROM promotion_banners WHERE id = :id";
        $getStmt = $pdo->prepare($getSql);
        $getStmt->bindParam(':id', $banner_id, PDO::PARAM_INT);
        $getStmt->execute();
        $result = $getStmt->fetch(PDO::FETCH_ASSOC);

        if ($result && !empty($result['image_path'])) {
            // Construct the absolute file system path from the document root and the stored relative web path
            // The stored path SHOULD start with a '/' (e.g., /AgriMarket2/...)
            $relative_web_path = $result['image_path'];
            $absolute_path_to_delete = $document_root . $relative_web_path;

            // Basic check to prevent deleting outside the web root
            if (strpos($absolute_path_to_delete, $document_root) !== 0) {
                error_log("Security Alert: Attempt to delete file outside document root: " . $absolute_path_to_delete);
                $absolute_path_to_delete = null; // Prevent deletion
            }
        }

        // 2. Delete the database record
        $deleteSql = "DELETE FROM promotion_banners WHERE id = :id";
        $deleteStmt = $pdo->prepare($deleteSql);
        $deleteStmt->bindParam(':id', $banner_id, PDO::PARAM_INT);

        if ($deleteStmt->execute()) {
             if ($deleteStmt->rowCount() > 0) {
                 $_SESSION['message'] = ['type' => 'success', 'text' => 'Banner deleted successfully.'];
                 // 3. Delete the actual image file if path construction worked
                 if ($absolute_path_to_delete) {
                     // Normalize path for Windows file system check/delete
                     $file_system_path = str_replace('/', DIRECTORY_SEPARATOR, $absolute_path_to_delete);
                     if (file_exists($file_system_path)) {
                         if (!unlink($file_system_path)) {
                             error_log("Could not delete banner file: " . $file_system_path);
                             $_SESSION['message']['text'] .= ' (Note: Could not delete image file.)';
                         }
                      } else {
                           error_log("Banner file not found for deletion: " . $file_system_path);
                      }
                 } else if ($result) {
                      error_log("Could not determine valid file path for deleted banner ID: " . $banner_id . " - DB Path: " . ($result['image_path'] ?? 'N/A'));
                 }
             } else {
                  $_SESSION['message'] = ['type' => 'error', 'text' => 'Banner not found or already deleted.'];
             }
        } else {
            $_SESSION['message'] = ['type' => 'error', 'text' => 'Failed to delete banner record from database.'];
        }

    } catch (PDOException $e) {
        error_log("DB Error deleting banner: " . $e->getMessage());
        $_SESSION['message'] = ['type' => 'error', 'text' => 'Database error occurred while deleting banner.'];
    }

} else {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'Invalid request data for deleting banner.'];
}

header("Location: " . $redirect_location);
exit();
?>