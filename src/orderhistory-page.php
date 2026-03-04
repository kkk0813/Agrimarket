<?php
// Include database connection
require_once 'components/includes/PDOconn.php';
include 'components/header.php';
require_once 'classes/Order.php';

// Redirect if not logged in
if (!$isLoggedIn) {
    $_SESSION['errors'] = ['Please log in to view your order history'];
    header('Location: login-page.php');
    exit;
}

// Get user's orders with sample product images and vendor information
$userId = $_SESSION['user_id'];
$orders = Order::getUserOrderHistory($pdo, $userId);
?>

<div class="container">
    <div class="order-history-banner">
        <div class="banner-content">
            <h1 class="page-title">My Orders</h1>
            <p>Track and manage your AgriMarket purchases</p>
        </div>
    </div>

    <?php if (count($orders) > 0): ?>
        <div class="order-history-container">
            <?php foreach ($orders as $order): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div class="order-id">
                            <h3>Order <span class="order-number">#<?php echo 'ORD-' . str_pad($order['order_id'], 6, '0', STR_PAD_LEFT); ?></span></h3>
                            <span class="order-date">
                                <?php echo date('F j, Y', strtotime($order['created_at'])); ?>
                            </span>
                        </div>
                        <div class="order-status">
                            <span class="badge badge-<?php echo Order::getStatusClass($order['order_status']); ?>">
                                <?php echo Order::formatText(htmlspecialchars($order['order_status'])); ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="order-content">
                        <?php if(!empty($order['sample_image'])): ?>
                            <?php
                                // Process the image path which might be in JSON format
                                $imageUrl = '/api/placeholder/300/225'; // Default placeholder
                                $imageString = $order['sample_image'];
                                
                                if (!empty($imageString)) {
                                    // Check if the images string looks like a JSON array
                                    if (substr(trim($imageString), 0, 1) === '[') {
                                        // It's a JSON array, decode it
                                        $decodedImages = json_decode($imageString, true);
                                        if (is_array($decodedImages) && !empty($decodedImages)) {
                                            $imageUrl = $decodedImages[0]; // Use the first image
                                        }
                                    } else {
                                        // Legacy format - simple string or comma-separated
                                        $imageArray = explode(",", $imageString);
                                        $imageUrl = trim($imageArray[0]); // Use the first image
                                    }
                                }
                            ?>
                            <div class="order-thumbnail">
                                <img src="<?php echo htmlspecialchars($imageUrl); ?>" alt="Order item" class="order-image">
                            </div>
                        <?php endif; ?>
                        <div class="order-info">
                            <div class="info-item">
                                <span class="info-label"><i class="fas fa-shopping-basket"></i> Items:</span>
                                <span class="info-value"><?php echo htmlspecialchars($order['item_count']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label"><i class="fas fa-tag"></i> Total:</span>
                                <span class="info-value">RM<?php echo htmlspecialchars(number_format($order['total_amount'], 2)); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label"><i class="fas fa-store"></i> Vendor:</span>
                                <span class="info-value vendor-name">
                                    <?php 
                                    if ($order['vendor_count'] > 1) {
                                        echo htmlspecialchars($order['primary_vendor']) . ' + ' . ($order['vendor_count'] - 1) . ' more';
                                    } else {
                                        echo htmlspecialchars($order['primary_vendor']);
                                    }
                                    ?>
                                </span>
                            </div>
                            <div class="info-item">
                                <span class="info-label"><i class="fas fa-credit-card"></i> Payment:</span>
                                <span class="info-value payment-<?php echo $order['payment_status']; ?>">
                                    <?php echo Order::formatText(htmlspecialchars($order['payment_method'])); ?>
                                </span>
                            </div>
                            <div class="info-item">
                                <span class="info-label"><i class="fas fa-coins"></i> Status:</span>
                                <span class="info-value payment-<?php echo $order['payment_status']; ?>">
                                    <?php echo Order::formatText(htmlspecialchars($order['payment_status'])); ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="order-actions">
                            <a href="orderdetail-page.php?id=<?php echo $order['order_id']; ?>" class="btn btn-primary btn-sm">
                                <i class="fas fa-eye"></i> View Details
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-state-icon">
                <i class="fas fa-shopping-bag"></i>
            </div>
            <h3 class="empty-state-title">No orders found</h3>
            <p class="empty-state-message">You haven't placed any orders yet.</p>
            <a href="shop-page.php" class="btn btn-primary mt-md">Start Shopping</a>
        </div>
    <?php endif; ?>
</div>

<style>
    /* Agricultural color theme */
    :root {
        --agri-primary: #4CAF50;        /* Primary green */
        --agri-secondary: #8BC34A;      /* Light green */
        --agri-accent: #FF9800;         /* Orange */
        --agri-dark: #2E7D32;           /* Dark green */
        --agri-light: #C8E6C9;          /* Light green background */
        --agri-earth: #795548;          /* Earth brown */
        --agri-wheat: #F5DEB3;          /* Wheat color */
        --agri-sky: #BBD8EC;            /* Sky blue */
    }
    .order-history-banner {
        background: linear-gradient(rgba(0, 0, 0, 0.3), rgba(0, 0, 0, 0.3)), 
                    url('https://i.postimg.cc/d0hJxf00/AWZNSCXpj0-QFOm-ACEq2-ZCdez.png');
        background-size: cover;
        background-position: center;
        padding: 60px 30px;
        margin-bottom: var(--spacing-xl);
        border-radius: var(--radius);
        position: relative;
        color: white;
        text-align: center;
    }
    .banner-content {
        position: relative;
        z-index: 2;
    }
    .banner-content h1 {
        font-size: 2.5rem;
        margin-bottom: 10px;
        color: #C8E6C9;
        text-shadow: 1px 1px 3px rgba(255, 96, 96, 0.6);
    }
    .banner-content p {
        font-size: 1.2rem;
        text-shadow: 1px 1px 3px rgba(0,0,0,0.6);
    }
    .order-history-container {
        display: flex;
        flex-direction: column;
        gap: var(--spacing-lg);
        margin-bottom: var(--spacing-xl);
    }
    .order-card {
        background-color: var(--white);
        border-radius: var(--radius);
        box-shadow: var(--shadow);
        overflow: hidden;
        border-left: 5px solid #4CAF50;
    }
    .order-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: var(--spacing-md);
        background-color: #C8E6C9;
        border-bottom: 1px solid var(--border-color);
    }
    .order-id h3 {
        margin-bottom: 0;
        font-size: 1.2rem;
        color: #2E7D32;
    }
    .order-number {
        color: #FF9800;
        font-weight: bold;
    }
    .order-date {
        font-size: 0.85rem;
        color: var(--text-dark);
    }
    .order-content {
        padding: var(--spacing-md);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: var(--spacing-md);
    }
    .order-thumbnail {
        width: 100px;
        height: 100px;
        flex-shrink: 0;
        overflow: hidden;
        border-radius: var(--radius);
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        border: 1px solid var(--border-color);
    }
    .order-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .order-info {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: var(--spacing-md);
        flex-grow: 1;
    }
    .info-item {
        display: flex;
        flex-direction: column;
    }
    .info-label {
        font-size: 0.9rem;
        color: var(--text-light);
        display: flex;
        align-items: center;
        gap: 5px;
    }
    .info-label i {
        color: #4CAF50;
    }
    .info-value {
        font-size: 1.1rem;
        font-weight: bold;
        color: var(--text-dark);
    }
    .vendor-name {
        color: #795548;
    }
    .payment-pending {
        color: var(--warning);
    }
    .payment-paid {
        color: var(--success);
    }
    .payment-failed {
        color: var(--danger);
    }
    .order-actions {
        margin-left: auto;
    }
    .order-actions .btn {
        padding: 10px 20px;
        font-weight: 600;
        transition: all 0.3s ease;
        color: white !important;
    }
    .page-header {
        display: flex;
        flex-direction: column;
        margin-bottom: var(--spacing-xl);
    }
    .page-title {
        margin-bottom: var(--spacing-xs);
    }
    /* Badge styles */
    .badge {
        padding: 5px 12px;
        font-size: 0.85rem;
        letter-spacing: 0.5px;
    }
    .badge-primary {
        background-color: #C8E6C9;
        color: #2E7D32;
    }
    .badge-success {
        background-color:rgb(118, 252, 123);
        color: #2E7D32;
    }
    .badge-warning {
        background-color: #FFF9C4;
        color: #F57F17;
    }
    .badge-danger {
        background-color:rgb(246, 229, 231);
        color: #C62828;
    }
    .badge-info {
        background-color: #B3E5FC;
        color: #0277BD;
    }
    @media (max-width: 768px) {
        .order-info {
            grid-template-columns: 1fr;
        }
    }
    @media (max-width: 576px) {
        .order-content {
            flex-direction: column;
            align-items: flex-start;
        }
        .order-thumbnail {
            width: 100%;
            height: 150px;
        }
        .order-info {
            width: 100%;
        }
        .order-actions {
            width: 100%;
            display: flex;
            justify-content: center;
            margin-top: var(--spacing-md);
            margin-left: 0;
        }
        .order-actions .btn {
            width: 100%;
        }
    }
</style>

<?php
// Include footer
include 'components/footer.php';
?>