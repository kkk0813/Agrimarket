<?php
// Add this line at the absolute top
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once 'components/includes/PDOconn.php'; // Ensure correct path to your PDO connection file

// --- Fetch existing categories (including description) ---
try {
    $categoriesQuery = "SELECT category_id, name, description FROM product_categories ORDER BY name ASC";
    $categoriesStmt = $pdo->prepare($categoriesQuery);
    $categoriesStmt->execute();
    $categories = $categoriesStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database Error fetching categories: " . $e->getMessage()); // Log error
    $categories = []; // Ensure $categories is an array even on error
    // Optionally set a session message for the user
    $_SESSION['message'] = ['type' => 'error', 'text' => 'Could not load product categories due to a database error.'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AgriMarket Solutions - Product Categories</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* === Full CSS Block === */
        :root { /* CSS Variables */
            --primary-color: #2e7d32; --secondary-color: #81c784; --dark-color: #1b5e20;
            --light-color: #e8f5e9; --danger-color: #c62828; --warning-color: #f9a825;
            --info-color: #0277bd; --grey-light: #f5f5f5; --grey-dark: #555;
            --success-color: #28a745; /* Added success color */
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--grey-light);
            color: #333;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styles */
        .sidebar {
            width: 250px;
            background-color: var(--primary-color);
            color: white;
            padding: 20px 0;
            transition: all 0.3s;
            position: fixed;
            height: 100%;
            z-index: 1000;
            overflow-y: auto;
        }

        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            text-align: center;
        }

        .sidebar-header h3 {
            color: white;
            font-size: 1.3rem;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .sidebar-menu ul {
            list-style: none;
        }

        .sidebar-menu li {
            margin-bottom: 5px;
        }

        .sidebar-menu a {
            display: block;
            padding: 10px 20px;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
        }

        .sidebar-menu a:hover, .sidebar-menu a.active {
            background-color: var(--dark-color);
        }

        .sidebar-menu i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        .main-content {
            flex-grow: 1;
            margin-left: 250px;
            padding: 25px;
            transition: margin-left 0.3s ease;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            background-color: white;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            margin-bottom: 25px;
            border-radius: 5px;
        }

        .header h2 {
            color: var(--primary-color);
            font-size: 1.6rem;
        }

        .table-container {
            background-color: white;
            padding: 25px;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            margin-bottom: 25px;
            overflow-x: auto;
        }

        .table-container h3 {
            color: var(--primary-color);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
            font-size: 1.2rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table th,
        table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }

        table th {
            background-color: #f9f9f9;
            color: var(--grey-dark);
            font-weight: 600;
            white-space: nowrap;
        }

        table tr:hover {
            background-color: var(--grey-light);
        }

        table td:last-child {
            /* Adjusted for potentially wider content */
            min-width: 150px; /* Ensure enough space for buttons */
        }

        .description-cell {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: nowrap; /* Prevent wrapping */
        }

        .description-cell .description-text {
            flex-grow: 1; /* Take available space */
            white-space: pre-wrap; /* Keep line breaks */
            margin-right: 10px; /* Space before buttons */
            word-break: break-word; /* Break long words if needed */
            min-width: 100px; /* Give it some minimum width */
        }

        .description-cell .action-buttons {
            flex-shrink: 0; /* Prevent buttons from shrinking */
            white-space: nowrap; /* Keep buttons on one line */
        }

        table td form {
            margin: 0;
            display: inline-block; /* Keep form inline */
        }

        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            margin-left: 5px; /* Space between buttons */
            vertical-align: middle;
        }

        .btn-primary { background-color: var(--primary-color); color: white; }
        .btn-primary:hover { background-color: var(--dark-color); }
        .btn-danger { background-color: var(--danger-color); color: white; }
        .btn-danger:hover { background-color: #a02020; }
        .btn-warning { background-color: var(--warning-color); color: #333; }
        .btn-warning:hover { background-color: #e69500; }
        .btn-success { background-color: var(--success-color); color: white; }
        .btn-success:hover { background-color: #218838; }
        .btn-secondary { background-color: #6c757d; color: white; }
        .btn-secondary:hover { background-color: #5a6268;}
        .btn-sm { padding: 3px 8px; font-size: 0.75rem; }

        .form-group {
            margin-bottom: 20px;
            flex-grow: 1;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--grey-dark);
        }

        .form-group input[type="text"],
        .form-group textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 1rem;
            transition: border-color 0.2s;
        }
        /* Style for disabled inputs */
        .form-group input:disabled {
             background-color: #eee;
             cursor: not-allowed;
             opacity: 0.7;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            border-color: var(--primary-color);
            outline: none;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 40px;
        }

        .table-container form:first-of-type { /* Target Add Category form */
            margin-bottom: 30px; /* More space after add form */
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }

        .add-category-form-fields {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: flex-end;
        }

        .add-category-form-fields .form-group {
            margin-bottom: 0; /* Remove bottom margin inside flex container */
            min-width: 250px; /* Ensure fields have decent width */
        }

        .add-category-form-fields button {
            flex-shrink: 0; /* Don't let button shrink */
            margin-left: auto; /* Push button to the right */
        }

        /* Modal Styles */
        .modal {
            display: none; /* Hidden by default */
            position: fixed; /* Stay in place */
            z-index: 1001; /* Sit on top */
            left: 0;
            top: 0;
            width: 100%; /* Full width */
            height: 100%; /* Full height */
            overflow: auto; /* Enable scroll if needed */
            background-color: rgba(0,0,0,0.5); /* Black w/ opacity */
            padding-top: 60px;
        }

        .modal-content {
            background-color: #fefefe;
            margin: 5% auto; /* 5% from the top and centered */
            padding: 25px 30px;
            border: 1px solid #ddd;
            width: 80%; /* Could be more or less, depending on screen size */
            max-width: 600px; /* Maximum width */
            border-radius: 5px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            animation: fadeIn 0.3s;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
            margin-bottom: 20px;
        }

        .modal-header h3 {
            color: var(--primary-color);
            margin: 0;
            font-size: 1.4rem;
        }

        .close {
            color: #aaa;
            font-size: 30px;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.2s;
        }

        .close:hover,
        .close:focus {
            color: #333;
            text-decoration: none;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }

        .form-actions button {
            margin-left: 10px;
            min-width: 80px;
        }

        /* Message Styles */
        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            border: 1px solid transparent;
            font-weight: 500;
        }
        .message.success { color: #155724; background-color: #d4edda; border-color: #c3e6cb; }
        .message.error { color: #721c24; background-color: #f8d7da; border-color: #f5c6cb; }
        .message.info { color: #0c5460; background-color: #d1ecf1; border-color: #bee5eb; } /* Added info style */

        /* Fix column widths */
        table th:first-child,
        table td:first-child {
            width: 25%; /* Make category name column width fixed */
        }

        table th:nth-child(2),
        table td:nth-child(2) {
            width: 75%; /* Make description column take the rest of the space */
        }

        /* Improve the description cell layout */
        .description-cell {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .description-text {
            flex: 1; /* Take available space */
            padding-right: 15px; /* Space between text and buttons */
        }

        .action-buttons {
            min-width: 140px; /* Fixed width for buttons area */
            text-align: right; /* Right-align buttons */
            white-space: nowrap; /* Keep buttons on same line */
        }

        /* Add some whitespace to make table more readable */
        table th, table td {
            padding: 15px;
        }

        /* Responsive adjustments */
        @media (max-width: 992px) {
            .add-category-form-fields {
                flex-direction: column;
                align-items: stretch;
            }
            .add-category-form-fields button {
                margin-left: 0;
                width: 100%;
                margin-top: 10px; /* Add space when stacked */
            }
        }

        @media (max-width: 768px) {
            .sidebar { width: 80px; }
            .sidebar-header h3, .sidebar-menu a span { display: none; }
            .sidebar-menu a { justify-content: center; padding: 15px 5px; }
            .sidebar-menu i { margin-right: 0; font-size: 1.3rem; }
            .main-content { margin-left: 80px; }
            .modal-content { width: 90%; margin: 10% auto; }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header"><h3>AgriMarket Admin</h3></div>
            <div class="sidebar-menu">
                <ul>
                    <li><a href="adminDashboard-page.php" class="active"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a></li>
                    <li><a href="staffManagement-page.php"><i class="fas fa-user-shield"></i> <span>Staff Management</span></a></li>
                    <li><a href="productCategories-page.php"><i class="fas fa-boxes"></i> <span>Product Categories</span></a></li>
                    <li><a href="websiteSettings-page.php"><i class="fas fa-cog"></i> <span>Website Settings</span></a></li>
                    <li><a href="reportingAnalytics-page.php"><i class="fas fa-chart-line"></i> <span>Reports and Analytics</span></a></li>
                    <li><a href="refund-page.php"><i class="fas fa-undo"></i> <span>Refund Processing</span></a></li>
                    
                    <!-- Add a separator line and then the home button -->
                    <li style="border-top: 1px solid rgba(255,255,255,0.1); margin-top: 15px; padding-top: 15px;"></li>
                    <li><a href="home-page.php"><i class="fas fa-home"></i> <span>Back to Home</span></a></li>
                </ul>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h2>Product Categories</h2>
            </div>

            <!-- Display Session Messages -->
            <?php if (isset($_SESSION['message'])): ?>
                <div class="message <?php echo htmlspecialchars($_SESSION['message']['type']); ?>">
                    <?php echo htmlspecialchars($_SESSION['message']['text']); unset($_SESSION['message']); ?>
                </div>
            <?php endif; ?>

            <!-- Product Categories Section -->
            <div class="table-container">
                <h3>Manage Product Categories</h3>
                <!-- Add Category Form -->
                <form action="components/includes/addCategory.php" method="POST" class="add-category-form">
                   <div class="add-category-form-fields">
                        <div class="form-group">
                            <label for="categoryName">New Category Name</label>
                            <input type="text" id="categoryName" name="category_name" required placeholder="Enter category name">
                        </div>
                        <div class="form-group">
                            <label for="categoryDescription">Description (Optional)</label>
                            <input type="text" id="categoryDescription" name="category_description" placeholder="Enter short description">
                        </div>
                        <button type="submit" class="btn btn-primary">Add Category</button>
                   </div>
                </form>

                <!-- Category Table -->
                <table>
                    <thead>
                        <tr>
                            <th style="width: 25%;">Category Name</th>
                            <th style="width: 75%;">Description & Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($categories)): ?>
                            <?php foreach ($categories as $category): ?>
                            <tr>
                                <td style="width: 25%;"><?php echo htmlspecialchars($category['name']); ?></td>
                                <td style="width: 75%;">
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <div style="flex: 1;">
                                            <?php echo htmlspecialchars($category['description'] ?? 'N/A'); ?>
                                        </div>
                                        <div style="min-width: 140px; text-align: right;">
                                            <button
                                                type="button"
                                                class="btn btn-warning btn-sm"
                                                onclick="openEditModal(
                                                    <?php echo $category['category_id']; ?>,
                                                    '<?php echo htmlspecialchars(addslashes($category['name']), ENT_QUOTES); ?>',
                                                    '<?php echo htmlspecialchars(addslashes($category['description'] ?? ''), ENT_QUOTES); ?>'
                                                )">
                                                Modify
                                            </button>
                                            <form action="components/includes/deleteCategory.php" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this category? This action cannot be undone.');">
                                                <input type="hidden" name="category_id" value="<?php echo $category['category_id']; ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="2" style="text-align: center;">No categories found. Add one above!</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Footer -->
            <footer style="text-align: center; padding-top: 30px; margin-top: 20px; border-top: 1px solid #eee; color: #666; font-size: 0.9rem;">
                <p>AgriMarket Solutions © <?php echo date('Y'); ?> | Admin Panel</p>
            </footer>
        </div> <!-- /main-content -->
    </div> <!-- /dashboard-container -->

    <!-- Edit Category Modal -->
    <div id="editCategoryModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Modify Category Description</h3> <!-- Updated title -->
                <span class="close" onclick="closeModal('editCategoryModal')">×</span>
            </div>
            <!-- Form submits directly via POST -->
            <form id="editCategoryForm" action="components/includes/updateCategoryDescription.php" method="POST">
                <input type="hidden" id="editCategoryId" name="category_id">
                <div class="form-group">
                    <label for="editCategoryName">Category Name (Read-only)</label>
                    <!-- Name input is disabled -->
                    <input type="text" id="editCategoryName" name="category_name_display" disabled>
                </div>
                <div class="form-group">
                    <label for="editCategoryDescription">Description (Editable)</label>
                    <!-- Description input is editable -->
                    <input type="text" id="editCategoryDescription" name="category_description" placeholder="Enter new description...">
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editCategoryModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Description</button> <!-- Updated button text -->
                </div>
            </form>
        </div>
    </div>

    <!-- JavaScript -->
    <script>
        // Function to open the Edit Modal and populate it
        function openEditModal(id, currentName, currentDescription) {
            document.getElementById('editCategoryId').value = id;
            document.getElementById('editCategoryName').value = currentName; // Populate the disabled field for display
            document.getElementById('editCategoryDescription').value = currentDescription;
            document.getElementById('editCategoryModal').style.display = 'block';
        }

        // Function to close any modal
        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'none';
            }
        }

        // Close modal if user clicks outside of the modal content
        window.onclick = function(event) {
            const editModal = document.getElementById('editCategoryModal');
            if (event.target == editModal) { // Check if the click is on the modal backdrop
                closeModal('editCategoryModal');
            }
        }
    </script>
</body>
</html>