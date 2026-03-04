<?php
require_once 'components/includes/PDOconn.php';
// The database connection should be loaded first

// Set up variables that might be needed in header
$selectedCategory = 0;
$sortOption = 'newest';
$searchQuery = '';

// Check if showing add/edit product form
$showAddProductForm = isset($_GET['action']) && ($_GET['action'] == 'add' || $_GET['action'] == 'edit');
$productId = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;
$editMode = isset($_GET['action']) && $_GET['action'] == 'edit';

// Then include the header
include 'components/header.php';
?>

<style>
    /* =================================================
       General Layout & Body (Minimal for context)
       ================================================= */
    body {
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol";
        background-color: #f8f9fa; /* Light background */
        margin: 0;
        color: #212529; /* Default text color */
        line-height: 1.6;
    }

    /* Dashboard layout */
    .dashboard-wrapper {
        display: flex;
        width: 100%;
        margin-top: 10px; /* Adjust if header height is different */
        /* Removed min-height calculation - let content determine height or set based on viewport minus header */
         min-height: calc(100vh - 100px); /* Assuming header is 100px */
    }

    /* =================================================
       Dashboard Sidebar
       ================================================= */
    .dashboard-sidebar {
        width: 250px;
        min-height: calc(100vh - 100px); /* Match wrapper assumption */
        background-color: #3a7563; /* Primary theme color */
        color: white;
        position: fixed; /* Keeps sidebar fixed */
        top: 100px; /* Position below header - Adjust if header height is different */
        left: 0;
        bottom: 0;
        overflow-y: auto;
        z-index: 100;
        transition: width 0.3s ease;
    }

    .dashboard-sidebar h2 {
        padding: 20px 0 15px 20px;
        margin: 0;
        color: white;
        font-size: 1.4rem;
        font-weight: 600;
    }

    .dashboard-sidebar .nav-link {
        color: rgba(255, 255, 255, 0.85);
        padding: 12px 20px;
        display: flex;
        align-items: center;
        text-decoration: none;
        transition: background-color 0.2s ease, color 0.2s ease, border-left-color 0.2s ease;
        border-left: 3px solid transparent;
        font-size: 0.95rem;
    }

    .dashboard-sidebar .nav-link:hover {
        background-color: rgba(255, 255, 255, 0.1);
        color: white;
    }

    .dashboard-sidebar .nav-link.active {
        background-color: rgba(0, 0, 0, 0.15);
        color: white;
        font-weight: 500;
        border-left-color: #ffc107; /* Example accent border */
    }

    .dashboard-sidebar .nav-link i {
        margin-right: 12px;
        width: 20px;
        text-align: center;
        font-size: 1.1em;
        opacity: 0.9;
    }

    /* =================================================
       Dashboard Content Area
       ================================================= */
    .dashboard-content {
        margin-left: 250px; /* Match sidebar width */
        padding: 25px 30px;
        width: calc(100% - 250px);
        background-color: #f8f9fa;
        /* Removed min-height calculation - content should push footer */
        transition: margin-left 0.3s ease, width 0.3s ease;
        /* Add padding-bottom to ensure space above footer if needed */
         padding-bottom: 50px; /* Example space */
    }

    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        padding-bottom: 15px;
        border-bottom: 1px solid #dee2e6;
    }

    .page-title {
        font-size: 1.8rem;
        font-weight: 600;
        color: #343a40;
        margin: 0;
    }

    .btn-add-product {
        background-color: #3a7563;
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 5px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        font-size: 0.95rem;
        font-weight: 500;
        transition: background-color 0.2s ease;
    }

    .btn-add-product:hover {
        background-color: #2c5a4c;
        color: white;
    }

    .btn-add-product i {
        margin-right: 8px;
    }

    /* =================================================
       Product Grid Display
       ================================================= */
    .products-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 25px;
        margin-top: 20px;
    }

    .product-card {
        background-color: #fff;
        border: 1px solid #e9ecef;
        border-radius: 8px;
        overflow: hidden;
        position: relative;
        display: flex;
        flex-direction: column;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        text-decoration: none;
        color: inherit;
    }

    .product-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 20px rgba(0,0,0,0.1);
    }

    .product-image-container {
        position: relative;
        height: 220px;
        background-color: #f8f9fa;
    }

    .product-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .product-badge {
        position: absolute;
        top: 12px;
        right: 12px;
        color: white;
        padding: 5px 10px;
        border-radius: 4px;
        font-size: 0.8rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        /* Background color set inline via PHP */
    }

    .product-details {
        padding: 20px;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
    }

    .product-title {
        font-size: 1.25rem;
        font-weight: 600;
        margin: 0 0 8px 0;
        color: #343a40;
        line-height: 1.3;
    }

    .product-description {
        font-size: 0.9rem;
        color: #6c757d;
        margin: 0 0 15px 0;
        flex-grow: 1;
        line-height: 1.5;
    }

    .product-price-info {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
    }

    .product-price {
        font-size: 1.1rem;
        font-weight: 700;
        color: #3a7563;
    }

    .product-stock {
        font-size: 0.85rem;
        color: #6c757d;
        background-color: #e9ecef;
        padding: 3px 8px;
        border-radius: 4px;
    }

    .product-actions {
        display: flex;
        justify-content: space-between;
        border-top: 1px solid #e9ecef;
        padding-top: 15px;
        margin-top: auto;
    }

    .btn-edit,
    .btn-delete {
        background-color: white;
        padding: 7px 14px;
        border-radius: 5px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        font-weight: 500;
        cursor: pointer;
        transition: background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease;
        border: 1px solid;
    }

    .btn-edit { color: #0d6efd; border-color: #0d6efd; }
    .btn-edit:hover { background-color: #e7f1ff; color: #0a58ca; border-color: #0a58ca; }

    .btn-delete { color: #dc3545; border-color: #dc3545; }
    .btn-delete:hover { background-color: #f8d7da; color: #b02a37; border-color: #b02a37; }

    .btn-icon { margin-right: 6px; }

    /* Empty state */
    .empty-state {
        grid-column: 1 / -1;
        text-align: center;
        padding: 50px 20px;
        background-color: #fff;
        border-radius: 8px;
        border: 1px solid #e9ecef;
        margin-top: 20px;
        color: #6c757d;
    }
    .empty-state i.fa-box-open {
        font-size: 3rem;
        color: #ced4da;
        margin-bottom: 1rem;
    }
    .empty-state h4 { color: #495057; font-weight: 600; margin-bottom: 0.5rem; }


    /* =================================================
       Add/Edit Product Form
       ================================================= */
    .product-form-container {
        background-color: #fff;
        border-radius: 8px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.07);
        padding: 30px 40px;
        border: 1px solid #e9ecef;
    }

    .product-form-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-bottom: 20px;
        border-bottom: 1px solid #dee2e6;
        margin-bottom: 30px;
    }
    .product-form-header h1.h2 {
         font-size: 1.6rem;
         font-weight: 600;
         color: #343a40;
         margin: 0;
    }

    .product-form-close {
        font-size: 1.8rem;
        color: #6c757d;
        text-decoration: none;
        line-height: 1;
    }
    .product-form-close:hover { color: #dc3545; }

    /* Form element styling */
    .form-label { font-weight: 500; color: #495057; margin-bottom: 0.5rem; display: block; font-size: 0.9rem; }

    .form-control,
    .form-select { display: block; width: 100%; padding: 0.65rem 0.9rem; font-size: 1rem; font-weight: 400; line-height: 1.6; color: #212529; background-color: #fff; background-clip: padding-box; border: 1px solid #ced4da; appearance: none; -webkit-appearance: none; -moz-appearance: none; border-radius: 0.375rem; transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out; }

    .form-control#description { min-height: 120px; resize: vertical; }

    .form-control:focus,
    .form-select:focus { color: #212529; background-color: #fff; border-color: #86b7fe; outline: 0; box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25); }

    .input-group { position: relative; display: flex; flex-wrap: wrap; align-items: stretch; width: 100%; }
    .input-group-text { display: flex; align-items: center; padding: 0.65rem 0.9rem; font-size: 1rem; font-weight: 400; line-height: 1.6; color: #495057; text-align: center; white-space: nowrap; background-color: #e9ecef; border: 1px solid #ced4da; border-radius: 0.375rem 0 0 0.375rem; border-right: 0; }
    .input-group > .form-control { position: relative; flex: 1 1 auto; width: 1%; min-width: 0; border-radius: 0 0.375rem 0.375rem 0; }
    .input-group > .form-control:focus { z-index: 3; }

    .form-control::placeholder { color: #9aa4ae; opacity: 1; }

    .form-select { background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%236c757d' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m2 5 6 6 6-6'/%3e%3c/svg%3e"); background-repeat: no-repeat; background-position: right 0.9rem center; background-size: 16px 12px; }

    .form-control[type="file"] { overflow: hidden; }
    .form-control[type="file"]:not(:disabled):not([readonly]) { cursor: pointer; }

    .form-text { font-size: 0.85rem; color: #6c757d; margin-top: 0.25rem; }
    #imageError { font-size: 0.85rem; margin-top: 0.5rem; color: #dc3545; } /* Make error red */

    .img-thumbnail { padding: 0.25rem; background-color: #fff; border: 1px solid #dee2e6; border-radius: 0.25rem; max-width: 100%; height: auto; }
    .d-flex.flex-wrap.gap-2 { display: flex !important; flex-wrap: wrap !important; gap: 0.5rem !important; }

    .product-form-footer { display: flex; justify-content: flex-end; gap: 10px; margin-top: 30px; padding-top: 25px; border-top: 1px solid #e9ecef; }

    /* General button styles */
    .btn { display: inline-block; font-weight: 500; line-height: 1.6; color: #212529; text-align: center; text-decoration: none; vertical-align: middle; cursor: pointer; -webkit-user-select: none; -moz-user-select: none; user-select: none; background-color: transparent; border: 1px solid transparent; padding: 0.65rem 1.2rem; font-size: 1rem; border-radius: 0.375rem; transition: color .15s ease-in-out,background-color .15s ease-in-out,border-color .15s ease-in-out,box-shadow .15s ease-in-out; }
    .btn-primary { color: #fff; background-color: #3a7563; border-color: #3a7563; }
    .btn-primary:hover { color: #fff; background-color: #2c5a4c; border-color: #285144; }
    .btn-secondary { color: #fff; background-color: #6c757d; border-color: #6c757d; }
    .btn-secondary:hover { color: #fff; background-color: #5a6268; border-color: #545b62; }

    /* =================================================
       Alert Messages
       ================================================= */
    .alert { padding: 1rem 1rem; margin-bottom: 1rem; border: 1px solid transparent; border-radius: 0.375rem; position: relative; }
    .alert-success { color: #0a3622; background-color: #d1e7dd; border-color: #a3cfbb; }
    .alert-danger { color: #58151c; background-color: #f8d7da; border-color: #f1aeb5; }

    .custom-modal {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 1000;
        opacity: 1;
        transition: opacity 0.3s ease;
    }

    .custom-modal.hidden {
        opacity: 0;
        pointer-events: none;
    }

    .modal-content {
        background-color: #fff;
        border-radius: 8px;
        width: 100%;
        max-width: 450px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        transform: scale(1);
        transition: transform 0.3s ease;
    }

    .hidden .modal-content {
        transform: scale(0.8);
    }

    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px 20px;
        border-bottom: 1px solid #e9ecef;
    }

    .modal-header h4 {
        margin: 0;
        font-size: 1.25rem;
        font-weight: 600;
        color: #343a40;
    }

    .close-modal {
        font-size: 1.5rem;
        font-weight: 700;
        color: #6c757d;
        cursor: pointer;
        padding: 0;
        background: none;
        border: none;
    }

    .close-modal:hover {
        color: #dc3545;
    }

    .modal-body {
        padding: 20px;
        text-align: center;
    }

    .warning-icon {
        font-size: 3rem;
        color: #ffc107;
        margin-bottom: 15px;
    }

    .modal-body p {
        margin: 0 0 10px;
        font-size: 1rem;
    }

    .text-muted {
        color: #6c757d;
        font-size: 0.9rem;
    }

    .modal-footer {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        padding: 15px 20px;
        border-top: 1px solid #e9ecef;
    }

    .btn-danger {
        background-color: #dc3545;
        border-color: #dc3545;
        color: white;
    }

    .btn-danger:hover {
        background-color: #c82333;
        border-color: #bd2130;
    }


    /* =================================================
       Responsive Styles (Excluding Footer)
       ================================================= */
    @media (max-width: 992px) {
        .dashboard-sidebar { width: 220px; }
        .dashboard-content { margin-left: 220px; width: calc(100% - 220px); padding: 20px; }
        .products-grid { grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px; }
        .page-title { font-size: 1.6rem; }
        .btn-add-product { padding: 8px 16px; font-size: 0.9rem; }
    }

    @media (max-width: 768px) {
        .dashboard-sidebar { width: 100%; position: relative; top: 0; min-height: auto; height: auto; margin-bottom: 0; z-index: 1; border-bottom: 1px solid #dee2e6; }
        .dashboard-content { margin-left: 0; width: 100%; min-height: auto; }
        .page-header { flex-direction: column; align-items: flex-start; gap: 15px; }
        .products-grid { grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); }
        .product-form-container { padding: 20px; }
        .product-form-header h1.h2 { font-size: 1.4rem; }
    }

    @media (max-width: 576px) {
        .products-grid { grid-template-columns: 1fr; gap: 15px; }
        .dashboard-content { padding: 15px; }
        .product-form-container { padding: 15px; }
        .product-form-footer { flex-direction: column; gap: 10px; }
        .product-form-footer .btn { width: 100%; }
        .page-title { font-size: 1.4rem; }
        .product-title { font-size: 1.1rem; }
        .product-price { font-size: 1rem; }
        .form-control, .form-select, .btn { font-size: 0.95rem; }
        .modal-content { max-width: 90%;}
        .modal-footer { flex-direction: column-reverse; }
        .modal-footer .btn { width: 100%; }
    }

</style>

<div class="dashboard-wrapper">
    <!-- Sidebar -->
    <div class="dashboard-sidebar">
        <h2>Dashboard</h2>
        <nav>
            <a href="VendorHome-Page.php" class="nav-link">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="ProductManagement-page.php" class="nav-link active">
                <i class="fas fa-box"></i> Product Management
            </a>
            <a href="OrderManagement-page.php" class="nav-link">
                <i class="fas fa-shopping-cart"></i> Order Management
            </a>
            <a href="SubscriptionDisplay-page.php" class="nav-link">
                <i class="fas fa-crown"></i> Subscription
            </a>

        </nav>
    </div>

    <!-- Main Content Area -->
    <div class="dashboard-content">
        <?php
        // Display success or error messages if any
        if(isset($_SESSION['product_success'])) {
            echo '<div class="alert alert-success">' . $_SESSION['product_success'] . '</div>';
            unset($_SESSION['product_success']);
        }
        
        if(isset($_SESSION['product_error'])) {
            echo '<div class="alert alert-danger">' . $_SESSION['product_error'] . '</div>';
            unset($_SESSION['product_error']);
        }
        ?>
        
        <?php if ($showAddProductForm): ?>
            <!-- Add/Edit Product Form -->
            <div class="product-form-container">
                <div class="product-form-header">
                    <h1 class="h2"><?php echo $editMode ? 'Edit Product' : 'Add New Product'; ?></h1>
                    <a href="ProductManagement-page.php" class="product-form-close">×</a>
                </div>
                
                <?php
                // If in edit mode, fetch product details
                $productData = [];
                if ($editMode && $productId > 0) {
                    // Get the vendor_id for this user
                    $user_id = $_SESSION['user_id'] ?? 0;
                    $vendor_id = 0;
                    
                    $vendorQuery = "SELECT vendor_id FROM vendors WHERE user_id = ?";
                    $vendorStmt = $pdo->prepare($vendorQuery);
                    $vendorStmt->bindParam(1, $user_id, PDO::PARAM_INT);
                    $vendorStmt->execute();
                    
                    if ($vendorStmt->rowCount() > 0) {
                        $vendorRow = $vendorStmt->fetch(PDO::FETCH_ASSOC);
                        $vendor_id = $vendorRow['vendor_id'];
                    }
                    
                    // Query to get product details (only if it belongs to this vendor)
                    $stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = ? AND vendor_id = ? LIMIT 1");
                    $stmt->bindParam(1, $productId, PDO::PARAM_INT);
                    $stmt->bindParam(2, $vendor_id, PDO::PARAM_INT);
                    $stmt->execute();
                    
                    if ($stmt->rowCount() > 0) {
                        $productData = $stmt->fetch(PDO::FETCH_ASSOC);
                    } else {
                        // Product not found or doesn't belong to this vendor
                        $_SESSION['product_error'] = "Product not found or you don't have permission to edit it.";
                        header("Location: ProductManagement-page.php");
                        exit;
                    }
                }
                ?>
                
                <form id="productForm" action="components/includes/process_product.php" method="post" enctype="multipart/form-data" onsubmit="return validateForm()">
                    <input type="hidden" name="product_id" value="<?php echo $editMode ? htmlspecialchars($productData['product_id']) : ''; ?>">
                    
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label for="productName" class="form-label">Product Name</label>
                            <input type="text" class="form-control" id="productName" name="name" required
                                value="<?php echo $editMode ? htmlspecialchars($productData['name']) : ''; ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="category" class="form-label">Category</label>
                            <select class="form-select" id="category" name="category_id" required>
                                <option value="">Select Category</option>
                                <?php
                                // Fetch all categories from product_categories table
                                $categoryQuery = "SELECT category_id, name FROM product_categories ORDER BY name ASC";
                                $categoryStmt = $pdo->query($categoryQuery);
                                
                                if ($categoryStmt && $categoryStmt->rowCount() > 0) {
                                    // Output each category as an option
                                    while($categoryRow = $categoryStmt->fetch(PDO::FETCH_ASSOC)) {
                                        $categoryId = $categoryRow['category_id'];
                                        $categoryName = $categoryRow['name'];
                                        $selected = ($editMode && $productData['category_id'] == $categoryId) ? 'selected' : '';
                                        echo "<option value=\"$categoryId\" $selected>$categoryName</option>";
                                    }
                                } else {
                                    echo "<option value=\"\" disabled>No categories found</option>";
                                }
                                ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="5" required><?php echo $editMode ? htmlspecialchars($productData['description']) : ''; ?></textarea>
                    </div>
                    
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <label for="basePrice" class="form-label">Base Price</label>
                            <div class="input-group">
                                <span class="input-group-text">RM</span>
                                <input type="number" step="0.01" class="form-control" id="basePrice" name="base_price" required
                                    value="<?php echo $editMode ? htmlspecialchars($productData['base_price']) : ''; ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label for="quantity" class="form-label">Quantity Available</label>
                            <input type="number" class="form-control" id="quantity" name="quantity_available" required
                                value="<?php echo $editMode ? htmlspecialchars($productData['quantity_available']) : ''; ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="unit" class="form-label">Unit</label>
                            <!-- START: Replaced Select with Input -->
                            <input type="text" class="form-control" id="unit" name="unit" required
                                   placeholder="e.g., kg, piece, pack"
                                   value="<?php echo $editMode ? htmlspecialchars($productData['unit']) : ''; ?>"
                                   maxlength="50">  <?php // Optional: add maxlength ?>
                            <!-- END: Replaced Select with Input -->
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="available" <?php echo ($editMode && $productData['status'] == 'available') ? 'selected' : ''; ?>>Available</option>
                            <option value="out_of_stock" <?php echo ($editMode && $productData['status'] == 'out_of_stock') ? 'selected' : ''; ?>>Out of Stock</option>
                            <option value="discontinued" <?php echo ($editMode && $productData['status'] == 'discontinued') ? 'selected' : ''; ?>>Discontinued</option>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label for="productImages" class="form-label">Product Images</label>
                        <input type="file" class="form-control" id="productImages" name="images[]" multiple accept="image/*" <?php echo ($editMode ? '' : 'required'); ?>>
                        <div class="form-text">You can upload up to 5 images. First image will be used as the product thumbnail.</div>
                        <div id="imageError" class="text-danger" style="display: none;">Maximum 5 images allowed.</div>
                        
                        <?php if ($editMode && !empty($productData['images'])): ?>
                            <div class="mt-2">
                                <p class="text-muted">Current images:</p>
                                <div class="d-flex flex-wrap gap-2">
                                    <?php 
                                    $images = json_decode($productData['images']) ?? [];
                                    foreach ($images as $index => $image): 
                                    ?>
                                        <div class="position-relative">
                                            <img src="<?php echo htmlspecialchars($image); ?>" alt="Product image <?php echo $index + 1; ?>" 
                                                 class="img-thumbnail" style="width: 100px; height: 100px; object-fit: cover;">
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="product-form-footer">
                        <a href="ProductManagement-page.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">Save Product</button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <!-- Product Management Page - New Design -->
            <div class="page-header">
                <h1 class="page-title">Your Products</h1>
                <a href="ProductManagement-page.php?action=add" class="btn-add-product">
                    <i class="fas fa-plus"></i> Add New Product
                </a>
            </div>
            
            <!-- Product Grid - New Design -->
            <div class="products-grid">
                <?php                
                // Get vendor ID from the database based on user_id in the session
                $user_id = $_SESSION['user_id'] ?? 0; // Get the logged-in user ID from session
                $vendor_id = 0; // Initialize vendor_id
                
                // Query to get vendor_id based on user_id from vendors table
                $vendorQuery = "SELECT vendor_id FROM vendors WHERE user_id = ?";
                $vendorStmt = $pdo->prepare($vendorQuery);
                $vendorStmt->bindParam(1, $user_id, PDO::PARAM_INT);
                $vendorStmt->execute();
                
                if ($vendorStmt->rowCount() > 0) {
                    $vendorRow = $vendorStmt->fetch(PDO::FETCH_ASSOC);
                    $vendor_id = $vendorRow['vendor_id'];
                }
                
                // Now use $vendor_id to query products
                $sql = "SELECT p.*, pc.name as category_name 
                       FROM products p 
                       LEFT JOIN product_categories pc ON p.category_id = pc.category_id 
                       WHERE p.vendor_id = ? 
                       ORDER BY p.created_at DESC";
                
                $stmt = $pdo->prepare($sql);
                $stmt->bindParam(1, $vendor_id, PDO::PARAM_INT);
                $stmt->execute();
                
                // Check if there are products
                if ($stmt->rowCount() > 0) {
                    // Output data of each row
                    while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        // Set the fixed image path
                        $firstImage = "pictures/product/fruit/67fdf6bd34f14_skeleton.jpg";
                        
                        // Determine status text and badge color
                        $statusText = "Available";
                        $badgeClass = "background-color: #28a745;"; // Default green for Available
                        
                        if (isset($row["status"])) {
                            switch ($row["status"]) {
                                case 'out_of_stock':
                                    $statusText = "Out of Stock";
                                    $badgeClass = "background-color: #ffc107; color: #000;"; // Yellow for Out of Stock
                                    break;
                                case 'discontinued':
                                    $statusText = "Discontinued";
                                    $badgeClass = "background-color: #dc3545;"; // Red for Discontinued
                                    break;
                            }
                        }
                        
                        echo '
<div class="product-card" onclick="goToProductPage(' . $row["product_id"] . ', event)">
    <div class="product-image-container">';

// Get the first image from the JSON array
// Replace the current image handling code with this more flexible approach:
$images = $row["images"] ?? '';
$firstImage = "pictures/product/fruit/67fdf6bd34f14_skeleton.jpg"; // Default fallback image

if (!empty($images)) {
    // Try handling as JSON first
    $imagesArray = json_decode($images, true);
    
    // If not valid JSON, try handling as comma-separated string
    if ($imagesArray === null) {
        $imagesArray = explode(",", $images);
    }
    
    // If we have any images, use the first one
    if (is_array($imagesArray) && !empty($imagesArray)) {
        $imagePath = trim($imagesArray[0]);
        
        // Check if file exists
        if (file_exists($imagePath)) {
            $firstImage = $imagePath;
        } 
        // If path doesn't include category, try to build it
        else if (isset($row['category_name']) && !empty($row['category_name'])) {
            $categoryFolder = strtolower($row['category_name']);
            // Replace special characters
            $categoryFolder = str_replace(' ', '', $categoryFolder);
            $categoryFolder = str_replace('&', '', $categoryFolder);
            
            // If path already has pictures/product but is missing category
            if (strpos($imagePath, 'pictures/product/') === 0) {
                $filename = basename($imagePath);
                $newPath = "pictures/product/{$categoryFolder}/{$filename}";
                
                if (file_exists($newPath)) {
                    $firstImage = $newPath;
                }
            }
            // Otherwise try direct category path if it's just a filename
            else {
                $filename = basename($imagePath);
                $newPath = "pictures/product/{$categoryFolder}/{$filename}";
                
                if (file_exists($newPath)) {
                    $firstImage = $newPath;
                }
            }
        }
    }
}

echo '
        <img src="' . htmlspecialchars($firstImage) . '" class="product-image" alt="' . htmlspecialchars($row["name"]) . '">
        <div class="product-badge" style="' . $badgeClass . '">' . $statusText . '</div>
    </div>
    <div class="product-details">
        <h3 class="product-title">' . htmlspecialchars($row["name"]) . '</h3>
        <p class="product-description">' . htmlspecialchars($row["description"]) . '</p>
        <div class="product-price-info">
            <div class="product-price">RM' . number_format($row["base_price"], 2) . '/' . htmlspecialchars($row["unit"]) . '</div>
            <div class="product-stock">' . htmlspecialchars($row["quantity_available"]) . ' x ' . htmlspecialchars($row["unit"]) . ' available</div>
        </div>
        <div class="product-actions">
            <a href="ProductManagement-page.php?action=edit&product_id=' . $row["product_id"] . '" class="btn-edit" onclick="event.stopPropagation();">
                <i class="fas fa-edit btn-icon"></i> Edit
            </a>
            <button class="btn-delete" onclick="deleteProduct(' . $row["product_id"] . ', event)">
                <i class="fas fa-trash btn-icon"></i> Delete
            </button>
        </div>
    </div>
</div>';
                    }
                } else {
                    // No products found
                    echo '
                    <div class="empty-state" style="grid-column: 1 / -1;">
                        <i class="fas fa-box-open fa-3x mb-3"></i>
                        <h4>No Products Found</h4>
                        <p>Start adding products to grow your business.</p>
                        <a href="ProductManagement-page.php?action=add" class="btn-add-product mt-3">
                            <i class="fas fa-plus"></i> Add Your First Product
                        </a>
                    </div>';
                }
                ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div id="delete-modal" class="custom-modal hidden">
    <div class="modal-content">
        <div class="modal-header">
            <h4>Confirm Deletion</h4>
            <span class="close-modal">&times;</span>
        </div>
        <div class="modal-body">
            <div class="warning-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <p>Are you sure you want to delete this product?</p>
            <p class="text-muted">This action cannot be undone.</p>
        </div>
        <div class="modal-footer">
            <button id="cancel-delete" class="btn btn-secondary">Cancel</button>
            <button id="confirm-delete" class="btn btn-danger">
                <i class="fas fa-trash btn-icon"></i> Delete Product
            </button>
        </div>
    </div>
</div>

<script>
    // Validate image uploads - max 5 images
    function validateForm() {
        const fileInput = document.getElementById('productImages');
        const errorElement = document.getElementById('imageError');
        
        if (fileInput.files.length > 5) {
            errorElement.style.display = 'block';
            return false;
        } else {
            errorElement.style.display = 'none';
            return true;
        }
    }
    
    // Function to navigate to product detail page
    function goToProductPage(productId, event) {
        if (event.target.closest('.btn-edit') || event.target.closest('.btn-delete')) {
            // Don't navigate if clicking on the edit or delete buttons
            return;
        }
        window.location.href = 'product-page.php?id=' + productId;
    }
    
    // Variables to store product ID being deleted
    let productToDelete = null;
    
    // Function to show the delete modal
    function deleteProduct(productId, event) {
        // Stop the click event from bubbling up to the card
        if (event) {
            event.stopPropagation();
        }
        
        // Store the product ID for later use
        productToDelete = productId;
        
        // Show the modal
        document.getElementById('delete-modal').classList.remove('hidden');
    }
    
    // Function to handle the actual deletion
    function confirmDeleteProduct() {
        if (productToDelete) {
            // Create a form to submit the delete request
            const form = document.createElement('form');
            form.method = 'POST';   
            form.action = 'components/includes/delete_product.php';
            form.style.display = 'none';
            
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'product_id';
            input.value = productToDelete;
            
            form.appendChild(input);
            document.body.appendChild(form);
            form.submit();
        }
    }
    
    // Function to hide the modal
    function hideDeleteModal() {
        document.getElementById('delete-modal').classList.add('hidden');
        productToDelete = null;
    }
    
    // Add event listeners when the DOM is loaded
    document.addEventListener('DOMContentLoaded', function() {
        // Add event listener for confirm button
        document.getElementById('confirm-delete').addEventListener('click', confirmDeleteProduct);
        
        // Add event listeners for cancel and close buttons
        document.getElementById('cancel-delete').addEventListener('click', hideDeleteModal);
        document.querySelector('.close-modal').addEventListener('click', hideDeleteModal);
        
        // Close modal when clicking outside the modal content
        document.getElementById('delete-modal').addEventListener('click', function(event) {
            if (event.target === this) {
                hideDeleteModal();
            }
        });
        
        // Add keyboard support (Escape to cancel, Enter to confirm)
        document.addEventListener('keydown', function(event) {
            if (!document.getElementById('delete-modal').classList.contains('hidden')) {
                if (event.key === 'Escape') {
                    hideDeleteModal();
                } else if (event.key === 'Enter') {
                    confirmDeleteProduct();
                }
            }
        });
    });

    // Function to handle the actual deletion
    function confirmDeleteProduct() {
        if (productToDelete) {
            // Show loading state on button
            const confirmBtn = document.getElementById('confirm-delete');
            const originalText = confirmBtn.innerHTML;
            confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting...';
            confirmBtn.disabled = true;
            
            // Use fetch API to submit deletion request
            fetch('components/includes/delete_product.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: 'product_id=' + productToDelete
            })
            .then(response => response.json())
            .then(data => {
                hideDeleteModal();
                
                if (data.success) {
                    // Show success message
                    const alertDiv = document.createElement('div');
                    alertDiv.className = 'alert alert-success';
                    alertDiv.textContent = 'Product deleted successfully.';
                    
                    // Insert at top of content area
                    const contentArea = document.querySelector('.dashboard-content');
                    contentArea.insertBefore(alertDiv, contentArea.firstChild);
                    
                    // Remove the product card
                    const productCard = document.querySelector(`.product-card[onclick*="${productToDelete}"]`);
                    if (productCard) {
                        productCard.remove();
                    }
                    
                    // Check if there are no products left
                    const productCards = document.querySelectorAll('.product-card');
                    if (productCards.length === 0) {
                        // Show empty state
                        const productsGrid = document.querySelector('.products-grid');
                        productsGrid.innerHTML = `
                        <div class="empty-state" style="grid-column: 1 / -1;">
                            <i class="fas fa-box-open fa-3x mb-3"></i>
                            <h4>No Products Found</h4>
                            <p>Start adding products to grow your business.</p>
                            <a href="ProductManagement-page.php?action=add" class="btn-add-product mt-3">
                                <i class="fas fa-plus"></i> Add Your First Product
                            </a>
                        </div>`;
                    }
                    
                    // Auto-hide the message after 3 seconds
                    setTimeout(() => {
                        alertDiv.style.opacity = '0';
                        setTimeout(() => alertDiv.remove(), 500);
                    }, 3000);
                } else {
                    // Show error message
                    alert(data.message || 'Error deleting product.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while deleting the product.');
                confirmBtn.innerHTML = originalText;
                confirmBtn.disabled = false;
            });
        }
    }
</script>

<?php include 'components/footer-scripts.php'; ?>