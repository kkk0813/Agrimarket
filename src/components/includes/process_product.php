<?php
// Start session if not already started
// Ensure session is started before any output
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Enable error reporting for development (consider adjusting for production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// --- User Authentication Check ---
if (!isset($_SESSION['user_id'])) {
    $_SESSION['product_error'] = "You must be logged in to manage products.";
    // Use an absolute path or a path relative to the current *server* root if needed
    header("Location: ../../ProductManagement-page.php");
    exit;
}

// --- Database Connection ---
require_once '../../classes/Database.php';

try {
    $db = Database::getInstance();
    $conn = $db->getConnection();
} catch (Exception $e) {
    // Log the error securely
    error_log("Database Connection Failed: " . $e->getMessage());
    die("Connection failed. Please try again later."); // User-friendly message
}

// --- DEBUG: Log current user for debugging ---
$user_id = $_SESSION['user_id'];
error_log("Processing product for user_id: " . $user_id);

// --- Vendor Verification ---
// This query gets the vendor_id for the current logged-in user
try {
    $vendorQuery = "SELECT vendor_id, business_name FROM vendors WHERE user_id = ?";
    $vendorStmt = $conn->prepare($vendorQuery);
    $vendorStmt->execute([$user_id]);
    
    if ($vendorStmt->rowCount() > 0) {
        $vendorRow = $vendorStmt->fetch(PDO::FETCH_ASSOC);
        $vendor_id = $vendorRow['vendor_id'];
        $business_name = $vendorRow['business_name'];
        
        // Log the vendor details to verify correct vendor_id is retrieved
        error_log("Found vendor: ID=" . $vendor_id . ", Business=" . $business_name);
        
        $_SESSION['vendor_id'] = $vendor_id; // Store in session if needed elsewhere
    } else {
        // User is logged in but not found in the vendors table
        error_log("No vendor account found for user_id: " . $user_id);
        $_SESSION['product_error'] = "Vendor account not found for your user profile.";
        header("Location: ../../ProductManagement-page.php");
        exit;
    }
} catch (PDOException $e) {
    error_log("Vendor query failed: " . $e->getMessage());
    $_SESSION['product_error'] = "An error occurred while verifying vendor status.";
    header("Location: ../../ProductManagement-page.php");
    exit;
}

// --- Process Form Submission ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // --- Get Form Fields ---
    $name = trim($_POST['name'] ?? 'Default Product Name');
    $category_id = isset($_POST['category_id']) ? intval($_POST['category_id']) : 1; // Default to category 1 if not set
    $description = trim($_POST['description'] ?? 'Default Product Description');
    $base_price = isset($_POST['base_price']) ? floatval($_POST['base_price']) : 0.00;
    $quantity_available = isset($_POST['quantity_available']) ? intval($_POST['quantity_available']) : 0;
    $unit = trim($_POST['unit'] ?? 'piece');
    $status = $_POST['status'] ?? 'available'; // e.g., 'available', 'out_of_stock'

    // Check if product_id is provided for edit mode
    $product_id = isset($_POST['product_id']) && !empty(trim($_POST['product_id'])) ? intval($_POST['product_id']) : 0;

    // --- Edit Mode: Verify Product Ownership ---
    if ($product_id > 0) {
        try {
            $verifyQuery = "SELECT product_id, vendor_id FROM products WHERE product_id = ? AND vendor_id = ?";
            $verifyStmt = $conn->prepare($verifyQuery);
            $verifyStmt->execute([$product_id, $vendor_id]);
            
            if ($verifyStmt->rowCount() === 0) {
                error_log("Permission denied: Product ID " . $product_id . " does not belong to vendor ID " . $vendor_id);
                $_SESSION['product_error'] = "Permission denied: You do not own this product or it does not exist.";
                header("Location: ../../ProductManagement-page.php");
                exit;
            }
        } catch (PDOException $e) {
            error_log("Verify product query failed: " . $e->getMessage());
            $_SESSION['product_error'] = "An error occurred while verifying product ownership.";
            header("Location: ../../ProductManagement-page.php");
            exit;
        }
    }

    // --- Get Category Name Directly for Folder Name ---
    $categoryFolderName = "misc"; // Default folder
    try {
        $categoryQuery = "SELECT name FROM product_categories WHERE category_id = ? LIMIT 1";
        $categoryStmt = $conn->prepare($categoryQuery);
        $categoryStmt->execute([$category_id]);
        
        if ($categoryStmt->rowCount() > 0) {
            $categoryRow = $categoryStmt->fetch(PDO::FETCH_ASSOC);
            // Use exactly the same category name for the folder name
            $categoryFolderName = $categoryRow['name'];
            
            // If empty, use default
            if (empty($categoryFolderName)) {
                $categoryFolderName = "misc";
            }
        }
    } catch (PDOException $e) {
        error_log("Category query failed: " . $e->getMessage());
        // Use 'misc' as fallback (already set)
    }
    
    // Minimal safety check to prevent directory traversal
    $categoryFolderName = str_replace(['..', '/', '\\'], '', $categoryFolderName);

    // --- Handle Image Uploads ---
    $image_paths = []; // Initialize array to store web-accessible image paths
    $upload_error = false;
    $upload_dir_base = '../../pictures/product/'; // Base directory relative to this script
    $upload_dir = $upload_dir_base . $categoryFolderName . '/'; // Specific category directory

    // Check if new images were actually uploaded
    if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {

        // Limit number of images
        if (count($_FILES['images']['name']) > 5) {
            $_SESSION['product_error'] = "Maximum 5 images allowed per upload.";
            // Redirect back to the add/edit form
            $redirect_url = "../../ProductManagement-page.php" . ($product_id ? "?action=edit&product_id=$product_id" : "?action=add");
            header("Location: " . $redirect_url);
            exit();
        }

        // --- Create Directories if they don't exist ---
        // Use 0755 for better security in production, 0777 is more permissive
        $permissions = 0777;
        if (!is_dir('../../pictures')) {
            mkdir('../../pictures', $permissions, true);
        }
        if (!is_dir($upload_dir_base)) {
            mkdir($upload_dir_base, $permissions, true);
        }
        if (!is_dir($upload_dir)) {
            if (!mkdir($upload_dir, $permissions, true)) {
                error_log("Failed to create upload directory: " . $upload_dir);
                $_SESSION['product_error'] = "Failed to create image storage directory.";
                $upload_error = true; // Mark as error, but might proceed without images
            }
        }

        // Process each uploaded file if directory creation was successful or already existed
        if (!$upload_error) {
            foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
                // Check for individual file upload errors
                if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
                    $original_filename = basename($_FILES['images']['name'][$key]);
                    $file_extension = strtolower(pathinfo($original_filename, PATHINFO_EXTENSION));

                    // Basic validation (e.g., file type, size) - ADD MORE ROBUST CHECKS
                    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                    if (!in_array($file_extension, $allowed_extensions)) {
                         $_SESSION['product_warning'] = ($_SESSION['product_warning'] ?? '') . " Skipped invalid file type: $original_filename.";
                         continue; // Skip this file
                    }
                     // Add size check if needed: if ($_FILES['images']['size'][$key] > MAX_FILE_SIZE) ...

                    // Create a unique filename to prevent overwrites and sanitize
                    $safe_filename = preg_replace("/[^a-zA-Z0-9_\-\.]/", "", $original_filename); // Basic sanitize
                    $unique_filename = uniqid($vendor_id . '_', true) . '.' . $file_extension; // Prefix with vendor id, add unique id
                    $target_file_path = $upload_dir . $unique_filename;

                    // --- Store the WEB-ACCESSIBLE path for the database ---
                    // This path assumes 'pictures' is accessible from the web root
                    $web_path = 'pictures/product/' . $categoryFolderName . '/' . $unique_filename;

                    // Move the uploaded file
                    if (move_uploaded_file($tmp_name, $target_file_path)) {
                        $image_paths[] = $web_path; // Add successful upload path to array
                    } else {
                        $upload_error = true;
                        error_log("Failed to move uploaded file: " . $original_filename . " to " . $target_file_path);
                        $_SESSION['product_error'] = ($_SESSION['product_error'] ?? '') . " Error uploading file: $original_filename.";
                    }
                } else if ($_FILES['images']['error'][$key] !== UPLOAD_ERR_NO_FILE) {
                    // Handle other upload errors if needed
                    $upload_error = true;
                    $_SESSION['product_error'] = ($_SESSION['product_error'] ?? '') . " Error code " . $_FILES['images']['error'][$key] . " for file " . $_FILES['images']['name'][$key] . ".";
                }
            } // end foreach loop
        } // end directory check
    } // end check if files were uploaded

    // --- Handle Existing Images in Edit Mode ---
    $final_image_paths = $image_paths; // Start with newly uploaded images

    if ($product_id > 0) {
        try {
            // Fetch existing product data including images and category_id
            $stmt = $conn->prepare("SELECT images, category_id FROM products WHERE product_id = ? AND vendor_id = ? LIMIT 1");
            $stmt->execute([$product_id, $vendor_id]);
            
            if ($stmt->rowCount() > 0) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                $existing_images_json = $row['images'] ?? '[]';
                $existing_images = json_decode($existing_images_json, true); // Decode as associative array
                $old_category_id = $row['category_id']; // Get old category ID

                // Check if the category has changed
                $category_changed = ($old_category_id != $category_id);
                
                // Get old category folder name if category has changed
                $old_categoryFolderName = "misc";
                if ($category_changed) {
                    try {
                        $oldCategoryQuery = "SELECT name FROM product_categories WHERE category_id = ? LIMIT 1";
                        $oldCategoryStmt = $conn->prepare($oldCategoryQuery);
                        $oldCategoryStmt->execute([$old_category_id]);
                        
                        if ($oldCategoryStmt->rowCount() > 0) {
                            $oldCategoryRow = $oldCategoryStmt->fetch(PDO::FETCH_ASSOC);
                            $old_categoryFolderName = $oldCategoryRow['name'];
                            // Minimal safety check
                            $old_categoryFolderName = str_replace(['..', '/', '\\'], '', $old_categoryFolderName);
                        }
                    } catch (PDOException $e) {
                        error_log("Old category query failed: " . $e->getMessage());
                        // Continue with default misc folder
                    }
                }

                // Check if decoding was successful and if it's an array
                if (json_last_error() === JSON_ERROR_NONE && is_array($existing_images)) {
                    // If category has changed and we're keeping the existing images (no new uploads)
                    if ($category_changed && empty($image_paths) && !empty($existing_images)) {
                        // Create new category directory if it doesn't exist
                        $new_upload_dir = $upload_dir_base . $categoryFolderName . '/';
                        if (!is_dir($new_upload_dir)) {
                            if (!mkdir($new_upload_dir, $permissions, true)) {
                                error_log("Failed to create new category upload directory: " . $new_upload_dir);
                                $_SESSION['product_error'] = "Failed to create new category image storage directory.";
                                $upload_error = true;
                            }
                        }
                        
                        // Only proceed if directory creation was successful
                        if (!$upload_error) {
                            $moved_image_paths = [];
                            $old_upload_dir_base = '../../pictures/product/';
                            
                            foreach ($existing_images as $old_image_path) {
                                // Extract the filename from the path
                                $filename = basename($old_image_path);
                                
                                // Create the server file paths for old and new locations
                                $old_server_path = $old_upload_dir_base . $old_categoryFolderName . '/' . $filename;
                                $new_server_path = $new_upload_dir . $filename;
                                
                                // Create the new web-accessible path
                                $new_web_path = 'pictures/product/' . $categoryFolderName . '/' . $filename;
                                
                                // Move the file to the new category folder
                                if (file_exists($old_server_path) && copy($old_server_path, $new_server_path)) {
                                    // Delete the original file after successful copy
                                    unlink($old_server_path);
                                    $moved_image_paths[] = $new_web_path;
                                } else {
                                    // If move fails, keep the old path
                                    $moved_image_paths[] = $old_image_path;
                                    error_log("Failed to move image from $old_server_path to $new_server_path");
                                }
                            }
                            
                            // Update image paths with the moved locations
                            $final_image_paths = $moved_image_paths;
                        } else {
                            // If there was an error creating the directory, keep the old paths
                            $final_image_paths = $existing_images;
                        }
                    } 
                    // If no new images were uploaded and category didn't change, keep existing
                    else if (empty($image_paths) && !empty($existing_images)) {
                        $final_image_paths = $existing_images;
                    }
                    // Otherwise, use the newly uploaded images (which is already the default)
                }
            }
        } catch (PDOException $e) {
            error_log("Error getting existing images: " . $e->getMessage());
        }
    }

    // Create JSON string for the images (handles empty array)
    // Use JSON_UNESCAPED_SLASHES for cleaner paths in the database
    $images_json = !empty($final_image_paths) ? json_encode($final_image_paths, JSON_UNESCAPED_SLASHES) : null;

    // --- DEBUG: Log the vendor_id being used ---
    error_log("Using vendor_id: " . $vendor_id . " for product operation");

    // --- Database Insert or Update ---
    try {
        if ($product_id > 0) {
            // --- Update Existing Product ---
            $sql = "UPDATE products SET
                category_id = ?,
                name = ?,
                description = ?,
                base_price = ?,
                quantity_available = ?,
                unit = ?,
                status = ?,
                images = ?,
                updated_at = NOW()
                WHERE product_id = ? AND vendor_id = ?";

            $stmt = $conn->prepare($sql);
            $stmt->execute([
                $category_id,
                $name,
                $description,
                $base_price,
                $quantity_available,
                $unit,
                $status,
                $images_json,
                $product_id,
                $vendor_id
            ]);
            
            if ($stmt->rowCount() > 0) {
                $_SESSION['product_success'] = "Product updated successfully!";
                error_log("Product ID $product_id updated successfully for vendor ID $vendor_id");
            } else {
                // No rows affected could mean the data was the same
                $_SESSION['product_success'] = "No changes were made to the product.";
                error_log("No changes made to product ID $product_id for vendor ID $vendor_id");
            }
        } else {
            // --- Insert New Product ---
            $sql = "INSERT INTO products (vendor_id, category_id, name, description, base_price,
                    quantity_available, unit, status, images, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";

            $stmt = $conn->prepare($sql);
            $stmt->execute([
                $vendor_id,
                $category_id,
                $name,
                $description,
                $base_price,
                $quantity_available,
                $unit,
                $status,
                $images_json
            ]);
            
            $new_product_id = $conn->lastInsertId();
            $_SESSION['product_success'] = "Product added successfully!";
            error_log("New product ID $new_product_id created for vendor ID $vendor_id");
        }
        
        // Clear any previous error message on success
        unset($_SESSION['product_error']);
        
    } catch (PDOException $e) {
        error_log("Database operation failed: " . $e->getMessage());
        $_SESSION['product_error'] = "Error with product operation: " . $e->getMessage();
    }

    // --- Redirect ---
    header("Location: ../../ProductManagement-page.php");
    exit();

} else {
    // If accessed directly via GET or other method, redirect away
    $_SESSION['product_error'] = "Invalid access method.";
    header("Location: ../../ProductManagement-page.php");
    exit;
}
?>