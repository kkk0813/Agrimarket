<?php
require_once 'components/includes/PDOconn.php';
// The database connection should be loaded first

// Include the header
include 'components/header.php';

// Check if order_id is provided
if (!isset($_GET['order_id'])) {
    // Redirect back to orders page if no order ID
    header('Location: OrderManagement-page.php');
    exit;
}

$order_id = intval($_GET['order_id']);

// Get vendor ID from session
$user_id = $_SESSION['user_id'] ?? 0; // Get logged in user ID

// Find vendor_id from the vendors table based on user_id
$vendorQuery = "SELECT vendor_id FROM vendors WHERE user_id = ?";
$vendorStmt = $pdo->prepare($vendorQuery);

if (!$vendorStmt) {
    $_SESSION['order_error'] = "Database error: Unable to prepare statement";
    header('Location: OrderManagement-page.php');
    exit;
}

$vendorStmt->bindParam(1, $user_id, PDO::PARAM_INT);
$vendorStmt->execute();

if ($vendorStmt->rowCount() > 0) {
    $vendorRow = $vendorStmt->fetch(PDO::FETCH_ASSOC);
    $vendor_id = $vendorRow['vendor_id'];
    
    // Check if this vendor has any items in this order before getting order details
    $checkVendorItemsQuery = "
        SELECT 
            COUNT(*) as item_count
        FROM 
            order_items oi
        JOIN 
            products p ON oi.product_id = p.product_id
        WHERE 
            oi.order_id = ? AND p.vendor_id = ?";
            
    $checkStmt = $pdo->prepare($checkVendorItemsQuery);
    
    if (!$checkStmt) {
        $_SESSION['order_error'] = "Database error: Unable to prepare statement";
        header('Location: OrderManagement-page.php');
        exit;
    }
    
    $checkStmt->bindParam(1, $order_id, PDO::PARAM_INT);
    $checkStmt->bindParam(2, $vendor_id, PDO::PARAM_INT);
    $checkStmt->execute();
    $checkRow = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    // If no items from this vendor in the order, redirect
    if ($checkRow['item_count'] == 0) {
        $_SESSION['order_error'] = "You don't have any products in this order.";
        header('Location: OrderManagement-page.php');
        exit;
    }
    
    // Get order details
    $orderQuery = "
        SELECT 
            o.*,
            u.username,
            u.email,
            up.first_name,
            up.last_name,
            up.phone_number AS user_phone,
            a.recipient_name,
            a.street_address,
            a.city,
            a.state,
            a.postal_code,
            a.country,
            a.phone_number AS shipping_phone,
            a.address_type,
            o.special_instructions,
            o.shipping_address_id
        FROM 
            orders o
        JOIN 
            users u ON o.user_id = u.user_id
        LEFT JOIN 
            user_profiles up ON u.user_id = up.user_id
        LEFT JOIN 
            addresses a ON o.shipping_address_id = a.address_id
        WHERE 
            o.order_id = ?";
    
    $orderStmt = $pdo->prepare($orderQuery);
    
    if (!$orderStmt) {
        $_SESSION['order_error'] = "Database error: Unable to prepare statement";
        header('Location: OrderManagement-page.php');
        exit;
    }
    
    $orderStmt->bindParam(1, $order_id, PDO::PARAM_INT);
    $orderStmt->execute();
    
    if ($orderStmt->rowCount() > 0) {
        $orderDetails = $orderStmt->fetch(PDO::FETCH_ASSOC);
        
        // Check if shipping address ID is null or 0
        $hasShippingAddress = !empty($orderDetails['shipping_address_id']);
        
        // Flag to check if order is delivered
        $isOrderDeliveredOrCanceled = ($orderDetails['order_status'] === 'delivered' || $orderDetails['order_status'] === 'canceled');
        
        // Get payment information
        $paymentQuery = "
            SELECT 
                payment_method,
                transaction_id,
                amount,
                status,
                payment_date
            FROM 
                payments
            WHERE 
                order_id = ?
            ORDER BY
                payment_date DESC
            LIMIT 1";
        
        try {
            $paymentStmt = $pdo->prepare($paymentQuery);
            $paymentStmt->bindParam(1, $order_id, PDO::PARAM_INT);
            $paymentStmt->execute();
            $paymentDetails = $paymentStmt->rowCount() > 0 ? $paymentStmt->fetch(PDO::FETCH_ASSOC) : null;
        } catch (PDOException $e) {
            // Just continue if payments table doesn't exist or has an error
            // since this is not critical for page display
            $paymentDetails = null;
        }
        
    } else {
        // Order not found
        $_SESSION['order_error'] = "Order not found.";
        header('Location: OrderManagement-page.php');
        exit;
    }
} else {
    // Vendor not found
    $_SESSION['order_error'] = "Vendor account not found.";
    header('Location: OrderManagement-page.php');
    exit;
}
?>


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
            <a href="#" class="nav-link">
                <i class="fas fa-crown"></i> Subscription
            </a>
        </nav>
    </div>

    <!-- Main Content Area -->
    <div class="dashboard-content">
        <div class="page-header">
            <div class="page-title">Order #<?php echo $order_id; ?> Details</div>
            <?php 
            // Check if we came from archive page
            $referer = $_SERVER['HTTP_REFERER'] ?? '';
            $backLink = (strpos($referer, 'ArchiveOrder.php') !== false) ? 'ArchiveOrder.php' : 'OrderManagement-page.php';
            ?>
            <a href="<?php echo $backLink; ?>" class="back-button">
                <i class="fas fa-arrow-left"></i> Back to <?php echo (strpos($referer, 'ArchiveOrder.php') !== false) ? 'Archive Orders' : 'Orders'; ?>
            </a>
        </div>
        
        <?php if (isset($orderDetails)): ?>
        <!-- Order Details Container -->
        <div class="order-details-container">
            <!-- Order Summary -->
            <div class="order-summary-card">
                <h2 class="card-title">Order Summary</h2>
                <div class="info-group">
                    <div class="info-label">Order Number</div>
                    <div class="info-value">#<?php echo $order_id; ?></div>
                </div>
                <div class="info-group">
                    <div class="info-label">Order Date</div>
                    <div class="info-value"><?php echo date('F j, Y, g:i a', strtotime($orderDetails['created_at'])); ?></div>
                </div>
                <div class="info-group">
                    <div class="info-label">Order Status</div>
                    <div class="info-value">
                        <span class="status-badge status-<?php echo strtolower($orderDetails['order_status']); ?>">
                            <?php echo ucfirst($orderDetails['order_status']); ?>
                        </span>
                    </div>
                </div>
                <div class="info-group">
                    <div class="info-label">Last Updated</div>
                    <div class="info-value"><?php echo date('F j, Y, g:i a', strtotime($orderDetails['updated_at'])); ?></div>
                </div>
            </div>
            
            <!-- Customer Information -->
            <div class="customer-info-card">
                <h2 class="card-title">Customer Information</h2>
                <div class="info-group">
                    <div class="info-label">Customer Name</div>
                    <div class="info-value">
                        <?php 
                        if (!empty($orderDetails['first_name']) || !empty($orderDetails['last_name'])) {
                            echo htmlspecialchars($orderDetails['first_name'] . ' ' . $orderDetails['last_name']);
                        } else {
                            echo htmlspecialchars($orderDetails['username']);
                        }
                        ?>
                    </div>
                </div>
                <div class="info-group">
                    <div class="info-label">Email Address</div>
                    <div class="info-value"><?php echo htmlspecialchars($orderDetails['email']); ?></div>
                </div>
                <div class="info-group">
                    <div class="info-label">Phone Number</div>
                    <div class="info-value">
                        <?php 
                        echo !empty($orderDetails['user_phone']) 
                            ? htmlspecialchars($orderDetails['user_phone']) 
                            : 'Not provided';
                        ?>
                    </div>
                </div>
                <div class="info-group">
                    <div class="info-label">Account ID</div>
                    <div class="info-value">#<?php echo $orderDetails['user_id']; ?></div>
                </div>
            </div>
            
            <!-- Shipping Information -->
            <div class="shipping-info-card">
                <h2 class="card-title">Shipping Information</h2>
                <div class="info-group">
                    <div class="info-label">Recipient Name</div>
                    <div class="info-value">
                        <?php 
                        echo !empty($orderDetails['recipient_name']) 
                            ? htmlspecialchars($orderDetails['recipient_name']) 
                            : htmlspecialchars($orderDetails['first_name'] . ' ' . $orderDetails['last_name']);
                        ?>
                    </div>
                </div>
                <div class="info-group">
                    <div class="info-label">Phone Number</div>
                    <div class="info-value">
                        <?php 
                        echo !empty($orderDetails['shipping_phone']) 
                            ? htmlspecialchars($orderDetails['shipping_phone']) 
                            : htmlspecialchars($orderDetails['user_phone'] ?? 'Not provided');
                        ?>
                    </div>
                </div>
                <div class="info-group">
                    <div class="info-label">Address</div>
                    <div class="info-value">
                        <?php 
                        // Check if there's a shipping address ID first
                        if (!empty($orderDetails['shipping_address_id']) && 
                           (!empty($orderDetails['street_address']) || 
                            !empty($orderDetails['city']) || 
                            !empty($orderDetails['state']) || 
                            !empty($orderDetails['postal_code']))) {
                            
                            $addressParts = [];
                            
                            if (!empty($orderDetails['street_address'])) {
                                $addressParts[] = htmlspecialchars($orderDetails['street_address']);
                            }
                            
                            if (!empty($orderDetails['city'])) {
                                $addressParts[] = htmlspecialchars($orderDetails['city']);
                            }
                            
                            if (!empty($orderDetails['state'])) {
                                $addressParts[] = htmlspecialchars($orderDetails['state']);
                            }
                            
                            if (!empty($orderDetails['postal_code'])) {
                                $addressParts[] = htmlspecialchars($orderDetails['postal_code']);
                            }
                            
                            if (!empty($orderDetails['country'])) {
                                $addressParts[] = htmlspecialchars($orderDetails['country']);
                            }
                            
                            echo implode(', ', $addressParts);
                        } else {
                            echo 'No shipping address provided';
                        }
                        ?>
                    </div>
                </div>
                <div class="info-group">
                    <div class="info-label">Special Instructions</div>
                    <div class="info-value">
                        <?php 
                        echo !empty($orderDetails['special_instructions']) 
                            ? htmlspecialchars($orderDetails['special_instructions']) 
                            : 'No special instructions provided';
                        ?>
                    </div>
                </div>


                <?php
                // Query to fetch order items with their product details for a specific order
                $orderItemsQuery = "
                    SELECT oi.order_item_id, oi.item_special_instructions, oi.quantity, 
                           p.name AS product_name, p.base_price
                    FROM order_items oi
                    JOIN products p ON oi.product_id = p.product_id
                    WHERE oi.order_id = ?";
                
                $itemsStmt = $pdo->prepare($orderItemsQuery);
                $itemsStmt->bindParam(1, $order_id, PDO::PARAM_INT);
                $itemsStmt->execute();

                // Check if there are order items
                if ($itemsStmt->rowCount() > 0) {
                    echo "<div class='order-items-container'>";
                    echo "<h3>Order Items</h3>";
                    
                    // Loop through each order item
                    while ($item = $itemsStmt->fetch(PDO::FETCH_ASSOC)) {
                        echo "<div class='item-details'>";
                        
                        // Display product name and quantity
                        echo "<div class='item-header'>";
                        echo "<span class='item-name'>" . htmlspecialchars($item['product_name']) . "</span>";
                        echo "<span class='item-quantity'>x" . $item['quantity'] . "</span>";
                        echo "</div>";
                        
                        // Display special instructions for this item
                        echo "<div class='info-group'>";
                        echo "<div class='info-label'>Item Special Instructions</div>";
                        echo "<div class='info-value'>";
                        
                        // Check if special instructions exist and are not empty
                        if (!empty($item['item_special_instructions'])) {
                            // Display instructions, converting newlines to <br> and escaping HTML
                            echo nl2br(htmlspecialchars($item['item_special_instructions'], ENT_QUOTES, 'UTF-8'));
                        } else {
                            // Display a default message if no instructions
                            echo "<i>No special instructions for this item.</i>";
                        }
                        
                        echo "</div>"; // Close info-value
                        echo "</div>"; // Close info-group
                        echo "</div>"; // Close item-details
                    }
                    
                    echo "</div>"; // Close order-items-container
                } else {
                    // No items found for this order
                    echo "<p>No items found for this order.</p>";
                }
                ?>
            </div>
            
            <!-- Payment Information -->
            <div class="payment-info-card">
                <h2 class="card-title">Payment Information</h2>
                <div class="info-group">
                    <div class="info-label">Payment Method</div>
                    <div class="info-value">
                        <?php 
                        echo !empty($orderDetails['payment_method']) 
                            ? htmlspecialchars(ucfirst($orderDetails['payment_method'])) 
                            : (!empty($paymentDetails['payment_method']) ? htmlspecialchars(ucfirst($paymentDetails['payment_method'])) : 'Not specified');
                        ?>
                    </div>
                </div>
                <?php if (!empty($paymentDetails)): ?>
                <div class="info-group">
                    <div class="info-label">Transaction ID</div>
                    <div class="info-value">
                        <?php echo !empty($paymentDetails['transaction_id']) ? htmlspecialchars($paymentDetails['transaction_id']) : 'Not available'; ?>
                    </div>
                </div>
                <div class="info-group">
                    <div class="info-label">Payment Date</div>
                    <div class="info-value">
                        <?php echo !empty($paymentDetails['payment_date']) ? date('F j, Y, g:i a', strtotime($paymentDetails['payment_date'])) : 'Not available'; ?>
                    </div>
                </div>
                <div class="info-group">
                    <div class="info-label">Payment Status</div>
                    <div class="info-value">
                        <span class="status-badge status-<?php echo strtolower($paymentDetails['status']); ?>">
                            <?php echo ucfirst($paymentDetails['status']); ?>
                        </span>
                    </div>
                </div>
                <?php else: ?>
                <div class="info-group">
                    <div class="info-label">Payment Status</div>
                    <div class="info-value">
                        <span class="status-badge status-<?php echo strtolower($orderDetails['payment_status']); ?>">
                            <?php echo ucfirst($orderDetails['payment_status']); ?>
                        </span>
                    </div>
                </div>
                <?php endif; ?>
                <div class="info-group">
                    <div class="info-label">Total Order Amount</div>
                    <div class="info-value">RM<?php echo number_format($orderDetails['total_amount'], 2); ?></div>
                </div>
            </div>
            
            <!-- Order Items -->
            <div class="order-items-card">
                <h2 class="card-title">Order Items</h2>
                <?php if ($isOrderDeliveredOrCanceled): ?>
                    <div class="order-status-notice">
                        <i class="fas fa-info-circle"></i> 
                        <?php if ($orderDetails['order_status'] === 'delivered'): ?>
                            This order has been delivered. Item status cannot be updated.
                        <?php else: ?>
                            This order has been canceled. Item status cannot be updated.
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <table class="order-items-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Total</th>
                            <th>Item Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Get the vendor's items in this order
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
                                
                        try {
                            $itemsStmt = $pdo->prepare($itemsQuery);
                            $itemsStmt->bindParam(1, $order_id, PDO::PARAM_INT);
                            $itemsStmt->bindParam(2, $vendor_id, PDO::PARAM_INT);
                            $itemsStmt->execute();
                            
                            $vendorTotal = 0;
                            
                            while ($item = $itemsStmt->fetch(PDO::FETCH_ASSOC)):
                                $itemTotal = $item['price_at_purchase'] * $item['quantity'];
                                $vendorTotal += $itemTotal;
                                
                                // Process the images field - handle both JSON and comma-separated formats
                                $productImage = 'pictures/product/fruit/67fdf6bd34f14_skeleton.jpg'; // Default fallback
                                
                                if (!empty($item['images'])) {
                                    // Try to parse as JSON first
                                    $imagesArray = json_decode($item['images'], true);
                                    
                                    // If not valid JSON, try handling as comma-separated string
                                    if ($imagesArray === null) {
                                        $imagesArray = explode(',', $item['images']);
                                    }
                                    
                                    // If we have any images, use the first one
                                    if (is_array($imagesArray) && !empty($imagesArray)) {
                                        $imagePath = trim($imagesArray[0]);
                                        
                                        // Check if file exists
                                        if (file_exists($imagePath)) {
                                            $productImage = $imagePath;
                                        } 
                                        // If path doesn't include category, try to build it
                                        else if (isset($item['category_name']) && !empty($item['category_name'])) {
                                            $categoryFolder = strtolower($item['category_name']);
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
                                
                                // Use the order status from the orders table instead of the item status
                                $statusText = ucfirst($orderDetails['order_status']);
                                $statusClass = 'status-' . strtolower($orderDetails['order_status']);
                            ?>
                            <tr>
                                <td>
                                    <div class="product-cell">
                                        <div class="product-image">
                                            <img src="<?php echo htmlspecialchars($productImage); ?>" alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                                        </div>
                                        <div class="product-info">
                                            <div class="product-name"><?php echo htmlspecialchars($item['product_name']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>RM<?php echo number_format($item['price_at_purchase'], 2); ?></td>
                                <td><?php echo $item['quantity'] . ' x ' . htmlspecialchars($item['unit']); ?></td>
                                <td>RM<?php echo number_format($itemTotal, 2); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $item['item_status']; ?>">
                                        <?php echo ucfirst($item['item_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="item-actions">
                                        <?php if (!$isOrderDeliveredOrCanceled): ?>
                                            <form class="status-update-form">
                                                <input type="hidden" name="order_id" value="<?php echo $order_id; ?>">
                                                <input type="hidden" name="item_id" value="<?php echo $item['order_item_id']; ?>">
                                                <select class="status-select" name="status">
                                                    <option value="not_ready" <?php echo $item['item_status'] == 'not_ready' ? 'selected' : ''; ?>>Not Ready</option>
                                                    <option value="ready" <?php echo $item['item_status'] == 'ready' ? 'selected' : ''; ?>>Ready</option>
                                                </select>
                                                <button type="button" class="update-btn" onclick="updateItemStatus(<?php echo $order_id; ?>, <?php echo $item['order_item_id']; ?>)">Update</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="status-locked">
                                                <i class="fas fa-lock"></i> Status locked
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php 
                            endwhile;
                            
                            // Vendor Total Row
                            echo '
                            <tr class="order-total-row">
                                <td colspan="3" style="text-align: right;">Vendor Total:</td>
                                <td>RM' . number_format($vendorTotal, 2) . '</td>
                                <td colspan="2"></td>
                            </tr>';
                        } catch (PDOException $e) {
                            echo '<tr><td colspan="6">Error loading order items: ' . $e->getMessage() . '</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-exclamation-circle fa-3x mb-3"></i>
            <h4>Order Not Found</h4>
            <p>This order does not exist or you don't have permission to view it.</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Function to update an order item status
function updateItemStatus(orderId, itemId) {
    const statusElement = event.target.closest('.item-actions').querySelector('.status-select');
    const status = statusElement.value;
    
    if (!status) {
        // Replace alert with custom notification
        AgriMarketNotification.show('Please select a status', 'warning');
        return;
    }
    
    /// Check if the order is delivered or canceled
    const isOrderDeliveredOrCanceled = <?php echo json_encode($isOrderDeliveredOrCanceled); ?>;
    const orderStatus = "<?php echo $orderDetails['order_status']; ?>";
    
    if (isOrderDeliveredOrCanceled) {
        const message = orderStatus === 'delivered' 
            ? 'Cannot update status for delivered orders' 
            : 'Cannot update status for canceled orders';
        AgriMarketNotification.show(message, 'error');
        return;
    }
    
    // Create a request to update the status
    fetch('components/includes/update_order_status.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `order_id=${orderId}&item_id=${itemId}&status=${status}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success notification before reloading
            AgriMarketNotification.show('Status updated successfully', 'success', 1000);
            // Give the notification time to display before refreshing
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
</script>

<?php include 'components/footer.php'; ?>
    



<style>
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

@media (max-width: 992px) {
    footer.footer {
        margin-left: 200px;
        width: calc(100% - 200px);
    }
}

@media (max-width: 768px) {
    footer.footer {
        margin-left: 0;
        width: 100%;
    }
}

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

/* Page header */
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.page-title {
    font-size: 32px;
    font-weight: 600;
    color: #333;
}

.back-button {
    display: flex;
    align-items: center;
    text-decoration: none;
    color: #3a7563;
    font-weight: 500;
}

.back-button i {
    margin-right: 5px;
}

.back-button:hover {
    text-decoration: underline;
}

/* Order details sections */
.order-details-container {
    display: grid;
    grid-template-columns: repeat(12, 1fr);
    gap: 20px;
}

.order-summary-card, 
.customer-info-card, 
.shipping-info-card, 
.payment-info-card,
.order-items-card {
    background-color: white;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    padding: 20px;
    margin-bottom: 20px;
}

/* Set a fixed height for all card containers */
.order-summary-card, 
.customer-info-card, 
.shipping-info-card, 
.payment-info-card {
    grid-column: span 4;
    height: 350px;
    overflow-y: auto;
    position: relative;
}

/* Add scrollbar styling for better appearance */
.order-summary-card::-webkit-scrollbar, 
.customer-info-card::-webkit-scrollbar, 
.shipping-info-card::-webkit-scrollbar, 
.payment-info-card::-webkit-scrollbar {
    width: 6px;
}

.order-summary-card::-webkit-scrollbar-track, 
.customer-info-card::-webkit-scrollbar-track, 
.shipping-info-card::-webkit-scrollbar-track, 
.payment-info-card::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

.order-summary-card::-webkit-scrollbar-thumb, 
.customer-info-card::-webkit-scrollbar-thumb, 
.shipping-info-card::-webkit-scrollbar-thumb, 
.payment-info-card::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 10px;
}

.order-summary-card::-webkit-scrollbar-thumb:hover, 
.customer-info-card::-webkit-scrollbar-thumb:hover, 
.shipping-info-card::-webkit-scrollbar-thumb:hover, 
.payment-info-card::-webkit-scrollbar-thumb:hover {
    background: #a1a1a1;
}

.order-items-card {
    grid-column: span 12;
    max-height: 600px;
    overflow-y: auto;
}

/* Add scrollbar styling for order items */
.order-items-card::-webkit-scrollbar {
    width: 6px;
}

.order-items-card::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

.order-items-card::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 10px;
}

.order-items-card::-webkit-scrollbar-thumb:hover {
    background: #a1a1a1;
}

.card-title {
    font-size: 18px;
    font-weight: 600;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 1px solid #eee;
    color: #333;
    position: sticky;
    background: white;
    z-index: 1;
}

/* Order status notice for delivered orders */
.order-status-notice {
    background-color: #f8f9fa;
    border-left: 4px solid #17a2b8;
    padding: 12px 15px;
    margin-bottom: 20px;
    font-size: 14px;
    color: #495057;
    border-radius: 4px;
}

.order-status-notice i {
    color: #17a2b8;
    margin-right: 8px;
}

/* Status locked message */
.status-locked {
    display: inline-block;
    padding: 8px 12px;
    background-color: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 4px;
    font-size: 14px;
    color: #6c757d;
}

.status-locked i {
    margin-right: 5px;
}

.info-group {
    margin-bottom: 15px;
}

.info-label {
    font-size: 14px;
    color: #666;
    margin-bottom: 5px;
}

.info-value {
    font-size: 16px;
    font-weight: 500;
}

/* Order items table */
.order-items-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
}

.order-items-table th {
    background-color: #f8f9fa;
    padding: 12px 15px;
    text-align: left;
    font-weight: 600;
    font-size: 14px;
    color: #333;
    border-bottom: 1px solid #ddd;
    position: sticky;
    top: 0;
    z-index: 1;
}

.order-items-table td {
    padding: 15px;
    border-bottom: 1px solid #eee;
    vertical-align: middle;
}

.order-items-table tr:last-child td {
    border-bottom: none;
}

.product-cell {
    display: flex;
    align-items: center;
}

.product-image {
    width: 60px;
    height: 60px;
    border-radius: 4px;
    margin-right: 15px;
    overflow: hidden;
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.product-info {
    flex: 1;
}

.product-name {
    font-weight: 500;
    margin-bottom: 5px;
}

.product-id {
    font-size: 13px;
    color: #666;
}

.status-badge {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 500;
    text-align: center;
}

.status-processing {
    background-color: #e6f7ff;
    color: #0366d6;
    border: 1px solid #b7dbff;
}

.status-shipped {
    background-color: #d4edda;
    color: #28a745;
    border: 1px solid #c3e6cb;
}

.status-delivered {
    background-color: #f1f1f1;
    color: #333;
    border: 1px solid #ddd;
}

.status-pending {
    background-color: #fff3cd;
    color: #856404;
    border: 1px solid #ffeeba;
}

.status-cancelled {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.status-paid, 
.status-completed {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.status-failed, 
.status-refunded {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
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

/* Status update */
.item-actions {
    display: flex;
    gap: 10px;
}

.status-select {
    padding: 8px 10px;
    border-radius: 4px;
    border: 1px solid #ddd;
    font-size: 14px;
    background-color: white;
}

.update-btn {
    padding: 8px 12px;
    border-radius: 4px;
    background-color: #3a7563;
    color: white;
    border: none;
    font-size: 14px;
    cursor: pointer;
}

.update-btn:hover {
    background-color: #2c5a4c;
}

/* Order total */
.order-total-row td {
    font-weight: 600;
    border-top: 2px solid #ddd;
    padding-top: 20px;
}

/* Fix for the item special instructions container */
.order-items-container {
    max-height: 300px;
    overflow-y: auto;
    margin-top: 15px;
    padding: 10px;
    border: 1px solid #eee;
    border-radius: 6px;
}

/* Style for item details */
.item-details {
    padding: 10px;
    border-bottom: 1px solid #eee;
    margin-bottom: 10px;
}

.item-details:last-child {
    border-bottom: none;
    margin-bottom: 0;
}

.item-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 5px;
    font-weight: 500;
}

/* Responsive */
@media (max-width: 992px) {
    .order-summary-card, 
    .customer-info-card, 
    .shipping-info-card, 
    .payment-info-card {
        grid-column: span 6;
        height: 300px;
    }
}

@media (max-width: 768px) {
    .dashboard-sidebar {
        width: 200px;
    }
    .dashboard-content {
        margin-left: 200px;
        width: calc(100% - 200px);
    }
    .order-summary-card, 
    .customer-info-card, 
    .shipping-info-card, 
    .payment-info-card {
        grid-column: span 12;
        height: 250px;
    }
}

@media (max-width: 600px) {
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
    .page-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }
    .order-summary-card, 
    .customer-info-card, 
    .shipping-info-card, 
    .payment-info-card {
        height: auto;
        max-height: 300px;
    }
}