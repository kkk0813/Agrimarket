<?php
// Start the session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Use the established PDO connection
require_once 'components/includes/PDOconn.php';

// --- Authentication & Vendor Check ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'vendor') {
    // Redirect to login page or show an error if the user is not a logged-in vendor
    header('Location: login.php'); // Adjust 'login.php' to your actual login page
    exit;
}

$user_id = $_SESSION['user_id'];
// error_log("Vendor Dashboard - User ID: " . $user_id); // Debug Log

// --- Get Vendor ID ---
$vendor_id = null;
try {
    // Use the existing PDO connection object $pdo
    $stmt_get_vid = $pdo->prepare("SELECT vendor_id FROM vendors WHERE user_id = :user_id");
    $stmt_get_vid->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt_get_vid->execute();
    $vendor = $stmt_get_vid->fetch(PDO::FETCH_ASSOC);
    if ($vendor) {
        $vendor_id = $vendor['vendor_id'];
        // error_log("Vendor Dashboard - Retrieved Vendor ID: " . $vendor_id); // Debug Log
    } else {
        error_log("Vendor record not found for user_id: " . $user_id); // Log error
        header("Location: Subscription-page.php");
        exit(); // Always call exit after header redirection

    }
} catch (PDOException $e) {
    error_log("Database error fetching vendor ID: " . $e->getMessage()); // Log detailed error
    die("Database error fetching vendor ID. Please contact support."); // User-friendly message
}

// Double check vendor_id (should not be null here if logic above is correct)
if ($vendor_id === null) {
     error_log("Failed to assign vendor ID after check for user_id: " . $user_id);
     die("Could not retrieve vendor ID."); // Or redirect with error
}


// --- Fetch Dashboard Data using PDO ---
// Initialize variables
$average_rating = 0.0; // Will be fetched from vendors table
$review_count = 0;
$total_revenue = 0.00;
$revenue_last_month = 0.00;
$revenue_current_month = 0.00;
$total_products = 0;
$new_products_count = 0;
$total_orders = 0;
$pending_orders = 0;
$recent_orders = [];
$best_selling_products = [];
$revenue_percentage_change = 0;
$error_message = null; // Initialize error message

// Use a try-catch block for robustness
try {

    // Fetch Vendor's Stored Average Rating
    $stmt_fetch_rating = $pdo->prepare("SELECT rating_average FROM vendors WHERE vendor_id = :vendor_id");
    $stmt_fetch_rating->bindParam(':vendor_id', $vendor_id, PDO::PARAM_INT);
    $stmt_fetch_rating->execute();
    $fetched_rating = $stmt_fetch_rating->fetchColumn();
    // Assign fetched value or default to 0.0
    $average_rating = ($fetched_rating !== false) ? (float)$fetched_rating : 0.0;

    // 1. Vendor's Revenue (Uses payments table, excludes canceled)
    $stmt_revenue = $pdo->prepare("
        SELECT
            COALESCE(SUM(CASE WHEN EXISTS (SELECT 1 FROM payments pay WHERE pay.order_id = o.order_id AND pay.status = 'completed') 
            AND o.order_status != 'canceled' THEN oi.price_at_purchase * oi.quantity ELSE 0 END), 0.00) as total_rev,
            COALESCE(SUM(CASE WHEN EXISTS (SELECT 1 FROM payments pay WHERE pay.order_id = o.order_id AND pay.status = 'completed') 
            AND o.order_status != 'canceled' AND o.created_at >= DATE_FORMAT(CURRENT_DATE - INTERVAL 1 MONTH, '%Y-%m-01') 
            AND o.created_at < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') THEN oi.price_at_purchase * oi.quantity ELSE 0 END), 0.00) as last_month_rev,
            COALESCE(SUM(CASE WHEN EXISTS (SELECT 1 FROM payments pay WHERE pay.order_id = o.order_id AND pay.status = 'completed') 
            AND o.order_status != 'canceled' AND o.created_at >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 
            THEN oi.price_at_purchase * oi.quantity ELSE 0 END), 0.00) as current_month_rev
        FROM order_items oi 
        JOIN orders o ON oi.order_id = o.order_id
        LEFT JOIN products p ON oi.product_id = p.product_id 
        WHERE (p.vendor_id = :vendor_id OR 
            (p.vendor_id IS NULL AND oi.order_id IN 
                (SELECT DISTINCT o2.order_id FROM orders o2 
                JOIN order_items oi2 ON o2.order_id = oi2.order_id 
                JOIN products p2 ON oi2.product_id = p2.product_id 
                WHERE p2.vendor_id = :vendor_id)))
    ");
    $stmt_revenue->bindParam(':vendor_id', $vendor_id, PDO::PARAM_INT);
    $stmt_revenue->execute();
    $revenue_data = $stmt_revenue->fetch(PDO::FETCH_ASSOC);
    if ($revenue_data) {
        $total_revenue = $revenue_data['total_rev'];
        $revenue_last_month = $revenue_data['last_month_rev'];
        $revenue_current_month = $revenue_data['current_month_rev'];
    }
    // Calculate percentage change
    if ($revenue_last_month > 0) {
        $revenue_percentage_change = (($revenue_current_month - $revenue_last_month) / $revenue_last_month) * 100;
    } elseif ($revenue_current_month > 0) {
        $revenue_percentage_change = 100;
    } else {
        $revenue_percentage_change = 0;
    }

    // 2. Total Products
    $stmt_products = $pdo->prepare("SELECT COUNT(*) FROM products WHERE vendor_id = :vendor_id");
    $stmt_products->bindParam(':vendor_id', $vendor_id, PDO::PARAM_INT);
    $stmt_products->execute();
    $total_products = $stmt_products->fetchColumn();
    $total_products = ($total_products !== false) ? (int)$total_products : 0;


    // 3. New Products
    $stmt_new_products = $pdo->prepare("SELECT COUNT(*) FROM products WHERE vendor_id = :vendor_id AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $stmt_new_products->bindParam(':vendor_id', $vendor_id, PDO::PARAM_INT);
    $stmt_new_products->execute();
    $new_products_count = $stmt_new_products->fetchColumn();
    $new_products_count = ($new_products_count !== false) ? (int)$new_products_count : 0;


    // 4. Total Orders (Using JOIN method)
    $stmt_total_orders = $pdo->prepare("
        SELECT COUNT(DISTINCT o.order_id) FROM orders o JOIN order_items oi ON o.order_id = oi.order_id JOIN products p ON oi.product_id = p.product_id
        WHERE p.vendor_id = :vendor_id
        -- AND o.order_status != 'canceled' -- Optional: Uncomment to exclude canceled from this count
    ");
    $stmt_total_orders->bindParam(':vendor_id', $vendor_id, PDO::PARAM_INT);
    $stmt_total_orders->execute();
    $total_orders = $stmt_total_orders->fetchColumn();
    $total_orders = ($total_orders !== false) ? (int)$total_orders : 0;


    // 5. Pending Orders (Using JOIN method)
    $stmt_pending_orders = $pdo->prepare("
        SELECT COUNT(DISTINCT o.order_id) FROM orders o JOIN order_items oi ON o.order_id = oi.order_id JOIN products p ON oi.product_id = p.product_id
        WHERE p.vendor_id = :vendor_id AND o.order_status IN ('pending', 'processing')
    ");
    $stmt_pending_orders->bindParam(':vendor_id', $vendor_id, PDO::PARAM_INT);
    $stmt_pending_orders->execute();
    $pending_orders = $stmt_pending_orders->fetchColumn();
    $pending_orders = ($pending_orders !== false) ? (int)$pending_orders : 0;


    // 6. Review Count (Calculated from approved product reviews)
    $stmt_review_count = $pdo->prepare("
        SELECT COUNT(pr.review_id) as count FROM product_reviews pr JOIN products p ON pr.product_id = p.product_id
        WHERE p.vendor_id = :vendor_id AND pr.status = 'approved'
    ");
    $stmt_review_count->bindParam(':vendor_id', $vendor_id, PDO::PARAM_INT);
    $stmt_review_count->execute();
    $review_count_val = $stmt_review_count->fetchColumn();
    $review_count = ($review_count_val !== false) ? (int)$review_count_val : 0;

    // 7. Recent Orders (Using JOIN method)
    $stmt_recent_orders = $pdo->prepare("
        SELECT DISTINCT o.order_id, o.total_amount, o.order_status, o.created_at, up.first_name, up.last_name
        FROM orders o JOIN order_items oi ON o.order_id = oi.order_id JOIN products p ON oi.product_id = p.product_id LEFT JOIN user_profiles up ON o.user_id = up.user_id
        WHERE p.vendor_id = :vendor_id
        -- AND o.order_status != 'canceled' -- Optional: Uncomment to hide canceled from recent list
        ORDER BY o.created_at DESC LIMIT 5
    ");
    $stmt_recent_orders->bindParam(':vendor_id', $vendor_id, PDO::PARAM_INT);
    $stmt_recent_orders->execute();
    $recent_orders = $stmt_recent_orders->fetchAll(PDO::FETCH_ASSOC);

    // 8. Best Selling Products (Excludes canceled, requires completed payment)
    $stmt_best_selling = $pdo->prepare("
        SELECT p.product_id, p.name, p.images, p.unit, SUM(oi.quantity) as total_sold
        FROM order_items oi JOIN products p ON oi.product_id = p.product_id JOIN orders o ON oi.order_id = o.order_id
        WHERE p.vendor_id = :vendor_id AND o.order_status != 'canceled'
          AND EXISTS ( SELECT 1 FROM payments pay WHERE pay.order_id = o.order_id AND pay.status = 'completed' )
        GROUP BY p.product_id, p.name, p.images, p.unit ORDER BY total_sold DESC LIMIT 3
    ");
    $stmt_best_selling->bindParam(':vendor_id', $vendor_id, PDO::PARAM_INT);
    $stmt_best_selling->execute();
    $best_selling_products = $stmt_best_selling->fetchAll(PDO::FETCH_ASSOC);


} catch (PDOException $e) {
    error_log("Dashboard Data Fetch Error (Vendor ID: $vendor_id): " . $e->getMessage());
    $error_message = "Could not load dashboard data. Please try again later or contact support.";
    // Ensure defaults are set if an error occurs
    $total_revenue = $total_products = $total_orders = $pending_orders = $new_products_count = 0;
    $average_rating = 0.0; // Reset rating if fetch fails
    $review_count = 0;
    $revenue_percentage_change = 0;
    $recent_orders = [];
    $best_selling_products = [];
}


// Set up variables needed in header
$selectedCategory = 0;
$sortOption = 'newest';
$searchQuery = '';

// Then include the header
include 'components/header.php';
?>

<!-- CSS Styles (Same as previous version) -->
<style>
    /* Dashboard layout */
    .dashboard-wrapper {
        display: flex;
        width: 100%;
        margin-top: 10px; /* Adjust based on actual header height */
    }

    /* Sidebar styling */
    .dashboard-sidebar {
        width: 250px; /* Fixed width */
        min-height: calc(100vh - 100px); /* Adjust 100px based on actual header height */
        background-color: #3a7563; /* Theme color */
        color: white;
        position: fixed; /* Fixed position */
        top: 100px; /* Position below header - Adjust based on header height */
        left: 0;
        bottom: 0;
        overflow-y: auto; /* Add scroll if needed */
    }

    .dashboard-sidebar h2 {
        padding: 20px 0 15px 20px;
        margin: 0;
        color: white;
        font-size: 1.4rem; /* Slightly smaller title */
    }

    .dashboard-sidebar .nav-link {
        color: rgba(255, 255, 255, 0.85);
        padding: 10px 20px;
        display: flex;
        align-items: center;
        text-decoration: none;
        transition: background-color 0.2s, color 0.2s; /* Basic transition */
    }

    .dashboard-sidebar .nav-link:hover,
    .dashboard-sidebar .nav-link.active {
        background-color: rgba(255, 255, 255, 0.1); /* Subtle hover/active */
        color: white;
    }

    .dashboard-sidebar .nav-link i {
        margin-right: 10px;
        width: 20px;
        text-align: center;
    }

    /* Main content styling */
    .dashboard-content {
        margin-left: 250px; /* Match sidebar width */
        padding: 20px;
        width: calc(100% - 250px); /* Remaining width */
        background-color: #f8f9fa; /* Light background */
        min-height: calc(100vh - 100px); /* Fill height below header */
    }

     /* Page Title in Content */
    .dashboard-content h1 {
        font-size: 2rem; /* 32px */
        font-weight: 600;
        color: #333;
        margin-bottom: 30px;
        margin-top: 10px;
    }

    /* Styles for Stats Cards and Tables (Copied from VendorHome CSS) */
    /* Keeping these as they are specific to the dashboard content */
    .stats-row { display: flex; flex-wrap: wrap; margin: 0 -10px 25px; }
    .stats-card { flex: 1 1 220px; margin: 0 10px 20px; background: white; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.05); border: 1px solid #e9ecef; display: flex; position: relative; overflow: hidden; }
    .stats-card::before { content: ""; position: absolute; top: 0; left: 0; width: 5px; height: 100%; }
    .stats-card.revenue::before { background-color: #28a745; }
    .stats-card.products::before { background-color: #17a2b8; }
    .stats-card.orders::before { background-color: #ffc107; }
    .stats-card.rating::before { background-color: #6f42c1; }
    .stats-card-body { padding: 20px 25px; flex-grow: 1; }
    .stats-card-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px; }
    .stats-card-title { color: #6c757d; font-size: 0.9rem; font-weight: 500; margin: 0; text-transform: uppercase; letter-spacing: 0.5px; }
    .stats-card-value { font-size: 1.85rem; font-weight: 700; margin: 5px 0 10px 0; color: #343a40; }
    .stats-card-icon-wrapper { margin-left: 15px; }
    .stats-card-icon { width: 50px; height: 50px; border-radius: 50%; background: #e9ecef; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; color: #495057; }
    .revenue .stats-card-icon { background-color: #d4edda; color: #155724;}
    .products .stats-card-icon { background-color: #d1ecf1; color: #0c5460;}
    .orders .stats-card-icon { background-color: #fff3cd; color: #856404;}
    .rating .stats-card-icon { background-color: #e2d9f3; color: #3c1e70;}
    .stats-card-footer { font-size: 0.85rem; color: #6c757d; margin-top: 10px; display: flex; align-items: center; }
    .stats-card-footer i { margin-right: 5px; }
    .text-success { color: #28a745 !important; }
    .text-danger { color: #dc3545 !important; }
    .text-warning { color: #ffc107 !important; }
    .text-info { color: #17a2b8 !important; }
    .text-muted { color: #6c757d !important; }

    .dashboard-card { background: white; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.05); border: 1px solid #e9ecef; margin-bottom: 25px; }
    .dashboard-card-header { padding: 15px 20px; border-bottom: 1px solid #e9ecef; display: flex; justify-content: space-between; align-items: center; background-color: #f8f9fa; border-top-left-radius: 8px; border-top-right-radius: 8px; }
    .dashboard-card-title { margin: 0; font-size: 1.15rem; font-weight: 600; color: #495057; }
    .dashboard-card-header .btn-outline-primary { font-size: 0.8rem; padding: 5px 10px; border-color: #3a7563; color: #3a7563; }
    .dashboard-card-header .btn-outline-primary:hover { background-color: #3a7563; color: white; }
    .dashboard-card-body { padding: 20px; }

    .table-responsive { overflow-x: auto; }
    .dashboard-table { width: 100%; border-collapse: collapse; margin-bottom: 0; }
    .dashboard-table th,
    .dashboard-table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #dee2e6; vertical-align: middle; font-size: 0.9rem; }
    .dashboard-table th { font-weight: 600; color: #495057; background-color: #f8f9fa; white-space: nowrap; }
    .dashboard-table tbody tr:last-child td { border-bottom: none; }
    .dashboard-table tbody tr:hover { background-color: #f1f1f1; }

    .badge { padding: 6px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; display: inline-block; /* Ensure badge displays correctly */ }
    .badge-processing { background-color: #ffc107; color: #343a40; }
    .badge-shipped { background-color: #17a2b8; color: white; }
    .badge-delivered { background-color: #28a745; color: white; }
    .badge-pending { background-color: #6c757d; color: white; }
    .badge-canceled { background-color: #dc3545; color: white; }
    .badge-secondary { background-color: #adb5bd; color: white; }

    .product-list { list-style: none; padding: 0; margin: 0; }
    .product-item { display: flex; align-items: center; padding: 15px 0; border-bottom: 1px solid #eee; }
    .product-item:last-child { border-bottom: none; padding-bottom: 0; }
    .product-item:first-child { padding-top: 0; }
    .product-image { width: 50px; height: 50px; border-radius: 4px; margin-right: 15px; object-fit: cover; border: 1px solid #eee; background-color: #f8f9fa; }
    .product-info h3 { margin: 0 0 4px 0; font-size: 0.95rem; font-weight: 600; color: #343a40; }
    .product-info p { margin: 0; color: #6c757d; font-size: 0.85rem; }

    /* Alert messages styling */
    .alert { padding: 12px 15px; margin-bottom: 20px; border: 1px solid transparent; border-radius: 4px; }
    .alert-success { color: #0f5132; background-color: #d1e7dd; border-color: #badbcc; }
    .alert-danger { color: #842029; background-color: #f8d7da; border-color: #f5c2c7; }

    /* Footer adjustments */
    footer.footer {
        margin-left: 250px; /* Match sidebar width */
        width: calc(100% - 250px);
        background-color: white;
        box-shadow: 0 -2px 10px rgba(0,0,0,0.1); /* Optional shadow */
        padding: 15px 20px;
        z-index: 95; /* Below sidebar if it needs to overlap */
        border-top: 1px solid #e9ecef; /* Add border like other cards */
        margin-top: auto; /* Push to bottom if content is short */
        position: relative; /* Ensure it's part of the normal flow */
    }

    /* Responsive styles */
    @media (max-width: 992px) {
        .dashboard-sidebar {
            width: 200px; /* Narrower sidebar */
        }
        .dashboard-content {
            margin-left: 200px;
            width: calc(100% - 200px);
        }
        footer.footer {
            margin-left: 200px;
            width: calc(100% - 200px);
        }
        .stats-card {
             flex-basis: calc(50% - 20px); /* Two cards per row */
        }
    }

    @media (max-width: 768px) {
        .dashboard-wrapper {
            flex-direction: column; /* Stack sidebar and content */
        }
        .dashboard-sidebar {
            width: 100%; /* Full width */
            position: relative; /* Not fixed */
            top: 0;
            min-height: auto; /* Height based on content */
            height: auto;
             margin-bottom: 20px; /* Space below sidebar */
             border-bottom: 1px solid #dee2e6; /* Optional separator */
             z-index: 1;
        }
        .dashboard-content {
            margin-left: 0;
            width: 100%;
             min-height: auto; /* Height based on content */
        }
        footer.footer {
            margin-left: 0;
            width: 100%;
        }
        .stats-card {
             flex-basis: calc(50% - 20px); /* Still allow two per row if space */
        }
         /* Ensure Bootstrap-like columns stack */
        .row > .col-lg-8, .row > .col-lg-4 {
            width: 100%;
            flex: 0 0 100%;
            max-width: 100%;
        }
    }
     @media (max-width: 576px) {
         .stats-card {
             flex-basis: calc(100% - 20px); /* One card per row */
         }
         .dashboard-content h1 {
             font-size: 1.5rem; /* Smaller title */
         }
         .dashboard-table th, .dashboard-table td {
             padding: 10px 8px; /* Less padding */
             font-size: 0.85rem;
         }
          .product-image { width: 40px; height: 40px; }
          .product-info h3 { font-size: 0.9rem; }
          .product-info p { font-size: 0.8rem; }
     }
</style>

<div class="dashboard-wrapper">
    <!-- Sidebar -->
    <aside class="dashboard-sidebar">
        <h2>Dashboard</h2>
        <nav>
             <a href="VendorHome-Page.php" class="nav-link active">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="ProductManagement-page.php" class="nav-link">
                <i class="fas fa-box"></i> Products Management
            </a>
            <a href="OrderManagement-page.php" class="nav-link">
                <i class="fas fa-shopping-cart"></i> Orders Management
            </a>
            <a href="SubscriptionDisplay-page.php" class="nav-link">
                <i class="fas fa-crown"></i> Subscription
            </a>

        </nav>      
    </aside>

    <!-- Main Content -->
    <main class="dashboard-content">
        <h1>Dashboard Overview</h1>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger" role="alert">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="stats-row">
            <!-- Revenue Card -->
            <div class="stats-card revenue">
                 <div class="stats-card-body">
                    <div class="stats-card-header">
                        <div>
                            <h6 class="stats-card-title">Total Revenue (Your Items)</h6>
                            <h3 class="stats-card-value">RM<?php echo number_format($total_revenue, 2); ?></h3>
                        </div>
                         <div class="stats-card-icon-wrapper">
                            <div class="stats-card-icon">
                                <i class="fas fa-dollar-sign"></i>
                            </div>
                        </div>
                    </div>
                    <p class="stats-card-footer <?php echo $revenue_percentage_change >= 0 ? 'text-success' : 'text-danger'; ?>">
                        <i class="fas fa-arrow-<?php echo $revenue_percentage_change >= 0 ? 'up' : 'down'; ?>"></i>
                        <?php echo number_format(abs($revenue_percentage_change), 1); ?>% from last month
                        <span class="text-muted">(Current Share: RM<?php echo number_format($revenue_current_month, 2); ?>)</span>
                    </p>
                </div>
            </div>

            <!-- Products Card -->
            <div class="stats-card products">
                  <div class="stats-card-body">
                    <div class="stats-card-header">
                        <div>
                            <h6 class="stats-card-title">Total Products</h6>
                            <h3 class="stats-card-value"><?php echo $total_products; ?></h3>
                        </div>
                        <div class="stats-card-icon-wrapper">
                             <div class="stats-card-icon">
                                <i class="fas fa-boxes"></i>
                            </div>
                        </div>
                    </div>
                    <p class="stats-card-footer <?php echo $new_products_count > 0 ? 'text-info' : 'text-muted'; ?>">
                        <i class="fas fa-<?php echo $new_products_count > 0 ? 'plus' : 'check'; ?>"></i>
                        <?php echo $new_products_count; ?> new products (last 30 days)
                    </p>
                </div>
            </div>

            <!-- Orders Card -->
            <div class="stats-card orders">
                 <div class="stats-card-body">
                    <div class="stats-card-header">
                        <div>
                            <h6 class="stats-card-title">Total Orders (Incl. Your Items)</h6>
                            <h3 class="stats-card-value"><?php echo $total_orders; ?></h3>
                        </div>
                         <div class="stats-card-icon-wrapper">
                            <div class="stats-card-icon">
                                <i class="fas fa-shopping-cart"></i>
                            </div>
                        </div>
                    </div>
                     <p class="stats-card-footer <?php echo $pending_orders > 0 ? 'text-warning' : 'text-muted'; ?>">
                        <i class="fas fa-<?php echo $pending_orders > 0 ? 'hourglass-half' : 'check-circle'; ?>"></i>
                        <?php echo $pending_orders; ?> pending/processing orders
                    </p>
                </div>
            </div>

            <!-- Rating Card -->
            <div class="stats-card rating">
                 <div class="stats-card-body">
                    <div class="stats-card-header">
                        <div>
                            <h6 class="stats-card-title">Average Rating</h6>
                            <!-- Displays the rating fetched from vendors table -->
                            <h3 class="stats-card-value"><?php echo number_format($average_rating, 1); ?></h3>
                        </div>
                         <div class="stats-card-icon-wrapper">
                            <div class="stats-card-icon">
                                <i class="fas fa-star"></i>
                            </div>
                        </div>
                    </div>
                    <p class="stats-card-footer text-muted">
                        <i class="fas fa-comment-dots"></i>
                         <!-- Displays the count calculated from product_reviews -->
                         Based on <?php echo $review_count; ?> approved reviews
                    </p>
                </div>
            </div>
        </div>

        <!-- Use Bootstrap Grid -->
        <div class="row">
            <!-- Recent Orders -->
            <div class="col-lg-8 mb-4">
                 <div class="dashboard-card">
                    <div class="dashboard-card-header">
                        <h5 class="dashboard-card-title">Recent Orders (Containing Your Items)</h5>
                        <a href="OrderManagement-page.php" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    <div class="dashboard-card-body">
                        <div class="table-responsive">
                            <table class="dashboard-table">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Customer</th>
                                        <th>Total Order Amount</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($recent_orders)): ?>
                                        <?php foreach ($recent_orders as $order):
                                            // Determine badge class based on status
                                            $status_class = 'badge-secondary'; // Default
                                            $status_text = 'Unknown';
                                            if (isset($order['order_status'])) {
                                                $status_text = htmlspecialchars(ucfirst($order['order_status']));
                                                switch (strtolower($order['order_status'])) {
                                                    case 'processing': $status_class = 'badge-processing'; break;
                                                    case 'shipped': $status_class = 'badge-shipped'; break;
                                                    case 'delivered': $status_class = 'badge-delivered'; break;
                                                    case 'pending': $status_class = 'badge-pending'; break;
                                                    case 'canceled': $status_class = 'badge-canceled'; break;
                                                }
                                            }

                                            // Format customer name
                                            $customer_name = trim(htmlspecialchars($order['first_name'] ?? '') . ' ' . htmlspecialchars($order['last_name'] ?? ''));
                                            if (empty($customer_name)) {
                                                $customer_name = 'N/A';
                                            }
                                            ?>
                                            <tr>
                                                <td>#ORD-<?php echo htmlspecialchars($order['order_id']); ?></td>
                                                <td><?php echo $customer_name; ?></td>
                                                <td>RM<?php echo number_format($order['total_amount'] - 5.00, 2); ?></td>
                                                <td><span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span></td>
                                                <td><?php echo date('m/d/Y', strtotime($order['created_at'])); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">No recent orders containing your products found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Best Selling Products -->
            <div class="col-lg-4 mb-4">
                 <div class="dashboard-card">
                    <div class="dashboard-card-header">
                        <h5 class="dashboard-card-title">Best Selling Products</h5>
                         <a href="ProductManagement-page.php?sort=sales" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    <div class="dashboard-card-body">
                        <?php if (!empty($best_selling_products)): ?>
                            <ul class="product-list">
                                <?php foreach ($best_selling_products as $product):
                                    // Handle product image
                                    $image_path = 'images/default_product.png'; // Default image
                                    if (!empty($product['images'])) {
                                        $images = json_decode($product['images'], true);
                                        if (is_array($images) && isset($images[0]) && !empty($images[0])) {
                                            $image_path = $images[0];
                                        }
                                    }
                                    ?>
                                    <li class="product-item">
                                         <img src="<?php echo htmlspecialchars($image_path); ?>"
                                              alt="<?php echo htmlspecialchars($product['name']); ?>"
                                              class="product-image"
                                              loading="lazy"
                                              onerror="this.onerror=null; this.src='images/default_product.png';"> <!-- Fallback -->
                                        <div class="product-info">
                                            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                                            <p>Sold: <?php echo htmlspecialchars($product['total_sold']); ?> <?php echo htmlspecialchars($product['unit']); ?></p>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                             <p class="text-center text-muted">No completed sales data available yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div> <!-- End .row -->

    </main> <!-- End .dashboard-content -->
</div> <!-- End .dashboard-wrapper -->

<?php include 'components/footer-scripts.php'; ?>