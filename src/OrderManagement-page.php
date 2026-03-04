<?php
require_once 'components/includes/PDOconn.php';
// The database connection should be loaded first

// Set up variables that might be needed in header
$statusFilter = isset($_GET['status']) ? $_GET['status'] : 'all';
$searchQuery = '';

// Then include the header
include 'components/header.php';
?>

<style>
/* Dashboard layout */
.dashboard-wrapper {
    display: flex;
    width: 100%;
    margin-top: 10px;
    min-height: calc(100vh - 100px);
}

/* Sidebar styling */
.dashboard-sidebar {
    width: 250px;
    background-color: #3a7563;
    color: white;
    position: fixed;
    top: 100px; /* Position below header */
    left: 0;
    bottom: 0;
    z-index: 100;
}

.dashboard-sidebar h2 {
    padding: 20px 0 15px 20px;
    margin: 0;
    color: white;
}

.dashboard-sidebar .nav-link {
    color: rgba(255, 255, 255, 0.85);
    padding: 10px 20px;
    display: flex;
    align-items: center;
    text-decoration: none;
}

.dashboard-sidebar .nav-link:hover, 
.dashboard-sidebar .nav-link.active {
    background-color: rgba(255, 255, 255, 0.1);
    color: white;
}

.dashboard-sidebar .nav-link i {
    margin-right: 10px;
    width: 20px;
    text-align: center;
}

/* Main content styling */
.dashboard-content {
    margin-left: 250px;
    padding: 20px;
    width: calc(100% - 250px);
    background-color: #f8f9fa;
    min-height: calc(100vh - 100px);
}

/* Order Card Style */
.orders-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.order-card {
    background-color: #fff;
    border: 1px solid #dee2e6;
    border-radius: 4px;
    overflow: hidden;
    position: relative;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    display: flex;
    flex-direction: column;
    height: 450px; /* Fixed height for all cards */
}

.order-header {
    padding: 15px;
    border-bottom: 1px solid #eee;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-shrink: 0; /* Prevent from shrinking */
}

.order-id {
    font-size: 18px;
    font-weight: 600;
}

.order-date {
    font-size: 14px;
    color: #666;
}

.order-badge {
    position: absolute;
    top: 10px;
    right: 10px;
    padding: 6px 12px;
    border-radius: 4px;
    font-size: 14px;
    font-weight: 500;
    color: white;
    z-index: 1;
    text-transform: capitalize;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.badge-pending {
    background-color:rgb(142, 249, 11);
    color: #000;
}

.badge-processing {
    background-color: #17a2b8;
}

.badge-shipped {
    background-color: #28a745;
}

.badge-delivered {
    background-color: #343a40;
}

.badge-ready {
    background-color: #28a745;
}

.badge-not_ready {
    background-color: #ffc107;
    color: #000;
}

.badge-available {
    background-color: #28a745;
}

.badge-cancelled {
    background-color:rgb(230, 71, 87);
}

.order-customer {
    padding: 15px;
    border-bottom: 1px solid #eee;
    flex-shrink: 0; /* Prevent from shrinking */
}

.customer-name {
    font-size: 16px;
    font-weight: 500;
    margin-bottom: 5px;
}

.customer-address {
    font-size: 14px;
    color: #666;
}

.order-items {
    padding: 15px;
    overflow-y: auto; /* Enable vertical scrolling */
    flex-grow: 1; /* Take up remaining space */
}

/* Style for scrollbar (webkit browsers) */
.order-items::-webkit-scrollbar {
    width: 6px;
}

.order-items::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

.order-items::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 10px;
}

.order-items::-webkit-scrollbar-thumb:hover {
    background: #a8a8a8;
}

.order-item {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
    padding-bottom: 10px;
    border-bottom: 1px dashed #eee;
}

.order-item:last-child {
    margin-bottom: 0;
    padding-bottom: 0;
    border-bottom: none;
}

.item-details {
    flex: 1;
    display: flex;
    align-items: center;
}

.item-image {
    width: 50px;
    height: 50px;
    border-radius: 4px;
    margin-right: 10px;
    overflow: hidden;
    background-color: #f8f9fa;
}

.item-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.item-info {
    flex: 1;
}

.item-name {
    font-size: 15px;
    font-weight: 500;
    margin-bottom: 2px;
}

.item-quantity {
    font-size: 14px;
    color: #666;
}

.item-price {
    font-size: 14px;
    font-weight: 600;
    text-align: right;
    min-width: 80px;
}

.order-total {
    padding: 15px;
    border-top: 1px solid #eee;
    display: flex;
    justify-content: space-between;
    font-weight: 600;
    flex-shrink: 0; /* Prevent from shrinking */
}

.order-actions {
    display: flex;
    padding: 15px;
    border-top: 1px solid #eee;
    gap: 10px;
    flex-shrink: 0; /* Prevent from shrinking */
}

.btn-update-status {
    flex: 1;
    padding: 8px 0;
    border-radius: 4px;
    text-align: center;
    cursor: pointer;
    text-decoration: none;
    font-size: 14px;
    background-color: #3a7563;
    color: white;
    border: none;
    font-weight: 500;
}

.btn-update-status:hover {
    background-color: #2c5a4c;
}

.btn-view-details {
    flex: 1;
    padding: 8px 0;
    border-radius: 4px;
    text-align: center;
    text-decoration: none;
    font-size: 14px;
    background-color: white;
    color: #3a7563;
    border: 1px solid #3a7563;
    font-weight: 500;
}

.btn-view-details:hover {
    background-color: #f0f7f4;
}

/* Status filters */
.status-filters {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    overflow-x: auto;
    padding-bottom: 5px;
}

.status-filter {
    padding: 8px 15px;
    border-radius: 20px;
    font-size: 14px;
    cursor: pointer;
    white-space: nowrap;
    background-color: #f0f0f0;
}

.status-filter.active {
    background-color: #3a7563;
    color: white;
}

/* Empty state */
.empty-state {
    text-align: center;
    padding: 40px 20px;
    background-color: #fff;
    border-radius: 4px;
    border: 1px solid #dee2e6;
    margin-top: 20px;
}

/* Alert messages */
.alert {
    padding: 12px 15px;
    margin-bottom: 20px;
    border: 1px solid transparent;
    border-radius: 4px;
}

.alert-success {
    color: #0f5132;
    background-color: #d1e7dd;
    border-color: #badbcc;
}

.alert-danger {
    color: #842029;
    background-color: #f8d7da;
    border-color: #f5c2c7;
}

/* Page title and header */
.page-title {
    font-size: 32px;
    font-weight: 600;
    color: #333;
    margin-bottom: 30px;
    margin-top: 10px;
}

/* Status update modal */
.status-modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    z-index: 1000;
    align-items: center;
    justify-content: center;
}

.status-modal-content {
    background-color: white;
    padding: 25px;
    border-radius: 8px;
    width: 100%;
    max-width: 400px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
}

.status-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.status-modal-title {
    font-size: 20px;
    font-weight: 600;
}

.status-modal-close {
    font-size: 22px;
    background: none;
    border: none;
    cursor: pointer;
    color: #666;
}

.status-option {
    display: block;
    width: 100%;
    padding: 10px;
    margin-bottom: 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
    cursor: pointer;
    text-align: left;
    background-color: white;
    transition: all 0.2s;
}

.status-option:hover {
    background-color: #f5f5f5;
    border-color: #ccc;
}

.status-option.ready {
    border-left: 4px solid #28a745;
}

.status-option.not-ready {
    border-left: 4px solid #ffc107;
}

.status-option.disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

/* Ready/Not Ready status badges */
.status-ready {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.status-not_ready {
    background-color: #fff3cd;
    color: #856404;
    border: 1px solid #ffeeba;
}

/* Footer adjustments */
footer.footer {
    margin-left: 250px; /* Match sidebar width */
    width: calc(100% - 250px);
    background-color: white;
    box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
    padding: 15px 20px;
    z-index: 95;
    position: relative;
}

/* Responsive styles */
@media (max-width: 992px) {
    .dashboard-sidebar {
        width: 200px;
    }
    .dashboard-content {
        margin-left: 200px;
        width: calc(100% - 200px);
    }
    footer.footer {
        margin-left: 200px;
        width: calc(100% - 200px);
    }
    .order-card {
        height: 430px;
    }
}

@media (max-width: 768px) {
    .dashboard-wrapper {
        flex-direction: column;
    }
    .dashboard-sidebar {
        width: 100%;
        position: relative;
        top: 0;
        min-height: auto;
    }
    .dashboard-content {
        margin-left: 0;
        width: 100%;
    }
    footer.footer {
        margin-left: 0;
        width: 100%;
    }
    .orders-grid {
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    }
    .order-card {
        height: 400px;
    }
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
            <a href="ProductManagement-page.php" class="nav-link">
                <i class="fas fa-box"></i> Product Management
            </a>
            <a href="OrderManagement-page.php" class="nav-link active">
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
        if(isset($_SESSION['order_success'])) {
            echo '<div class="alert alert-success">' . $_SESSION['order_success'] . '</div>';
            unset($_SESSION['order_success']);
        }
        
        if(isset($_SESSION['order_error'])) {
            echo '<div class="alert alert-danger">' . $_SESSION['order_error'] . '</div>';
            unset($_SESSION['order_error']);
        }
        ?>
        
        <div class="page-title">Order Management</div>
        
        <!-- Status filters -->
        <div class="status-filters">
            <a href="OrderManagement-page.php" class="status-filter <?php echo $statusFilter == 'all' ? 'active' : ''; ?>">
                All Orders
            </a>
            <a href="OrderManagement-page.php?status=pending" class="status-filter <?php echo $statusFilter == 'pending' ? 'active' : ''; ?>">
                Pending
            </a>
            <a href="OrderManagement-page.php?status=processing" class="status-filter <?php echo $statusFilter == 'processing' ? 'active' : ''; ?>">
                Processing
            </a>
            <a href="OrderManagement-page.php?status=shipped" class="status-filter <?php echo $statusFilter == 'shipped' ? 'active' : ''; ?>">
                Shipped
            </a>
            <a href="OrderManagement-page.php?status=delivered" class="status-filter <?php echo $statusFilter == 'delivered' ? 'active' : ''; ?>">
                Delivered
            </a>
        </div>
        
        <!-- Orders Grid -->
        <div class="orders-grid">
            <?php
            // Get vendor ID from session
            $user_id = $_SESSION['user_id'] ?? 0; // Get logged in user ID
            
            // Find vendor_id from the vendors table based on user_id
            $vendorQuery = "SELECT vendor_id FROM vendors WHERE user_id = ?";
            $vendorStmt = $pdo->prepare($vendorQuery);
            $vendorStmt->bindParam(1, $user_id, PDO::PARAM_INT);
            $vendorStmt->execute();
            
            if ($vendorStmt->rowCount() > 0) {
                $vendorRow = $vendorStmt->fetch(PDO::FETCH_ASSOC);
                $vendor_id = $vendorRow['vendor_id'];
                
                // Build the query to get all orders that contain products from this vendor
                $orderQuery = "
                    SELECT 
                        o.order_id, 
                        o.user_id as customer_id, 
                        o.created_at, 
                        o.order_status as order_status,
                        o.total_amount,
                        u.username as customer_name,
                        a.street_address, 
                        a.city, 
                        a.state, 
                        a.postal_code,
                        a.recipient_name,
                        a.phone_number,
                        a.country
                    FROM 
                        orders o
                    JOIN 
                        order_items oi ON o.order_id = oi.order_id
                    JOIN 
                        products p ON oi.product_id = p.product_id
                    JOIN 
                        users u ON o.user_id = u.user_id
                    LEFT JOIN 
                        addresses a ON o.shipping_address_id = a.address_id
                    WHERE 
                        p.vendor_id = ?";
                
                // Add status filter if specified and it's not a direct item status
                if ($statusFilter != 'all' && $statusFilter != 'ready' && $statusFilter != 'not_ready') {
                    $orderQuery .= " AND o.order_status = ?";
                } 
                // If filtering by ready/not_ready (which are item statuses, not order statuses)
                else if ($statusFilter == 'ready' || $statusFilter == 'not_ready') {
                    $orderQuery .= " AND oi.status = ?";
                }
                
                $orderQuery .= " GROUP BY o.order_id ORDER BY o.created_at DESC";
                
                try {
                    // Prepare and bind parameters
                    $orderStmt = $pdo->prepare($orderQuery);
                    
                    if ($statusFilter != 'all') {
                        // Bind both parameters
                        $orderStmt->bindParam(1, $vendor_id, PDO::PARAM_INT);
                        $orderStmt->bindParam(2, $statusFilter, PDO::PARAM_STR);
                    } else {
                        // Only bind vendor_id parameter
                        $orderStmt->bindParam(1, $vendor_id, PDO::PARAM_INT);
                    }
                    
                    $orderStmt->execute();
                    
                    // Check if there are orders
                    if ($orderStmt->rowCount() > 0) {
                        // Output data of each order
                        while($orderRow = $orderStmt->fetch(PDO::FETCH_ASSOC)) {
                            $order_id = $orderRow['order_id'];
                            
                            // Get order items for this vendor
                            $itemsQuery = "
                                SELECT 
                                    oi.order_item_id,
                                    oi.product_id,
                                    oi.quantity,
                                    oi.price_at_purchase,
                                    oi.status as item_status,
                                    p.name as product_name,
                                    p.unit,
                                    p.images,
                                    pc.name as category_name
                                FROM 
                                    order_items oi
                                JOIN 
                                    products p ON oi.product_id = p.product_id
                                LEFT JOIN
                                    product_categories pc ON p.category_id = pc.category_id
                                WHERE 
                                    oi.order_id = ? AND p.vendor_id = ?";
                                    
                            $itemsStmt = $pdo->prepare($itemsQuery);
                            $itemsStmt->bindParam(1, $order_id, PDO::PARAM_INT);
                            $itemsStmt->bindParam(2, $vendor_id, PDO::PARAM_INT);
                            $itemsStmt->execute();
                            
                            // Calculate total for this vendor's items
                            $vendorTotal = 0;
                            $itemsHtml = '';
                            
                            while($itemRow = $itemsStmt->fetch(PDO::FETCH_ASSOC)) {
                                $itemPrice = $itemRow['price_at_purchase'] * $itemRow['quantity'];
                                $vendorTotal += $itemPrice;
                                
                                // Get product image
                                $productImage = "pictures/product/fruit/67fdf6bd34f14_skeleton.jpg"; // Default fallback
                                
                                // Process image path
                                if (!empty($itemRow['images'])) {
                                    // Try to parse images field as JSON
                                    $imagesArray = json_decode($itemRow['images'], true);
                                    
                                    // If not valid JSON, try handling as comma-separated string
                                    if ($imagesArray === null) {
                                        $imagesArray = explode(',', $itemRow['images']);
                                    }
                                    
                                    // If we have any images, use the first one
                                    if (is_array($imagesArray) && !empty($imagesArray)) {
                                        $imagePath = trim($imagesArray[0]);
                                        
                                        // Check if file exists
                                        if (file_exists($imagePath)) {
                                            $productImage = $imagePath;
                                        } 
                                        // If path doesn't include category, try to build it
                                        else if (isset($itemRow['category_name']) && !empty($itemRow['category_name'])) {
                                            $categoryFolder = strtolower($itemRow['category_name']);
                                            // Replace special characters
                                            $categoryFolder = str_replace(' ', '', $categoryFolder);
                                            $categoryFolder = str_replace('&', '', $categoryFolder);
                                            
                                            // Extract filename
                                            $filename = basename($imagePath);
                                            $newPath = "pictures/product/{$categoryFolder}/{$filename}";
                                            
                                            if (file_exists($newPath)) {
                                                $productImage = $newPath;
                                            }
                                        }
                                    }
                                }
                                
                                // Display item status as Ready/Not Ready
                                $itemStatusText = 'Not Ready';
                                $itemStatusClass = 'status-not_ready';
                                
                                if ($itemRow['item_status'] === 'ready') {
                                    $itemStatusText = 'Ready';
                                    $itemStatusClass = 'status-ready';
                                }
                                
                                $itemsHtml .= '
                                <div class="order-item">
                                    <div class="item-details">
                                        <div class="item-image">
                                            <img src="' . htmlspecialchars($productImage) . '" alt="' . htmlspecialchars($itemRow['product_name']) . '">
                                        </div>
                                        <div class="item-info">
                                            <div class="item-name">' . htmlspecialchars($itemRow['product_name']) . '</div>
                                            <div class="item-quantity">' . htmlspecialchars($itemRow['quantity']) . ' x ' . htmlspecialchars($itemRow['unit']) . '</div>
                                        </div>
                                    </div>
                                    <div class="item-price">
                                        <span class="status-badge ' . $itemStatusClass . '">' . $itemStatusText . '</span>
                                        RM' . number_format($itemPrice, 2) . '
                                    </div>
                                </div>';
                            }
                            
                            // Determine status badge for the order
                            $statusText = ucfirst($orderRow['order_status']);
                            $badgeClass = "badge-pending";
                            
                            switch ($orderRow['order_status']) {
                                case 'pending':
                                    $badgeClass = "badge-pending";
                                    break;
                                case 'processing':
                                    $badgeClass = "badge-processing";
                                    break;
                                case 'shipped':
                                    $badgeClass = "badge-shipped";
                                    break;
                                case 'delivered':
                                    $badgeClass = "badge-delivered";
                                    break;
                                case 'available':
                                    $badgeClass = "badge-available";
                                    break;
                                case 'cancelled':
                                    $badgeClass = "badge-cancelled";
                                    break;
                            }
                            
                            // Format date
                            $orderDate = date('M d, Y', strtotime($orderRow['created_at']));
                            
                            echo '
                            <div class="order-card">
                                <div class="order-badge ' . $badgeClass . '">' . $statusText . '</div>
                                <div class="order-header">
                                    <div class="order-id">Order #' . $order_id . '</div>
                                </div>
                                <div class="order-customer">
                                    <div class="customer-name">' . htmlspecialchars($orderRow['recipient_name'] ?? $orderRow['customer_name']) . '</div>';
                                    
                                    // Only display address if there's actual content
                                    $address = '';
                                    if (!empty($orderRow['street_address'])) {
                                        $address .= htmlspecialchars($orderRow['street_address']);
                                        
                                        if (!empty($orderRow['city'])) {
                                            $address .= ', ' . htmlspecialchars($orderRow['city']);
                                        }
                                        
                                        if (!empty($orderRow['state'])) {
                                            $address .= ', ' . htmlspecialchars($orderRow['state']);
                                        }
                                        
                                        if (!empty($orderRow['postal_code'])) {
                                            $address .= ' ' . htmlspecialchars($orderRow['postal_code']);
                                        }
                                        
                                        if (!empty($orderRow['country'])) {
                                            $address .= ', ' . htmlspecialchars($orderRow['country']);
                                        }
                                    }
                                    
                                    if (!empty($address)) {
                                        echo '<div class="customer-address">' . $address . '</div>';
                                    }
                                    
                                    echo '</div>
                                <div class="order-items">
                                    ' . $itemsHtml . '
                                </div>
                                <div class="order-total">
                                    <span>Vendor Total:</span>
                                    <span>RM' . number_format($vendorTotal, 2) . '</span>
                                </div>
                                <div class="order-actions">
                                    <button class="btn-update-status" onclick="openStatusModal(' . $order_id . ')">Update Status</button>
                                    <a href="order_details-page.php?order_id=' . $order_id . '" class="btn-view-details">View Details</a>
                                </div>
                            </div>';
                        }
                    } else {
                        // No orders found
                        echo '
                        <div class="empty-state" style="grid-column: 1 / -1;">
                            <i class="fas fa-shopping-cart fa-3x mb-3"></i>
                            <h4>No Orders Found</h4>
                            <p>You don\'t have any ' . ($statusFilter != 'all' ? $statusFilter : '') . ' orders yet.</p>
                        </div>';
                    }
                } catch (PDOException $e) {
                    // Display error message for debugging
                    echo '<div class="alert alert-danger">SQL Error: ' . $e->getMessage() . '</div>';
                    echo '<div class="empty-state" style="grid-column: 1 / -1;">
                            <i class="fas fa-exclamation-triangle fa-3x mb-3"></i>
                            <h4>Database Error</h4>
                            <p>Unable to retrieve orders. Please contact the administrator.</p>
                        </div>';
                }
            } else {
                // Vendor not found
                echo '
                <div class="empty-state" style="grid-column: 1 / -1;">
                    <i class="fas fa-exclamation-circle fa-3x mb-3"></i>
                    <h4>Vendor Account Not Found</h4>
                    <p>There appears to be an issue with your vendor account. Please contact support.</p>
                </div>';
            }
            ?>
        </div>
    </div>
</div>

<!-- Status Update Modal -->
<div id="statusModal" class="status-modal">
    <div class="status-modal-content">
        <div class="status-modal-header">
            <div class="status-modal-title">Update Order Status</div>
            <button class="status-modal-close" onclick="closeStatusModal()">&times;</button>
        </div>
        <div id="statusOptions">
            <button class="status-option" onclick="updateOrderStatus('processing')">
                <i class="fas fa-cog"></i> Processing
            </button>
            <button class="status-option" onclick="checkAndUpdateOrderStatus('shipped')">
                <i class="fas fa-truck"></i> Shipped (All items must be Ready)
            </button>
            <button class="status-option" onclick="updateOrderStatus('canceled')">
                <i class="fas fa-times-circle"></i> Cancel order
            </button>
        </div>
    </div>
</div>

<script>
    let currentOrderId = null;
    let currentItemId = null;

    // Function to open status modal
    function openStatusModal(orderId) {
        currentOrderId = orderId;
        document.getElementById('statusModal').style.display = 'flex';
    }

     // Function to close status modal
     function closeStatusModal() {
        document.getElementById('statusModal').style.display = 'none';
    }

    // Function to update order item status
    function updateItemStatus(status) {
        if (currentOrderId) {
            // Create a request to update the status
            fetch('components/includes/update_order_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `order_id=${currentOrderId}&status=${status}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Show success notification before reloading
                    AgriMarketNotification.show('Status updated successfully', 'success', 1000);
                    // Give notification time to display before refreshing
                    setTimeout(() => {
                        location.reload();
                    }, 1200);
                } else {
                    // Replace alert with custom notification
                    AgriMarketNotification.show('Error updating status: ' + data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                // Replace alert with custom notification
                AgriMarketNotification.show('An error occurred while updating the status. Please try again.', 'error');
            });
        }
        closeStatusModal();
    }

    // Function to update order status
    function updateOrderStatus(status) {
        if (currentOrderId) {
            // Create a request to update the status
            fetch('components/includes/update_order_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `order_id=${currentOrderId}&status=${status}&update_type=order_status`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Show success notification before reloading
                    AgriMarketNotification.show('Order status updated successfully', 'success', 1000);
                    // Give notification time to display before refreshing
                    setTimeout(() => {
                        location.reload();
                    }, 1200);
                } else {
                    // Replace alert with custom notification
                    AgriMarketNotification.show('Error updating status: ' + data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                // Replace alert with custom notification
                AgriMarketNotification.show('An error occurred while updating the status. Please try again.', 'error');
            });
        }
        closeStatusModal();
    }

    function checkAndUpdateOrderStatus(status) {
        if (status === 'shipped') {
            // First check if all items are ready
            fetch('components/includes/check_order_items_ready.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `order_id=${currentOrderId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.all_ready) {
                    // If all items are ready, proceed with status update
                    updateOrderStatus('shipped');
                } else {
                    // If not all items are ready, show notification
                    AgriMarketNotification.show('All items must be marked as "Ready" before shipping', 'warning');
                    closeStatusModal();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                AgriMarketNotification.show('An error occurred while checking item status. Some items might not be ready.', 'error');
                closeStatusModal();
            });
        } else {
            // For other statuses, proceed normally
            updateOrderStatus(status);
        }
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('statusModal');
        if (event.target === modal) {
            closeStatusModal();
        }
    }
</script>


<?php 
include 'components/popupmessage.php';
include 'components/footer-scripts.php'; 
?>