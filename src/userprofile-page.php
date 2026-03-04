<?php
require_once 'components/includes/PDOconn.php';
require_once 'classes/User.php';
require_once 'classes/Vendor.php';
include 'components/header.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login-page.php');
    exit;
}

$userId = $_SESSION['user_id'];
$userType = $_SESSION['user_type'] ?? 'customer';

// Initialize objects
$userObj = new User($pdo);
$vendorObj = null;
if ($userType === 'vendor') {
    $vendorObj = new Vendor($pdo);
}

// Process form submission
$successMessage = '';
$errorMessages = [];

// Fetch user data using OOP approach
try {
    // Basic user info - already stored in session, but we can get updated info
    $user = $userObj->getUserById($userId);
    
    // User profile info
    $profile = $userObj->getUserProfile($userId);
    
    // For vendors, get vendor-specific information
    $vendorInfo = null;
    if ($userType === 'vendor' && $vendorObj) {
        $vendorInfo = $vendorObj->getVendorDetails($userId);
    }
    
    // For staff, get assigned tasks
    $staffTasks = [];
    if ($userType === 'staff') {
        $staffTasks = $userObj->getStaffTasks($userId);
    }
} catch (Exception $e) {
    $errorMessages[] = "Error fetching user data: " . $e->getMessage();
}

// Set default values for form fields
$profileData = [
    'first_name' => $profile['first_name'] ?? '',
    'last_name' => $profile['last_name'] ?? '',
    'phone_number' => $profile['phone_number'] ?? '',
    'address' => $profile['address'] ?? '',
    'city' => $profile['city'] ?? '',
    'state' => $profile['state'] ?? '',
    'country' => $profile['country'] ?? '',
    'postal_code' => $profile['postal_code'] ?? '',
    'profile_image' => $profile['profile_image'] ?? '',
    'bio' => $profile['bio'] ?? ''
];

// Default values for vendor fields
$vendorData = [
    'business_name' => $vendorInfo['business_name'] ?? '',
    'business_description' => $vendorInfo['business_description'] ?? '',
    'business_logo' => $vendorInfo['business_logo'] ?? '',
    'business_address' => $vendorInfo['business_address'] ?? '',
    'business_registration_number' => $vendorInfo['business_registration_number'] ?? '',
    'rating_average' => $vendorInfo['rating_average'] ?? 0,
    'total_sales' => $vendorInfo['total_sales'] ?? 0
];

// For vendors, get product count
$productCount = 0;
if ($userType === 'vendor' && $vendorObj && isset($vendorInfo['vendor_id'])) {
    $productCount = $vendorObj->getVendorProductCount($vendorInfo['vendor_id']);
}
?>

<div class="container">
    <div class="breadcrumb my-md">
        <a href="home-page.php">Home</a> &gt; 
        <span>My Profile</span>
    </div>
    
    <h1 class="page-title">My Profile</h1>
    
    <?php if (!empty($successMessage)): ?>
        <div class="alert success-alert">
            <i class="fas fa-check-circle"></i>
            <?php echo $successMessage; ?>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($errorMessages)): ?>
        <div class="alert alert-danger">
            <ul>
                <?php foreach ($errorMessages as $error): ?>
                    <li><?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <div class="profile-container">
        <!-- Profile Navigation -->
        <div class="profile-nav">
            <ul class="profile-nav-list">
                <li class="profile-nav-item active" data-target="profile-info">
                    <i class="fas fa-user"></i> Personal Information
                </li>
                <li class="profile-nav-item" data-target="account-settings">
                    <i class="fas fa-cog"></i> Account Settings
                </li>
                <?php if ($userType === 'vendor'): ?>
                <li class="profile-nav-item" data-target="vendor-info">
                    <i class="fas fa-store"></i> Vendor Information
                </li>
                <?php endif; ?>
            </ul>
        </div>
        
        <!-- Profile Content -->
        <div class="profile-content">
            <!-- Personal Information Section -->
            <div class="profile-section active" id="profile-info">
                <h2 class="section-title">Personal Information</h2>
                
                <form id="personal-info-form" class="profile-form" enctype="multipart/form-data">
                    <div class="profile-header">
                        <div class="profile-image-container">
                            <?php if (!empty($profileData['profile_image'])): ?>
                                <img src="<?php echo htmlspecialchars($profileData['profile_image']); ?>" alt="Profile Image" class="profile-image">
                            <?php else: ?>
                                <div class="profile-image-placeholder">
                                    <i class="fas fa-user"></i>
                                </div>
                            <?php endif; ?>
                            
                            <label for="profile_image" class="change-photo-btn">
                                <i class="fas fa-camera"></i> Change Photo
                            </label>
                            
                            <div class="profile-image-upload">
                                <input type="file" id="profile_image" name="profile_image" accept="image/*">
                            </div>
                        </div>
                        
                        <div class="profile-info-summary">
                            <h3><?php echo htmlspecialchars($user['username']); ?></h3>
                            <p class="text-muted"><?php echo htmlspecialchars($user['email']); ?></p>
                            <p class="text-muted"><?php echo ucfirst($userType); ?></p>
                            <p class="text-muted">Member since: <?php echo date('M d, Y', strtotime($user['created_at'])); ?></p>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="first_name">First Name*</label>
                            <input type="text" id="first_name" name="first_name" class="form-control" value="<?php echo htmlspecialchars($profileData['first_name']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="last_name">Last Name*</label>
                            <input type="text" id="last_name" name="last_name" class="form-control" value="<?php echo htmlspecialchars($profileData['last_name']); ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="phone_number">Phone Number*</label>
                        <input type="tel" id="phone_number" name="phone_number" class="form-control" value="<?php echo htmlspecialchars($profileData['phone_number']); ?>" required>
                    </div>
                    
                    <div class="address-section">
                        <h3 class="subsection-title">Shipping & Contact Address</h3>
                        <p class="section-description">This address will be used for shipping your orders.</p>

                        <div class="form-group">
                            <label class="form-label" for="address">Street Address</label>
                            <input type="text" id="address" name="address" class="form-control" value="<?php echo htmlspecialchars($profileData['address']); ?>">
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="city">City</label>
                                <input type="text" id="city" name="city" class="form-control" value="<?php echo htmlspecialchars($profileData['city']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="state">State/Province</label>
                                <input type="text" id="state" name="state" class="form-control" value="<?php echo htmlspecialchars($profileData['state']); ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="country">Country</label>
                                <input type="text" id="country" name="country" class="form-control" value="<?php echo htmlspecialchars($profileData['country']); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="postal_code">Postal Code</label>
                                <input type="text" id="postal_code" name="postal_code" class="form-control" value="<?php echo htmlspecialchars($profileData['postal_code']); ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="bio">Bio</label>
                        <textarea id="bio" name="bio" class="form-control" rows="4"><?php echo htmlspecialchars($profileData['bio']); ?></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Account Settings Section -->
            <div class="profile-section" id="account-settings">
                <h2 class="section-title">Account Settings</h2>
                
                <div class="account-info-card">
                    <div class="account-info-header">
                        <h3>Account Information</h3>
                    </div>
                    <div class="account-info-body">
                        <div class="info-row">
                            <div class="info-label">Email</div>
                            <div class="info-value"><?php echo htmlspecialchars($user['email']); ?></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Username</div>
                            <div class="info-value"><?php echo htmlspecialchars($user['username']); ?></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Account Type</div>
                            <div class="info-value"><?php echo ucfirst($userType); ?></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Account Status</div>
                            <div class="info-value">
                                <?php if ($user['status'] === 'active'): ?>
                                    <span class="badge badge-success">Active</span>
                                <?php elseif ($user['status'] === 'inactive'): ?>
                                    <span class="badge badge-warning">Inactive</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Banned</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <h3 class="subsection-title">Change Password</h3>
                    <form id="password-change-form" class="password-form">
                        <div class="form-group">
                            <label class="form-label" for="current_password">Current Password*</label>
                            <input type="password" id="current_password" name="current_password" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="new_password">New Password*</label>
                            <input type="password" id="new_password" name="new_password" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="confirm_password">Confirm New Password*</label>
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-key"></i> Change Password
                            </button>
                        </div>
                    </form>
                
                <h3 class="subsection-title">Notification Preferences</h3>
                <form action="" method="POST" class="notification-form">
                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="notifications[]" value="order" checked>
                            Order Updates
                        </label>
                    </div>
                    
                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="notifications[]" value="promotional" checked>
                            Promotional Offers
                        </label>
                    </div>
                    
                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="notifications[]" value="system" checked>
                            System Notifications
                        </label>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="update_notifications" class="btn btn-primary">
                            <i class="fas fa-bell"></i> Update Preferences
                        </button>
                    </div>
                </form>
            </div>
            
            <?php if ($userType === 'vendor'): ?>
                <!-- Vendor Information Section -->
                <div class="profile-section" id="vendor-info">
                    <h2 class="section-title">Vendor Information</h2>
                    
                    <div class="vendor-stats-cards">
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-star"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-value"><?php echo number_format($vendorData['rating_average'], 1); ?></div>
                                <div class="stat-label">Average Rating</div>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-shopping-cart"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-value">RM <?php echo number_format($vendorData['total_sales'], 2); ?></div>
                                <div class="stat-label">Total Sales</div>
                            </div>
                        </div>
                        
                        <?php
                        // Get product count
                        $productCountStmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE vendor_id = ?");
                        $productCountStmt->execute([$vendorInfo['vendor_id'] ?? 0]);
                        $productCount = $productCountStmt->fetchColumn();
                        ?>
                        
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-box"></i>
                            </div>
                            <div class="stat-content">
                                <div class="stat-value"><?php echo $productCount; ?></div>
                                <div class="stat-label">Active Products</div>
                            </div>
                        </div>
                    </div>
                    
                    <form id="vendor-info-form" class="vendor-form" enctype="multipart/form-data">
                        <div class="vendor-logo-container">
                            <div class="vendor-logo-wrapper">
                                <?php if (!empty($vendorData['business_logo'])): ?>
                                    <img src="<?php echo htmlspecialchars($vendorData['business_logo']); ?>" alt="Business Logo" class="vendor-logo">
                                <?php else: ?>
                                    <div class="vendor-logo-placeholder">
                                        <i class="fas fa-store"></i>
                                    </div>
                                <?php endif; ?>
                                <label for="business_logo" class="change-photo-btn">
                                    <i class="fas fa-camera"></i> Change Logo
                                </label>
                            </div>
                            <input type="file" id="business_logo" name="business_logo" accept="image/*" class="hidden">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="business_name">Business Name*</label>
                            <input type="text" id="business_name" name="business_name" class="form-control" value="<?php echo htmlspecialchars($vendorData['business_name']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="business_registration_number">Business Registration Number</label>
                            <input type="text" id="business_registration_number" name="business_registration_number" class="form-control" value="<?php echo htmlspecialchars($vendorData['business_registration_number']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="business_address">Business Address</label>
                            <input type="text" id="business_address" name="business_address" class="form-control" value="<?php echo htmlspecialchars($vendorData['business_address']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="business_description">Business Description</label>
                            <textarea id="business_description" name="business_description" class="form-control" rows="4"><?php echo htmlspecialchars($vendorData['business_description']); ?></textarea>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Changes
                            </button>
                        </div>
                    </form>
                    
                    <div class="vendor-actions">
                        <a href="OrderManagement-page.php" class="btn">
                            <i class="fas fa-boxes"></i> Manage Products
                        </a>
                        <a href="OrderManagement-page.php" class="btn">
                            <i class="fas fa-clipboard-list"></i> View Orders
                        </a>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Tab switching functionality
        const navItems = document.querySelectorAll('.profile-nav-item');
        const sections = document.querySelectorAll('.profile-section');
        
        navItems.forEach(item => {
            item.addEventListener('click', function() {
                const target = this.dataset.target;
                
                // Remove active class from all nav items and sections
                navItems.forEach(navItem => navItem.classList.remove('active'));
                sections.forEach(section => section.classList.remove('active'));
                
                // Add active class to clicked nav item and corresponding section
                this.classList.add('active');
                document.getElementById(target).classList.add('active');
            });
        });
        
        // Same for business logo
        const businessLogoInput = document.getElementById('business_logo');
        const businessLogo = document.querySelector('.vendor-logo') || document.querySelector('.vendor-logo-placeholder');
        
        if (businessLogoInput && businessLogo) {
            businessLogoInput.addEventListener('change', function() {
                const file = this.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        if (businessLogo.tagName === 'IMG') {
                            businessLogo.src = e.target.result;
                        } else {
                            const img = document.createElement('img');
                            img.src = e.target.result;
                            img.alt = 'Business Logo';
                            img.className = 'vendor-logo';
                            businessLogo.parentNode.replaceChild(img, businessLogo);
                        }
                    };
                    reader.readAsDataURL(file);
                }
            });
        }
        
        // Tabs section management - ensure current tab remains selected after form operations
        const urlParams = new URLSearchParams(window.location.search);
        const section = urlParams.get('section');
        
        if (section) {
            // Find the navigation item for this section
            const navItem = document.querySelector(`.profile-nav-item[data-target="${section}"]`);
            if (navItem) {
                // Trigger a click to activate this tab
                navItem.click();
            }
            // When handling address-section parameter
            if (section === 'address-section') {
                // Activate the profile info tab first
                const profileTab = document.querySelector('.profile-nav-item[data-target="profile-info"]');
                if (profileTab) {
                    profileTab.click();
                    
                    // Use the offset function instead of scrollIntoView
                    setTimeout(() => {
                        scrollToElementWithOffset('.address-section', 120); // 120px offset accounts for header
                    }, 100);
                }
            }
        }
    });

    // Function to scroll to element with header offset
    function scrollToElementWithOffset(elementSelector, offset = 120) {
        const element = document.querySelector(elementSelector);
        if (!element) return;
        
        const elementPosition = element.getBoundingClientRect().top;
        const offsetPosition = elementPosition + window.pageYOffset - offset;
        
        window.scrollTo({
            top: offsetPosition,
            behavior: 'smooth'
        });
    }
</script>

<script src="js/profile-forms.js"></script>

<?php include 'components/footer.php'; ?>