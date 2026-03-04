<?php
// Start session first and load required files
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'components/includes/PDOconn.php';

// AJAX Request Handler (keep the same code)
if (isset($_GET['action']) && $_GET['action'] === 'update_status') {
    // Existing AJAX handler code...
    exit;
}

// Authentication check
if (!isset($_SESSION['user_id'])) {
    header('Location: login-page.php');
    exit;
}
$userId = $_SESSION['user_id'];
$subscription = null;
$error_message = '';

// Fetch subscription data
try {
    $stmt = $pdo->prepare("SELECT * FROM user_subscriptions WHERE user_id = :user_id ORDER BY CASE status WHEN 'active' THEN 1 WHEN 'pending' THEN 2 WHEN 'unactive' THEN 3 ELSE 4 END, subscription_end_date DESC LIMIT 1");
    $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
    $stmt->execute();
    $subscription = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Database query failed.";
    error_log("Error fetching subscription: " . $e->getMessage());
}

// Format data for display
if ($subscription) {
    $subscription['subscribed_price_formatted'] = number_format($subscription['subscribed_price'] ?? 0, 2);
    $subscription['start_date_formatted'] = $subscription['subscription_start_date'] ? date('F j, Y, g:i a', strtotime($subscription['subscription_start_date'])) : 'N/A';
    $subscription['end_date_formatted'] = $subscription['subscription_end_date'] ? date('F j, Y, g:i a', strtotime($subscription['subscription_end_date'])) : 'N/A';
    $subscription['end_date_iso'] = $subscription['subscription_end_date'] ? date('c', strtotime($subscription['subscription_end_date'])) : null;
}

// Include header AFTER all data processing
include 'components/header.php';
?>

<!-- Main content wrapper -->
<div class="page-container">
    <div class="subscription-page">
        <div class="back-nav">
            <a href="javascript:history.back()" class="back-link">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>
        
        <?php if ($error_message): ?>
            <div class="alert alert-danger">
                <p><strong>Error:</strong> <?php echo htmlspecialchars($error_message); ?></p>
            </div>
        <?php elseif ($subscription): ?>
            <div class="subscription-card <?php echo htmlspecialchars(strtolower($subscription['status'])); ?>"
                id="subscription-card"
                data-subscription-id="<?php echo htmlspecialchars($subscription['subscription_id']); ?>"
                data-end-date="<?php echo htmlspecialchars($subscription['end_date_iso'] ?? ''); ?>"
                data-status="<?php echo htmlspecialchars($subscription['status']); ?>">

                <h1 class="card-title">Subscription Details</h1>

                <div class="details-grid">
                    <div class="detail-item">
                        <div class="detail-label">PLAN</div>
                        <div class="detail-value" id="sub-plan"><?php echo htmlspecialchars($subscription['plan']); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">PRICE</div>
                        <div class="detail-value" id="sub-price">RM<?php echo htmlspecialchars($subscription['subscribed_price_formatted']); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">STATUS</div>
                        <div class="detail-value">
                            <span id="sub-status" class="status-badge status-<?php echo htmlspecialchars(strtolower($subscription['status'])); ?>">
                                <?php echo htmlspecialchars(ucfirst($subscription['status'])); ?>
                            </span>
                        </div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">START DATE</div>
                        <div class="detail-value" id="sub-start"><?php echo htmlspecialchars($subscription['start_date_formatted']); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">END DATE</div>
                        <div class="detail-value" id="sub-end"><?php echo htmlspecialchars($subscription['end_date_formatted']); ?></div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-label">PAYMENT METHOD</div>
                        <div class="detail-value" id="sub-payment"><?php echo htmlspecialchars(ucfirst($subscription['payment_method'] ?? 'N/A')); ?></div>
                    </div>
                    
                    <?php if ($subscription['subscribed_commission_rate'] !== null): ?>
                    <div class="detail-item">
                        <div class="detail-label">COMMISSION RATE</div>
                        <div class="detail-value" id="sub-comm-rate"><?php echo htmlspecialchars(number_format($subscription['subscribed_commission_rate'], 2)); ?>%</div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($subscription['subscribed_max_products'] !== null): ?>
                    <div class="detail-item">
                        <div class="detail-label">MAX PRODUCTS</div>
                        <div class="detail-value" id="sub-max-prod">
                            <?php echo ($subscription['subscribed_max_products'] == -1) ? 'Unlimited' : htmlspecialchars($subscription['subscribed_max_products']); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if ($subscription['status'] === 'active' && $subscription['end_date_iso']): ?>
                    <div class="countdown-container" id="countdown-wrapper">
                        <div class="countdown-label">Time Remaining:</div>
                        <div id="countdown-timer">--:--:--:--</div>
                    </div>
                <?php elseif ($subscription['status'] !== 'active'): ?>
                    <div class="countdown-container inactive" id="countdown-wrapper">
                        <div class="countdown-label">Subscription Status:</div>
                        <div class="status-message"><?php echo htmlspecialchars(ucfirst($subscription['status'])); ?></div>
                        <?php if ($subscription['status'] === 'unactive'): ?>
                            <p class="status-info">This subscription is no longer active.</p>
                        <?php elseif ($subscription['status'] === 'pending'): ?>
                            <p class="status-info">This subscription is pending action or renewal.</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon"><i class="fas fa-receipt"></i></div>
                <h3>No Subscription Found</h3>
                <p>You do not currently have a subscription record.</p>
                <a href="Subscription-page.php" class="btn-primary">View Subscription Plans</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
/* Subscription display page styling */
.page-container {
    width: 100%;
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

.subscription-page {
    background-color: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    padding: 30px;
    margin-bottom: 30px;
}

.back-nav {
    margin-bottom: 20px;
}

.back-link {
    display: inline-flex;
    align-items: center;
    color: #555;
    text-decoration: none;
    font-size: 14px;
    transition: color 0.2s;
}

.back-link:hover {
    color: #3a7563;
}

.back-link i {
    margin-right: 5px;
}

.subscription-card {
    border-left: 5px solid #28a745;
    padding: 25px;
    background-color: #fff;
    border-radius: 6px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.subscription-card.pending {
    border-left-color: #ffc107;
}

.subscription-card.unactive, 
.subscription-card.expired {
    border-left-color: #6c757d;
    opacity: 0.9;
}

.card-title {
    font-size: 24px;
    margin-top: 0;
    margin-bottom: 30px;
    color: #333;
    border-bottom: 1px solid #eee;
    padding-bottom: 15px;
}

.details-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 25px;
    margin-bottom: 30px;
}

.detail-item {
    display: flex;
    flex-direction: column;
}

.detail-label {
    font-size: 13px;
    color: #6c757d;
    margin-bottom: 8px;
    font-weight: 600;
}

.detail-value {
    font-size: 16px;
    color: #333;
    font-weight: 500;
}

.status-badge {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 30px;
    font-size: 13px;
    font-weight: 500;
}

.status-active {
    background-color: #d4edda;
    color: #155724;
}

.status-pending {
    background-color: #fff3cd; 
    color: #856404;
}

.status-unactive, 
.status-expired {
    background-color: #e9ecef;
    color: #495057;
}

.countdown-container {
    background-color: #e8f5e9;
    border: 1px solid #c8e6c9;
    border-radius: 6px;
    padding: 20px;
    text-align: center;
    margin-top: 25px;
}

.countdown-container.inactive {
    background-color: #f8f9fa;
    border-color: #dee2e6;
}

.countdown-label {
    font-weight: 600;
    color: #28a745;
    margin-bottom: 10px;
    font-size: 15px;
}

.countdown-container.inactive .countdown-label {
    color: #6c757d;
}

#countdown-timer {
    font-family: 'Courier New', monospace;
    font-size: 36px;
    font-weight: bold;
    color: #28a745;
    letter-spacing: 2px;
}

#countdown-timer.expired {
    color: #dc3545;
}

.status-message {
    font-size: 20px;
    font-weight: 500;
    color: #6c757d;
    margin: 10px 0;
}

.status-info {
    color: #6c757d;
    margin-top: 10px;
    font-size: 14px;
}

.empty-state {
    text-align: center;
    padding: 50px 20px;
}

.empty-icon {
    font-size: 48px;
    color: #6c757d;
    margin-bottom: 20px;
}

.empty-state h3 {
    margin-bottom: 15px;
    color: #333;
}

.empty-state p {
    color: #6c757d;
    margin-bottom: 25px;
}

.btn-primary {
    display: inline-block;
    background-color: #3a7563;
    color: white;
    padding: 10px 20px;
    border-radius: 5px;
    text-decoration: none;
    font-weight: 500;
    transition: background-color 0.2s;
}

.btn-primary:hover {
    background-color: #2c5a4c;
}

.alert {
    padding: 15px;
    margin-bottom: 20px;
    border-radius: 4px;
}

.alert-danger {
    background-color: #f8d7da;
    border: 1px solid #f5c6cb;
    color: #721c24;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .details-grid {
        grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
        gap: 15px;
    }
    
    #countdown-timer {
        font-size: 28px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const countdownElement = document.getElementById('countdown-timer');
    const cardElement = document.getElementById('subscription-card');
    const countdownWrapper = document.getElementById('countdown-wrapper');
    
    if (!cardElement) return;
    
    const subscriptionId = cardElement.dataset.subscriptionId;
    const endDateString = cardElement.dataset.endDate;
    let currentStatus = cardElement.dataset.status;
    let timerInterval = null;
    
    if (!countdownElement || !endDateString || currentStatus !== 'active') {
        console.log("Countdown not initialized.");
        return;
    }
    
    const endDate = new Date(endDateString).getTime();
    
    const updateTimer = () => {
        const now = new Date().getTime();
        const distance = endDate - now;
        
        if (distance <= 0) {
            clearInterval(timerInterval);
            countdownElement.innerHTML = "Expired";
            countdownElement.classList.add('expired');
            
            if (currentStatus === 'active') {
                triggerStatusUpdate(subscriptionId);
            }
            return;
        }
        
        const days = Math.floor(distance / (1000 * 60 * 60 * 24));
        const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
        const seconds = Math.floor((distance % (1000 * 60)) / 1000);
        
        const format = (num) => String(num).padStart(2, '0');
        countdownElement.innerHTML = `${format(days)}:${format(hours)}:${format(minutes)}:${format(seconds)}`;
    };
    
    const triggerStatusUpdate = (subId) => {
        if (currentStatus !== 'active') return;
        
        const updateUrl = `SubscriptionDisplay-page.php?action=update_status`;
        
        fetch(updateUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ subscription_id: subId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                currentStatus = 'unactive';
                cardElement.dataset.status = 'unactive';
                
                const statusElement = document.getElementById('sub-status');
                if (statusElement) {
                    statusElement.textContent = 'Unactive';
                    statusElement.className = 'status-badge status-unactive';
                }
                
                cardElement.classList.remove('active');
                cardElement.classList.add('unactive');
                
                if(countdownWrapper) {
                    countdownWrapper.innerHTML = '<div class="countdown-label">Subscription Status:</div>' +
                                               '<div class="status-message">Unactive</div>' +
                                               '<p class="status-info">This subscription is no longer active.</p>';
                    countdownWrapper.classList.add('inactive');
                }
            } else {
                console.error('Failed to update status:', data.message || 'Unknown error');
                if (countdownElement) {
                    countdownElement.innerHTML = "Expired (Update Failed)";
                    countdownElement.classList.add('expired');
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            if (countdownElement) {
                countdownElement.innerHTML = "Expired (Error)";
                countdownElement.classList.add('expired');
            }
        });
    };
    
    updateTimer();
    timerInterval = setInterval(updateTimer, 1000);
});
</script>

<?php include 'components/footer.php'; ?>