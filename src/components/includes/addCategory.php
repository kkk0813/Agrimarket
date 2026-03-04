<?php
// components/includes/addCategory.php

session_start();
require_once 'PDOconn.php'; // Adjust path if needed

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $category_name = trim($_POST['category_name'] ?? '');
    // --- Get the description ---
    $category_description = trim($_POST['category_description'] ?? ''); // Get description, allow empty

    // Validate only the name (description is optional)
    if (empty($category_name)) {
        $_SESSION['message'] = ['type' => 'error', 'text' => 'Category name cannot be empty.'];
        header('Location: ../../websiteSettings-page.php'); // Adjust path
        exit;
    }

    try {
        // --- Create folder for product images ---
        $folder_name = strtolower(str_replace(' ', '_', $category_name)); // Convert to lowercase and replace spaces with underscores
        $folder_path = '../../pictures/product/' . $folder_name; // Adjust path as needed
        
        if (!file_exists($folder_path)) {
            if (!mkdir($folder_path, 0755, true)) {
                throw new Exception("Failed to create directory for category images.");
            }
        }

        // --- Update SQL to include description ---
        $sql = "INSERT INTO product_categories (name, description) VALUES (:name, :description)";
        $stmt = $pdo->prepare($sql);

        $stmt->bindParam(':name', $category_name, PDO::PARAM_STR);
        // --- Bind the description parameter (allow NULL if empty string) ---
        $stmt->bindParam(':description', $category_description, PDO::PARAM_STR);

        if ($stmt->execute()) {
            $_SESSION['message'] = ['type' => 'success', 'text' => 'Category "' . htmlspecialchars($category_name) . '" added successfully!'];
        } else {
            $_SESSION['message'] = ['type' => 'error', 'text' => 'Failed to add category. Database execution error.'];
        }

    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
             $_SESSION['message'] = ['type' => 'error', 'text' => 'Category "' . htmlspecialchars($category_name) . '" already exists.'];
        } else {
             $_SESSION['message'] = ['type' => 'error', 'text' => 'Database error: ' . $e->getMessage()];
             // error_log("Add Category Error: " . $e->getMessage());
        }
    } catch (Exception $e) {
        $_SESSION['message'] = ['type' => 'error', 'text' => $e->getMessage()];
        // error_log("Add Category Error: " . $e->getMessage());
    }

    header('Location: ../../productCategories-page.php'); // Adjust path
    exit;

} else {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'Invalid request method.'];
    header('Location: ../../websiteSettings-page.php'); // Adjust path
    exit;
}
?>