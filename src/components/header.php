<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$selectedCategory = $selectedCategory ?? 0;
$sortOption = $sortOption ?? 'newest';
$searchQuery = $searchQuery ?? '';
$isLoggedIn = isset($_SESSION['user_id']);
$userType = $_SESSION['user_type'] ?? 'customer';

require_once 'components/includes/PDOconn.php'; // This gives you $pdo
require_once 'classes/Database.php';
require_once 'classes/Cart.php';

// Fetch profile image if user is logged in
$profileImage = null;
if ($isLoggedIn) {
    try {
        require_once 'components/includes/PDOconn.php';
        $profileStmt = $pdo->prepare("SELECT profile_image FROM user_profiles WHERE user_id = ?");
        $profileStmt->execute([$_SESSION['user_id']]);
        $profileData = $profileStmt->fetch(PDO::FETCH_ASSOC);
        $profileImage = $profileData['profile_image'] ?? null;
    } catch (Exception $e) {
        // Silently fail and use default icon
    }
}

$isVerifiedVendor = false;
if ($isLoggedIn && $userType === 'vendor') {
    try {
        $verifyStmt = $pdo->prepare("SELECT is_verified FROM vendors WHERE user_id = ?");
        $verifyStmt->execute([$_SESSION['user_id']]);
        $vendorData = $verifyStmt->fetch(PDO::FETCH_ASSOC);
        $isVerifiedVendor = $vendorData && $vendorData['is_verified'] == 1;
    } catch (Exception $e) {
        // Silently fail and treat as unverified
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AgriMarket</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="js/notifications.js"></script>
    <script src="js/popupmessage.js"></script>
    <script src="js/cart.js"></script>
</head>
<body>
    <!-- Success notifications -->
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="notification success">
            <i class="fas fa-check-circle"></i>
            <div class="notification-content">
                <p><?php echo $_SESSION['success_message']; ?></p>
            </div>
        </div>
        <script>
            // Remove notification after animation completes
            setTimeout(function() {
                const notification = document.querySelector('.notification.success');
                if (notification) notification.remove();
            }, 5000);
        </script>
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>

    <!-- Error notifications -->
    <?php if (isset($_SESSION['errors'])): ?>
        <div class="notification error">
            <i class="fas fa-exclamation-circle"></i>
            <div class="notification-content">
                <?php foreach ($_SESSION['errors'] as $error): ?>
                    <p><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
        </div>
        <script>
            // Remove notification after animation completes
            setTimeout(function() {
                const notification = document.querySelector('.notification.error');
                if (notification) notification.remove();
            }, 5000);
        </script>
        <?php unset($_SESSION['errors']); ?>
    <?php endif; ?>

    <header class="header">
        <div class="container">
            <nav class="nav">
                <!-- Logo section -->
                <a href="home-page.php" class="logo">
                    <img src="https://i.postimg.cc/0N6h6L2H/Chat-GPT-Image-Apr-8-2025-11-24-05-AM.png" alt="AgriMarket Logo" class="logo-img">
                    <span class="logo-text">AgriMarket</span>
                </a>
                
                <!-- Search section - fixed width -->
                <form action="shop-page.php" method="GET" class="search-bar-form">
                    <div class="search-bar">
                        <input type="text" name="search" class="search-input" 
                            placeholder="Search products, vendors, categories..." 
                            value="<?php echo htmlspecialchars($searchQuery); ?>">
                        <button type="submit" class="search-btn"><i class="fas fa-search"></i></button>
                        <?php if (!empty($searchQuery)): ?>
                            <a href="<?php echo (strpos($_SERVER['REQUEST_URI'], 'shop-page.php') !== false) ? 
                                        preg_replace('/[?&]search=[^&]+/', '', $_SERVER['REQUEST_URI']) : 
                                        'shop-page.php'; ?>" 
                            class="search-clear">
                                <i class="fas fa-times"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
                
                <!-- Navigation links - now more consistently positioned -->
                <div class="nav-items">
                    <a href="home-page.php" class="nav-item nav-link active">Home</a>
                    <a href="shop-page.php" class="nav-item nav-link">Shop</a>
                    <a href="<?php 
                        if ($isLoggedIn && $userType === 'vendor') {
                            echo $isVerifiedVendor ? 'SubscriptionDisplay-page.php' : 'Subscription-page.php';
                        } else {
                            echo 'Subscription-page.php';
                        }
                    ?>" class="nav-item nav-link">Vendors</a>
                    <a href="knowledgehub-page.php" class="nav-item nav-link">Knowledge Hub</a>
                    <a href="contact.php" class="nav-item nav-link">Contact</a>
                    
                    <!-- Cart icon - positioned consistently -->
                    <div class="cart-icon">
                        <?php if ($isLoggedIn): ?>
                            <?php
                            // Get cart count using Cart class
                            $db = Database::getInstance();
                            $cart = new Cart($db, $_SESSION['user_id']);
                            $cartCount = $cart->getCartCount();
                            ?>
                            <a href="cart-page.php">
                                <i class="fas fa-shopping-cart"></i>
                                <div class="cart-count"><?php echo $cartCount; ?></div>
                            </a>
                        <?php else: ?>
                            <a href="cart-page.php" class="auth-required">
                                <i class="fas fa-shopping-cart"></i>
                                <div class="cart-count">0</div>
                            </a>
                        <?php endif; ?>
                    </div>

                    <div class="notification-bell-container">
                        <?php if ($isLoggedIn): ?>
                            <?php
                                // Get notifications using Notification class
                                require_once 'classes/Notification.php';
                                $notificationManager = new Notification($db, $_SESSION['user_id']);
                                $unreadCount = $notificationManager->getUnreadCount();
                                $recentNotifications = $notificationManager->getRecentNotifications();
                            ?>
                            <a href="notifications-page.php" class="notification-bell <?php echo ($unreadCount > 0) ? 'animate' : ''; ?>">
                                <i class="fas fa-bell"></i>
                                <?php if ($unreadCount > 0): ?>
                                    <div class="notification-count"><?php echo $unreadCount > 99 ? '99+' : $unreadCount; ?></div>
                                <?php endif; ?>
                            </a>
                            
                            <!-- Notification Dropdown Preview -->
                            <div class="notification-dropdown">
                                <div class="dropdown-header">
                                    <span class="dropdown-title">Notifications</span>
                                </div>
                                
                                <?php if (count($recentNotifications) > 0): ?>
                                    <div class="dropdown-notifications">
                                        <?php foreach ($recentNotifications as $notification): ?>
                                            <a href="<?php echo $notification['link'] ?: 'notifications-page.php'; ?>" 
                                            class="dropdown-notification <?php echo $notification['is_read'] ? '' : 'unread'; ?>">
                                                <div class="notification-icon">
                                                    <?php if ($notification['type'] === 'order'): ?>
                                                        <i class="fas fa-shopping-bag"></i>
                                                    <?php elseif ($notification['type'] === 'system'): ?>
                                                        <i class="fas fa-info-circle"></i>
                                                    <?php else: ?>
                                                        <i class="fas fa-bell"></i>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="notification-content">
                                                    <div class="notification-message"><?php echo htmlspecialchars($notification['message']); ?></div>
                                                    <div class="notification-time">
                                                        <?php 
                                                        $notificationTime = new DateTime($notification['created_at']);
                                                        $now = new DateTime();
                                                        $interval = $now->diff($notificationTime);
                                                        
                                                        if ($interval->days > 0) {
                                                            echo $interval->days . ' day' . ($interval->days > 1 ? 's' : '') . ' ago';
                                                        } elseif ($interval->h > 0) {
                                                            echo $interval->h . ' hour' . ($interval->h > 1 ? 's' : '') . ' ago';
                                                        } elseif ($interval->i > 0) {
                                                            echo $interval->i . ' minute' . ($interval->i > 1 ? 's' : '') . ' ago';
                                                        } else {
                                                            echo 'Just now';
                                                        }
                                                        ?>
                                                    </div>
                                                </div>
                                                <?php if (!$notification['is_read']): ?>
                                                    <div class="notification-badge"></div>
                                                <?php endif; ?>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                    
                                    <div class="dropdown-footer">
                                        <a href="notifications-page.php" class="view-all">View all notifications</a>
                                    </div>
                                <?php else: ?>
                                    <div class="empty-dropdown">
                                        <p>No notifications yet</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <a href="login-page.php" class="notification-bell auth-required" title="Notifications">
                                <i class="fas fa-bell"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                    
                    <!-- User section with consistent spacing -->
                    <?php if ($isLoggedIn): ?>
                        <div class="user-dropdown">
                            <div class="user-info">
                                <div class="user-avatar">
                                    <?php if (!empty($profileImage)): ?>
                                        <img src="<?php echo htmlspecialchars($profileImage); ?>" alt="Profile" class="header-profile-image">
                                    <?php else: ?>
                                        <i class="fas fa-user-circle"></i>
                                    <?php endif; ?>
                                </div>
                                <span class="welcome-text">Welcome, <?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?></span>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="dropdown-menu">
                                <a href="userprofile-page.php"><i class="fas fa-user"></i> My Profile</a>
                                <a href="orderhistory-page.php"><i class="fas fa-shopping-bag"></i> My Orders</a>
                                
                                <?php if ($userType === 'vendor' || $userType === 'admin' || $userType === 'staff'): ?>
                                    <?php 
                                        // Set the appropriate dashboard URL based on user type
                                        $dashboardUrl = 'dashboard.php'; // Default fallback
                                        
                                        if ($userType === 'vendor') {
                                            if ($isVerifiedVendor) {
                                                $dashboardUrl = 'Vendorhome-page.php';
                                            } else {
                                                // No URL for unverified vendor - will use JavaScript
                                                $dashboardUrl = 'javascript:void(0)';
                                                $dashboardClass = 'unverified-vendor-link';
                                            }
                                        } elseif ($userType === 'admin') {
                                            $dashboardUrl = 'adminDashboard-page.php';
                                        } elseif ($userType === 'staff') {
                                            $dashboardUrl = 'staffDashboard-page.php'; // Create this file or use a different existing page
                                        }
                                    ?>
                                    <a href="<?php echo $dashboardUrl; ?>" 
                                    <?php if ($userType === 'vendor' && !$isVerifiedVendor): ?>
                                    id="unverified-vendor-dashboard"
                                    <?php endif; ?>>
                                        <i class="fas fa-tachometer-alt"></i> 
                                        <?php 
                                            // Customize the dashboard text based on user type
                                            if ($userType === 'vendor') {
                                                echo 'Vendor Dashboard';
                                            } elseif ($userType === 'admin') {
                                                echo 'Admin Dashboard';
                                            } elseif ($userType === 'staff') {
                                                echo 'Staff Dashboard';
                                            } else {
                                                echo 'Dashboard';
                                            }
                                        ?>
                                    </a>
                                <?php endif; ?>
                                
                                <a href="#" id="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="user-icon" style="font-size: 19px;">
                            <a href="login-page.php" title="Login/Register"><i class="fas fa-user"></i></a>
                        </div>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>

    <!-- Add CSS for profile image in header -->
    <style>
    .header-profile-image {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: cover;
    }

    .user-avatar {
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        overflow: hidden;
        background-color: #f0f0f0;
    }
    </style>

    <div id="login-prompt-modal" class="modal hidden">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h3>Login Required</h3>
            <p>Please log in to continue with this action.</p>
            <div class="modal-buttons">
                <a href="login-page.php" class="btn btn-primary">Login</a>
                <a href="login-page.php" class="btn">Create Account</a>
            </div>
        </div>
    </div>

    <?php if ($isLoggedIn): ?>
    <!-- Logout Confirmation Modal -->
    <div id="logout-modal" class="modal hidden">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h3>Confirm Logout</h3>
            <p>Are you sure you want to log out?</p>
            <div class="modal-buttons">
                <a href="components/includes/logout.php" class="btn btn-primary" style="color: white;">Yes, Logout</a>
                <button class="btn cancel-logout">Cancel</button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Subscription Prompt Modal -->
    <div id="subscription-prompt-modal" class="modal hidden">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h3>Subscription Required</h3>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> 
                <p>You need an active subscription to access the Vendor Dashboard.</p>
            </div>
            <p>Would you like to view available subscription plans?</p>
            <div class="modal-buttons">
                <a href="Subscription-page.php" class="btn btn-primary">View Plans</a>
                <button class="btn cancel-subscription-prompt">Not Now</button>
            </div>
        </div>
    </div>

    <?php if ($userType === 'vendor' && !$isVerifiedVendor): ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Set up click handler for unverified vendor dashboard links
        const unverifiedVendorLinks = document.querySelectorAll('.unverified-vendor-link');
        unverifiedVendorLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                
                if (typeof AgriMarketNotification !== 'undefined') {
                    AgriMarketNotification.show(
                        'You need an active subscription to access the Vendor Dashboard. Please subscribe to a plan first.',
                        'warning',
                        5000
                    );
                    
                    // Add a delayed redirect to subscription page
                    setTimeout(function() {
                        window.location.href = 'Subscription-page.php';
                    }, 3000);
                } else {
                    // Fallback if notification system is not available
                    alert('You need an active subscription to access the Vendor Dashboard.');
                    window.location.href = 'Subscription-page.php';
                }
            });
        });
    });
    </script>
    <?php endif; ?>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Subscription prompt modal handling
        const subModal = document.getElementById('subscription-prompt-modal');
        const unverifiedDashboardLink = document.getElementById('unverified-vendor-dashboard');
        
        if (unverifiedDashboardLink && subModal) {
            // Open modal when clicking on dashboard link
            unverifiedDashboardLink.addEventListener('click', function(e) {
                e.preventDefault();
                subModal.classList.remove('hidden');
            });
            
            // Close when clicking on close button
            const closeButtons = subModal.querySelectorAll('.close-modal, .cancel-subscription-prompt');
            closeButtons.forEach(button => {
                button.addEventListener('click', function() {
                    subModal.classList.add('hidden');
                });
            });
            
            // Close when clicking outside
            subModal.addEventListener('click', function(e) {
                if (e.target === subModal) {
                    subModal.classList.add('hidden');
                }
            });
        }
    });
    </script>