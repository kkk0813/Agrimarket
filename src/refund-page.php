<?php
// Must be at the very top
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- Security Check: Ensure ADMIN is logged in ---
// *** ADJUST 'admin' IF YOUR ADMIN USER TYPE IS DIFFERENT ***
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: login-page.php'); // Redirect to login page
    exit;
}

require_once 'components/includes/PDOconn.php'; // Ensure correct path

// Get admin username for header
$admin_username = $_SESSION['username'] ?? 'Admin';

// --- Fetch ONLY Cancelled Orders ---
$cancelledOrders = [];
$fetchErrorMessage = null;
try {
    // Select orders WHERE status is cancelled, join with users
    $ordersQuery = "SELECT
                       o.order_id,
                       o.user_id,
                       o.total_amount,
                       o.payment_method,
                       o.payment_status,
                       o.order_status, -- Should always be 'cancelled' here
                       o.created_at,
                       o.updated_at,
                       u.username AS customer_username
                   FROM orders o
                   LEFT JOIN users u ON o.user_id = u.user_id
                   WHERE o.order_status = 'canceled'  -- Filter specifically for cancelled orders
                   ORDER BY o.updated_at DESC"; // Show most recently cancelled first

    $ordersStmt = $pdo->prepare($ordersQuery);
    $ordersStmt->execute();
    $cancelledOrders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Database error fetching cancelled orders for refund page: " . $e->getMessage());
    $fetchErrorMessage = 'Could not load orders eligible for refund. Please try again later.';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Refund Processing - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* === ADD Core CSS (Copy from adminDashboard-page.php or similar) === */
        :root { /* Example Variables */
            --primary-color: #2e7d32; --secondary-color: #81c784; --dark-color: #1b5e20;
            --light-color: #e8f5e9; --danger-color: #c62828; --warning-color: #f9a825;
            --info-color: #0277bd; --grey-light: #f5f5f5; --grey-dark: #555;
            --success-color: #2e7d32; --success-bg: #e8f5e9; --error-color: #c62828; --error-bg: #ffebee;
            /* Add other status colors if needed */
             --cancelled-color: #c62828; --cancelled-bg: #ffebee;
             --paid-color: #2e7d32; --paid-bg: #e8f5e9;
             --refunded-color: #6a1b9a; --refunded-bg: #f3e5f5; /* Example purple for refunded */
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: var(--grey-light); color: #333; line-height: 1.6; }
        .container { max-width: 1200px; margin: 20px auto; padding: 0 15px; } /* Or match your admin layout */
         /* --- Header --- */
        .header { display: flex; justify-content: space-between; align-items: center; padding: 15px 20px; background-color: white; box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1); margin-bottom: 25px; border-radius: 5px; }
        .header h2 { color: var(--primary-color); font-size: 1.6rem; margin: 0; }
        .header .user-info { display: flex; align-items: center; gap: 15px; }
        .header a { color: var(--primary-color); text-decoration: none; font-weight: 500; }
        .header a:hover { text-decoration: underline; }
        /* --- Table --- */
        .table-container { background-color: white; padding: 25px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1); margin-bottom: 25px; overflow-x: auto; }
        .table-container h3 { color: var(--primary-color); margin-top: 0; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid #eee; font-size: 1.2rem; }
        table { width: 100%; border-collapse: collapse; min-width: 800px; /* Adjust as needed */ }
        table th, table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; vertical-align: middle; }
        table th { background-color: #f9f9f9; color: var(--grey-dark); font-weight: 600; white-space: nowrap; }
        table tr:hover { background-color: var(--grey-light); }
        table td.actions { text-align: right; white-space: nowrap; } /* Align actions right */
        /* --- Statuses --- */
        .status { padding: 5px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: 500; display: inline-block; white-space: nowrap; text-transform: capitalize; }
        .status.cancelled { background-color: var(--cancelled-bg); color: var(--cancelled-color); }
        .status.paid { background-color: var(--paid-bg); color: var(--paid-color); }
        .status.refunded { background-color: var(--refunded-bg); color: var(--refunded-color); }
        .status.pending { background-color: #fff3e0; color: #e65100; } /* Add other statuses if needed */
        /* --- Buttons --- */
        .btn { padding: 5px 10px; border: none; border-radius: 4px; cursor: pointer; font-size: 0.85rem; transition: all 0.3s; text-decoration: none; display: inline-block; margin: 0 3px; vertical-align: middle; }
        .btn-warning { background-color: var(--warning-color); color: #333; }
        .btn-warning:hover { background-color: #f59e0b; }
        .btn-info { background-color: var(--info-color); color: white; }
        .btn-info:hover { background-color: #01579b; }
        .btn-sm { padding: 3px 8px; font-size: 0.75rem; }
        .btn:disabled { opacity: 0.6; cursor: not-allowed; }
        /* --- Messages --- */
        .message { padding: 15px; margin-bottom: 20px; border-radius: 4px; border: 1px solid transparent; font-weight: 500; }
        .message.error { color: #721c24; background-color: #f8d7da; border-color: #f5c6cb; }
        .message.success { color: #155724; background-color: #d4edda; border-color: #c3e6cb; }
        .message.info { text-align: center; color: #0c5460; background-color: #d1ecf1; border-color: #bee5eb; }

    </style>
</head>
<body>

    <div class="container">
        <div class="header">
            <h2>Refund Processing</h2>
            <div class="user-info">
                <span>Welcome, <?php echo htmlspecialchars($admin_username); ?>!</span> |
                <a href="adminDashboard-page.php">Dashboard</a> | <!-- Link back to admin dashboard -->
            </div>
        </div>

        <!-- Display Session Messages (if any set during DB fetch) -->
        <?php if ($fetchErrorMessage): ?>
            <div class="message error">
                <?php echo htmlspecialchars($fetchErrorMessage); ?>
            </div>
        <?php endif; ?>

        <!-- Cancelled Orders Table -->
        <div class="table-container">
            <h3>Cancelled Orders Eligible for Refund</h3>
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Cancelled On</th> <!-- Using updated_at for cancellation time -->
                        <th>Total Amount</th>
                        <th>Payment Method</th>
                        <th>Payment Status</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($cancelledOrders)): ?>
                        <?php foreach ($cancelledOrders as $order): ?>
                        <tr>
                            <td>#<?php echo htmlspecialchars($order['order_id']); ?></td>
                            <td><?php echo htmlspecialchars($order['customer_username'] ?? 'N/A'); ?> (ID: <?php echo htmlspecialchars($order['user_id']); ?>)</td>
                            <td><?php echo htmlspecialchars(date('d M Y H:i', strtotime($order['updated_at']))); ?></td>
                            <td>RM <?php echo htmlspecialchars(number_format($order['total_amount'], 2)); ?></td>
                            <td><?php echo htmlspecialchars($order['payment_method'] ?? 'N/A'); ?></td>
                            <td>
                                <?php $p_status = strtolower($order['payment_status'] ?? 'unknown'); ?>
                                <span class="status <?php echo htmlspecialchars($p_status); ?>"><?php echo htmlspecialchars(ucfirst($p_status)); ?></span>
                            </td>
                            <td class="actions">
                                <!-- Conditional Refund Button -->
                                <?php if ($order['payment_status'] === 'paid'): // SHOW ONLY IF PAID ?>
                                    <button class="btn btn-warning btn-sm refund-button"
                                            onclick="processRefund(<?php echo $order['order_id']; ?>, this)"
                                            data-order-id="<?php echo $order['order_id']; ?>"
                                            title="Process Refund for Order #<?php echo $order['order_id']; ?>">
                                        <i class="fas fa-undo"></i> Refund
                                    </button>
                                <?php elseif ($order['payment_status'] === 'refunded'): ?>
                                    <!-- Optionally show disabled/informative state -->
                                    <span style="font-size: 0.8em; color: var(--grey-dark); margin-left: 10px;">(Already Refunded)</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" style="text-align: center; padding: 20px;">No cancelled orders requiring refund found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div><!-- /Table Container -->

    </div><!-- /container -->

    <!-- ==== JavaScript ==== -->
    <script>
        // --- Refund Processing Function ---
        async function processRefund(orderId, buttonElement) {
            if (!orderId) { alert('Invalid Order ID.'); return; }
            if (!confirm(`Process refund for Order #${orderId}?\nPayment status will be marked 'refunded'.\n\nNOTE: This only updates the status in the system. Actual fund transfer must be done manually or via your payment gateway.`)) { return; }

            // Disable button
            if (buttonElement) { buttonElement.disabled = true; buttonElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...'; }

            try {
                // *** Use the EXISTING process_refund.php script ***
                const response = await fetch('components/includes/process_refund.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded', },
                    body: `order_id=${encodeURIComponent(orderId)}`
                });

                let data;
                if (response.ok) { // Check if HTTP status is 200-299
                    try {
                        // Attempt to parse as JSON if response is OK
                        data = await response.json();
                    } catch (jsonError) {
                        // If parsing JSON fails even on OK response, treat as error
                        console.error("Failed to parse JSON response:", jsonError);
                        throw new Error('Received an invalid format from server.');
                    }
                } else {
                    // If HTTP status indicates an error (4xx, 5xx)
                    // Read the body as text to get potential error message from server
                    const errorText = await response.text();
                    // Throw an error that includes the server message
                    throw new Error(errorText || `Server error: ${response.status} ${response.statusText}`);
                }

                if (data.success) {
                    alert('Success: ' + (data.message || 'Refund status updated successfully.'));
                    // Easiest way to see change is reload
                    location.reload();

                    // // More complex UI update (optional):
                    // if(buttonElement) buttonElement.remove(); // Remove the button
                    // // Find status cell and update text/class
                    // const statusSpan = document.querySelector(`button[data-order-id="${orderId}"]`).closest('tr').querySelector('.status'); // Example selector
                    // if(statusSpan) {
                    //    statusSpan.textContent = 'Refunded';
                    //    statusSpan.className = 'status refunded';
                    // }
                } else {
                    alert('Error: ' + (data.message || 'Failed to process refund status update.'));
                    // Re-enable button
                    if (buttonElement) { buttonElement.disabled = false; buttonElement.innerHTML = '<i class="fas fa-undo"></i> Refund'; }
                }
            } catch (error) {
                console.error('Error processing refund:', error);
                alert('An error occurred: ' + error.message);
                // Re-enable button
                if (buttonElement) { buttonElement.disabled = false; buttonElement.innerHTML = '<i class="fas fa-undo"></i> Refund'; }
            }
        }

        function escapeHTML(str) {
            if (str === null || str === undefined) return '';
            if (typeof str !== 'string') {
                try { str = JSON.stringify(str); } catch (e) { str = String(str); }
            }
            const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
            return str.replace(/[&<>"']/g, match => map[match]);
        }


         // --- Add other utility functions if needed for display (like formatDateTime) ---
         function formatDateTime(dateString) {
            if (!dateString) return 'N/A';
            try { const date = new Date(dateString); const options = { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true }; return date.toLocaleString('en-GB', options); } catch (e) { return 'Invalid Date'; }
         }
         // --- Add formatPaymentStatus if you use it for complex display ---
         function formatPaymentStatus(statusString) {
             if (!statusString) return { text: 'Unknown', class: 'pending' };
             let statusValue = String(statusString).toLowerCase().replace('_', '-');
             let statusClass = statusValue; // Default class to status value itself
             let statusText = statusValue.charAt(0).toUpperCase() + statusValue.slice(1);
             // Map specific statuses if needed
             const paymentStatusMap = {
                 'pending': { text: 'Pending', class: 'pending' },
                 'paid': { text: 'Paid', class: 'paid' },
                 'failed': { text: 'Failed', class: 'failed' },
                 'refunded': { text: 'Refunded', class: 'refunded' }
             };
             // Return mapped status or default calculation
             return paymentStatusMap[statusValue] || { text: statusText, class: statusClass };
          }


    </script>

</body>
</html>