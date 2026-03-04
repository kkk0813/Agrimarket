<?php
// Start session if not already started
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['product_error'] = "You must be logged in to perform this action.";
    header("Location: ../../login.php");
    exit;
}

// Include database connection
require_once __DIR__ . '/PDOconn.php';

// Get the user_id from session
$user_id = $_SESSION['user_id'];

// Get vendor_id based on user_id
$vendorQuery = "SELECT vendor_id FROM vendors WHERE user_id = ?";
$vendorStmt = $pdo->prepare($vendorQuery);
$vendorStmt->execute([$user_id]);

if ($vendorStmt->rowCount() == 0) {
    $_SESSION['product_error'] = "You don't have permission to delete products.";
    header("Location: ../../ProductManagement-page.php");
    exit;
}

$vendorRow = $vendorStmt->fetch(PDO::FETCH_ASSOC);
$vendor_id = $vendorRow['vendor_id'];

// Check if product_id was passed
if (isset($_POST['product_id']) && !empty($_POST['product_id'])) {
    $product_id = intval($_POST['product_id']);
    
    // First, check if the product belongs to this vendor
    $checkQuery = "SELECT * FROM products WHERE product_id = ? AND vendor_id = ?";
    $checkStmt = $pdo->prepare($checkQuery);
    $checkStmt->execute([$product_id, $vendor_id]);
    
    if ($checkStmt->rowCount() == 0) {
        $_SESSION['product_error'] = "You don't have permission to delete this product.";
        header("Location: ../../ProductManagement-page.php");
        exit;
    }
    
    // Get image paths
    $row = $checkStmt->fetch(PDO::FETCH_ASSOC);
    $images = [];
    
    if (!empty($row['images'])) {
        // Try parsing as JSON first
        $decoded = json_decode($row['images'], true);
        
        if (is_array($decoded)) {
            $images = $decoded;
        } else {
            // If not valid JSON, try as comma-separated string
            $images = explode(',', $row['images']);
            // Trim whitespace from image paths
            $images = array_map('trim', $images);
        }
    }
    
    try {
        // Begin transaction
        $pdo->beginTransaction();
        
        // Delete the product
        $deleteQuery = "DELETE FROM products WHERE product_id = ? AND vendor_id = ?";
        $deleteStmt = $pdo->prepare($deleteQuery);
        $deleteStmt->execute([$product_id, $vendor_id]);
        
        if ($deleteStmt->rowCount() > 0) {
            // Delete associated image files from server
            foreach ($images as $image) {
                if (!empty($image)) {
                    $server_path = '../../' . $image; // Convert web path to server path
                    if (file_exists($server_path)) {
                        unlink($server_path);
                    }
                }
            }
            
            // Commit transaction
            $pdo->commit();
            
            $_SESSION['product_success'] = "Product deleted successfully.";
            
            // If this is an AJAX request, return JSON response
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                echo json_encode(['success' => true]);
                exit;
            }
        } else {
            // Rollback transaction
            $pdo->rollBack();
            
            $_SESSION['product_error'] = "Error deleting product.";
            
            // If this is an AJAX request, return JSON response
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                echo json_encode(['success' => false, 'message' => 'Error deleting product.']);
                exit;
            }
        }
    } catch (Exception $e) {
        // Rollback transaction on error
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        
        $_SESSION['product_error'] = "Database error: " . $e->getMessage();
        
        // If this is an AJAX request, return JSON response
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }
} else {
    $_SESSION['product_error'] = "Invalid product ID.";
    
    // If this is an AJAX request, return JSON response
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        echo json_encode(['success' => false, 'message' => 'Invalid product ID.']);
        exit;
    }
}

// Redirect back to product management page
header("Location: ../../ProductManagement-page.php");
exit;
?>