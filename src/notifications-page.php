<?php
// Include necessary files
require_once 'components/includes/PDOconn.php';
require_once 'classes/Notification.php';

// Start the session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login-page.php?redirect=notifications-page.php");
    exit;
}

$userId = $_SESSION['user_id'];
$userType = $_SESSION['user_type'] ?? 'customer';

// Create Notification object - using either $pdo or $db depending on your PDOconn.php implementation
$notificationManager = new Notification($pdo, $userId);

// AJAX Handler for marking notifications as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $response = ['success' => false, 'message' => 'Unknown action'];
    
    // Mark single notification as read
    if ($_POST['action'] === 'mark_read' && isset($_POST['notification_id'])) {
        $notificationId = intval($_POST['notification_id']);
        $response = $notificationManager->markAsRead($notificationId);
    }
    
    // Mark all notifications as read
    else if ($_POST['action'] === 'mark_all_read') {
        $response = $notificationManager->markAllAsRead();
    }
    
    // Return JSON response for AJAX requests
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Regular page load handling
// Handle non-AJAX mark as read action through GET parameters
if (isset($_GET['mark_read']) && is_numeric($_GET['mark_read'])) {
    $notificationId = intval($_GET['mark_read']);
    $notificationManager->markAsRead($notificationId);
    
    // Redirect to prevent duplicate actions on refresh
    header("Location: notifications-page.php");
    exit;
}

// Handle mark all as read action through GET parameters
if (isset($_GET['mark_all_read'])) {
    $notificationManager->markAllAsRead();
    
    // Redirect to prevent duplicate actions on refresh
    header("Location: notifications-page.php");
    exit;
}

// Determine the current filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

// Get notifications using our notification manager's getUserNotifications method
$notifications = $notificationManager->getUserNotifications($filter, $userType);

// Get unread count
$unreadCount = $notificationManager->getUnreadCount();

// Include header to display the page
include 'components/header.php';
?>

<main>
    <div class="container notification-container">
        <div class="notification-header">
            <h1 class="page-title">Notifications</h1>
            
            <?php if ($unreadCount > 0): ?>
                <button id="mark-all-read-btn" class="btn btn-sm">
                    <i class="fas fa-check"></i> Mark all as read
                </button>
            <?php endif; ?>
        </div>
        
        <div class="notification-filters">
            <a href="notifications-page.php" class="filter-btn <?php echo $filter === 'all' ? 'active' : ''; ?>">All</a>
            <a href="notifications-page.php?filter=unread" class="filter-btn <?php echo $filter === 'unread' ? 'active' : ''; ?>">Unread</a>
            <a href="notifications-page.php?filter=order" class="filter-btn <?php echo $filter === 'order' ? 'active' : ''; ?>">Orders</a>
            <a href="notifications-page.php?filter=system" class="filter-btn <?php echo $filter === 'system' ? 'active' : ''; ?>">System</a>
            <a href="notifications-page.php?filter=promotional" class="filter-btn <?php echo $filter === 'promotional' ? 'active' : ''; ?>">Promotional</a>
            
            <!-- Vendor specific filters -->
            <?php if ($userType === 'vendor'): ?>
                <a href="notifications-page.php?filter=stock" class="filter-btn <?php echo $filter === 'stock' ? 'active' : ''; ?>">Stock Alerts</a>
            <?php endif; ?>
            
            <!-- Admin specific filters -->
            <?php if ($userType === 'admin'): ?>
                <a href="notifications-page.php?filter=user" class="filter-btn <?php echo $filter === 'user' ? 'active' : ''; ?>">User Management</a>
                <a href="notifications-page.php?filter=report" class="filter-btn <?php echo $filter === 'report' ? 'active' : ''; ?>">Reports</a>
            <?php endif; ?>
            
            <!-- Staff specific filters -->
            <?php if ($userType === 'staff'): ?>
                <a href="notifications-page.php?filter=task" class="filter-btn <?php echo $filter === 'task' ? 'active' : ''; ?>">Tasks</a>
            <?php endif; ?>
        </div>
        
        <div class="notification-list">
            <?php if (count($notifications) > 0): ?>
                <?php foreach ($notifications as $notification): ?>
                    <div class="notification-item 
                        <?php echo $notification['is_read'] ? '' : 'unread'; ?> 
                        <?php echo $notification['type']; ?> 
                        <?php 
                            // Add additional class based on notification content
                            if ($notification['type'] === 'order') {
                                if (strpos($notification['message'], 'cancelled') !== false) {
                                    echo 'canceled-order';
                                } else if (strpos($notification['message'], 'received for product') !== false) {
                                    echo 'vendor-order';
                                } else {
                                    echo 'customer-order';
                                }
                            }
                        ?>" data-id="<?php echo $notification['notification_id']; ?>">
                        <div class="notification-icon">
                            <?php if ($notification['type'] === 'order'): ?>
                                <i class="fas fa-shopping-bag"></i>
                            <?php elseif ($notification['type'] === 'system'): ?>
                                <i class="fas fa-info-circle"></i>
                            <?php elseif ($notification['type'] === 'promotional'): ?>
                                <i class="fas fa-tag"></i>
                            <?php else: ?>
                                <i class="fas fa-bell"></i>
                            <?php endif; ?>
                        </div>
                        <div class="notification-content">
                            <div class="notification-title">
                                <?php 
                                if ($notification['type'] === 'order') {
                                    echo 'Order Update';
                                } elseif ($notification['type'] === 'system') {
                                    echo 'System Notification';
                                } elseif ($notification['type'] === 'promotional') {
                                    echo 'Promotion';
                                } else {
                                    echo 'Notification';
                                }
                                ?>
                            </div>
                            <div class="notification-message"><?php echo htmlspecialchars($notification['message']); ?></div>
                            <div class="notification-time">
                                <?php 
                                $notificationTime = new DateTime($notification['created_at']);
                                echo $notificationTime->format('M d, Y h:i A'); 
                                ?>
                            </div>
                        </div>
                        <?php if (!$notification['is_read']): ?>
                            <div class="notification-badge"></div>
                        <?php endif; ?>
                        <div class="notification-actions">
                            <?php if (!$notification['is_read']): ?>
                                <button class="mark-read" data-id="<?php echo $notification['notification_id']; ?>" title="Mark as read">
                                    <i class="fas fa-check"></i>
                                </button>
                            <?php endif; ?>
                            <?php if ($notification['link']): ?>
                                <?php
                                // Fix vendor-orders.php links to use order_details-page.php instead
                                $link = $notification['link'];
                                if (strpos($link, 'vendor-orders.php?id=') !== false) {
                                    $orderId = substr($link, strpos($link, '=') + 1);
                                    $link = "order_details-page.php?order_id=" . $orderId;
                                }
                                ?>
                                <a href="<?php echo $link; ?>" class="btn btn-sm btn-primary" style="margin-left: 10px;">
                                    <i class="fas fa-eye"></i> View
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-notifications">
                    <div class="empty-icon">
                        <i class="fas fa-bell-slash"></i>
                    </div>
                    <h3>No notifications</h3>
                    <p>You don't have any notifications at the moment.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="notification-settings">
            <div class="settings-header">
                <h3>Notification Settings</h3>
            </div>
            
            <div class="notification-toggle">
                <div class="toggle-label">
                    <i class="fas fa-envelope"></i>
                    <span>Email Notifications</span>
                </div>
                <label class="toggle-switch">
                    <input type="checkbox" checked>
                    <span class="toggle-slider"></span>
                </label>
            </div>
            
            <div class="notification-toggle">
                <div class="toggle-label">
                    <i class="fas fa-bell"></i>
                    <span>Order Updates</span>
                </div>
                <label class="toggle-switch">
                    <input type="checkbox" checked>
                    <span class="toggle-slider"></span>
                </label>
            </div>
            
            <div class="notification-toggle">
                <div class="toggle-label">
                    <i class="fas fa-tag"></i>
                    <span>Promotional Notifications</span>
                </div>
                <label class="toggle-switch">
                    <input type="checkbox">
                    <span class="toggle-slider"></span>
                </label>
            </div>
            
            <?php if ($userType === 'vendor'): ?>
            <div class="notification-toggle">
                <div class="toggle-label">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span>Low Stock Alerts</span>
                </div>
                <label class="toggle-switch">
                    <input type="checkbox" checked>
                    <span class="toggle-slider"></span>
                </label>
            </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Mark single notification as read via AJAX
    const markReadButtons = document.querySelectorAll('.mark-read');
    
    markReadButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            const notificationId = this.getAttribute('data-id');
            if (!notificationId) return;
            
            // Send AJAX request to this same page
            const formData = new FormData();
            formData.append('action', 'mark_read');
            formData.append('notification_id', notificationId);
            
            fetch('notifications-page.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update UI
                    const notificationItem = this.closest('.notification-item');
                    if (notificationItem) {
                        notificationItem.classList.remove('unread');
                        const badge = notificationItem.querySelector('.notification-badge');
                        if (badge) badge.remove();
                        this.remove();
                    }
                    
                    // Update badge in header if it exists
                    const headerBadge = document.querySelector('.notification-bell .notification-count');
                    if (headerBadge) {
                        if (data.unread_count > 0) {
                            headerBadge.textContent = data.unread_count > 99 ? '99+' : data.unread_count;
                        } else {
                            headerBadge.remove();
                        }
                    }
                    
                    // If no more unread notifications, hide mark all as read button
                    if (data.unread_count === 0) {
                        const markAllBtn = document.getElementById('mark-all-read-btn');
                        if (markAllBtn) markAllBtn.style.display = 'none';
                    }
                    
                    // Show success notification
                    if (typeof window.AgriMarketNotification !== 'undefined') {
                        window.AgriMarketNotification.show('Notification marked as read', 'success', 3000);
                    }
                } else {
                    // Show error notification
                    if (typeof window.AgriMarketNotification !== 'undefined') {
                        window.AgriMarketNotification.show(data.message || 'Failed to mark notification as read', 'error', 3000);
                    }
                    console.error("Error:", data.message);
                }
            })
            .catch(error => {
                console.error('Error marking notification as read:', error);
                if (typeof window.AgriMarketNotification !== 'undefined') {
                    window.AgriMarketNotification.show('Error marking notification as read', 'error', 3000);
                }
            });
        });
    });
    
    // Mark all notifications as read via AJAX
    const markAllReadButton = document.getElementById('mark-all-read-btn');
    
    if (markAllReadButton) {
        markAllReadButton.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Send AJAX request to this same page
            const formData = new FormData();
            formData.append('action', 'mark_all_read');
            
            fetch('notifications-page.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update UI by removing all unread indicators
                    document.querySelectorAll('.notification-item.unread').forEach(item => {
                        item.classList.remove('unread');
                    });
                    
                    document.querySelectorAll('.notification-badge').forEach(badge => {
                        badge.remove();
                    });
                    
                    document.querySelectorAll('.mark-read').forEach(button => {
                        button.remove();
                    });
                    
                    // Remove the header badge
                    const headerBadge = document.querySelector('.notification-bell .notification-count');
                    if (headerBadge) headerBadge.remove();
                    
                    // Hide the mark all as read button
                    this.style.display = 'none';
                    
                    // Show success notification
                    if (typeof window.AgriMarketNotification !== 'undefined') {
                        window.AgriMarketNotification.show('All notifications marked as read', 'success', 3000);
                    }
                } else {
                    // Show error notification
                    if (typeof window.AgriMarketNotification !== 'undefined') {
                        window.AgriMarketNotification.show(data.message || 'Failed to mark all notifications as read', 'error', 3000);
                    }
                    console.error("Error:", data.message);
                }
            })
            .catch(error => {
                console.error('Error marking all notifications as read:', error);
                if (typeof window.AgriMarketNotification !== 'undefined') {
                    window.AgriMarketNotification.show('Error marking all notifications as read', 'error', 3000);
                }
            });
        });
    }
    
    // Make notification items clickable to view details
    document.querySelectorAll('.notification-item').forEach(item => {
        item.addEventListener('click', function(e) {
            // Don't trigger if clicking on an action button
            if (e.target.closest('.notification-actions')) {
                return;
            }
            
            // If notification has a link, navigate to it
            const link = this.querySelector('.btn-primary');
            if (link) {
                let linkHref = link.getAttribute('href');
                // Fix vendor-orders.php links on click too
                if (linkHref.includes('vendor-orders.php?id=')) {
                    const orderId = linkHref.split('=')[1];
                    linkHref = `order_details-page.php?order_id=${orderId}`;
                }
                window.location.href = linkHref;
            } else if (!this.classList.contains('unread')) {
                // If it's already read and has no link, do nothing
                return;
            } else {
                // If it's unread and has no link, mark it as read
                const markReadBtn = this.querySelector('.mark-read');
                if (markReadBtn) {
                    markReadBtn.click();
                }
            }
        });
    });
});
</script>

<?php include 'components/footer.php'; ?>