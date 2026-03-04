<?php
// Must be at the very top
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- Security Check: Ensure staff is logged in ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'staff') {
    // Redirect to login page if not logged in or not staff
    header('Location: login.php'); // Adjust login page name if different
    exit;
}

require_once 'components/includes/PDOconn.php'; // Ensure correct path

// Get the logged-in staff member's ID
$staff_user_id = $_SESSION['user_id'];
$staff_username = $_SESSION['username'] ?? 'Staff Member'; // Get username if stored in session

// --- Fetch Tasks Assigned to THIS Staff Member (Pending or In Progress) ---
$myTasks = [];
try {
    $tasksQuery = "SELECT task_id, title, description, status, priority, due_date, assigned_date, order_id
                   FROM staff_tasks
                   WHERE staff_id = :staff_id
                     -- *** Use lowercase and underscore status values ***
                     AND status IN ('pending', 'in_progress')
                   ORDER BY due_date ASC, priority DESC";
    $tasksStmt = $pdo->prepare($tasksQuery);
    $tasksStmt->bindParam(':staff_id', $staff_user_id, PDO::PARAM_INT);
    $tasksStmt->execute();
    $myTasks = $tasksStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error fetching staff tasks for staff ID {$staff_user_id}: " . $e->getMessage());
    // Set a session message for display?
     $_SESSION['message'] = ['type' => 'error', 'text' => 'Could not load your assigned tasks. Please try again later.'];
    // $myTasks remains empty
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard - AgriMarket</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* === ADD Core CSS === */
        /* Copy relevant styles from your admin CSS: */
        /* :root variables, body, basic layout (.container?), */
        /* .header, .table-container, table, th, td, */
        /* .btn styles, .status styles, .priority styles */
        /* Keep it simpler than admin maybe - no sidebar needed unless desired */

        :root { /* Example Variables */
            --primary-color: #2e7d32; --secondary-color: #81c784; --dark-color: #1b5e20;
            --light-color: #e8f5e9; --danger-color: #c62828; --warning-color: #f9a825;
            --info-color: #0277bd; --grey-light: #f5f5f5; --grey-dark: #555;
            --success-color: #2e7d32; --success-bg: #e8f5e9; --error-color: #c62828; --error-bg: #ffebee;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: var(--grey-light); color: #333; line-height: 1.6; }
        .container { max-width: 1200px; margin: 20px auto; padding: 0 15px; }
        .header { display: flex; justify-content: space-between; align-items: center; padding: 15px 20px; background-color: white; box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1); margin-bottom: 25px; border-radius: 5px; }
        .header h2 { color: var(--primary-color); font-size: 1.6rem; margin: 0; }
        .header a { color: var(--primary-color); text-decoration: none; font-weight: 500; }
        .header a:hover { text-decoration: underline; }
        .table-container { background-color: white; padding: 25px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1); margin-bottom: 25px; overflow-x: auto; }
        .table-container h3 { color: var(--primary-color); margin-top: 0; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid #eee; font-size: 1.2rem; }
        table { width: 100%; border-collapse: collapse; min-width: 600px; }
        table th, table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; vertical-align: middle; }
        table th { background-color: #f9f9f9; color: var(--grey-dark); font-weight: 600; white-space: nowrap; }
        table tr:hover { background-color: var(--grey-light); }
        table td.actions { text-align: center; white-space: nowrap; }
        .status { padding: 5px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: 500; display: inline-block; white-space: nowrap; }
        .status.pending { background-color: #fff3e0; color: #e65100; } /* Pending or In Progress */
        .status.approved { background-color: var(--success-bg); color: var(--success-color); } /* Completed */
        .priority-low { color: #388e3c; } .priority-medium { color: #f57c00; } .priority-high { color: #d32f2f; }
        .btn { padding: 5px 10px; border: none; border-radius: 4px; cursor: pointer; font-size: 0.85rem; transition: all 0.3s; text-decoration: none; display: inline-block; margin: 0 3px; vertical-align: middle; }
        .btn-primary { background-color: var(--secondary-color); color: white; } /* Using info for Start */
        .btn-primary:hover { background-color:rgb(188, 188, 184); }
        .btn-success { background-color: var(--success-color); color: white; }
        .btn-success:hover { background-color: var(--dark-color); }
        .message { padding: 15px; margin-bottom: 20px; border-radius: 4px; border: 1px solid transparent; font-weight: 500; }
        .message.success { color: #155724; background-color: #d4edda; border-color: #c3e6cb; }
        .message.error { color: #721c24; background-color: #f8d7da; border-color: #f5c6cb; }
        .task-description { /* Style for potentially long descriptions */
            max-height: 60px; /* Limit initial height */
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: normal; /* Allow wrapping */
            cursor: pointer; /* Indicate it's clickable */
            transition: max-height 0.3s ease-out;
        }
        .task-description.expanded {
            max-height: 500px; /* Allow full expansion */
        }
        .related-order-link { /* Style for order link */
            font-size: 0.9em;
            margin-left: 8px;
            color: var(--info-color);
            text-decoration: none;
        }
        .related-order-link:hover { text-decoration: underline; }
        .modal {
        display: none; /* This rule MUST be present and correct */
        position: fixed; /* Makes it overlay */
        z-index: 1001; /* Ensures it's on top */
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        overflow: auto; /* Enable scroll if content is long */
        background-color: rgba(0,0,0,0.5); /* Dimmed background */
        padding-top: 40px;
        padding-bottom: 40px;
        /* Add the rest of the modal styles (.modal-content, .close, etc.) */
    }
    /* Make sure .modal-content, .close etc. styles are also present */
    .modal-content { /* Basic content styling */
        background-color: #fefefe;
        margin: 3% auto;
        padding: 25px 30px;
        border: 1px solid #ddd;
        width: 90%;
        max-width: 800px; /* Or your preferred width */
        border-radius: 5px;
        box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        animation: fadeIn 0.3s;
    }
    @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
    .close { /* Style for the 'x' button */
        color: #aaa;
        float: right; /* Position it top right */
        font-size: 30px;
        font-weight: bold;
        line-height: 1;
        cursor: pointer;
        transition: color 0.2s;
    }
    .close:hover,
    .close:focus {
        color: #333;
        text-decoration: none;
    }

    </style>
</head>
<body>

    <div class="container">
        <div class="header">
            <h2>Staff Dashboard</h2>
            <div>
                <span>Welcome, <?php echo htmlspecialchars($staff_username); ?>!</span> |
                <a href="home-page.php" class="btn btn-primary" style="margin-right: 10px;">
                    <i class="fas fa-home"></i> Back to Home
                </a>
            </div>
        </div>

        <!-- Display Session Messages -->
        <?php if (isset($_SESSION['message'])): ?>
            <div class="message <?php echo $_SESSION['message']['type']; ?>">
                <?php echo htmlspecialchars($_SESSION['message']['text']); unset($_SESSION['message']); ?>
            </div>
        <?php endif; ?>

        <!-- Assigned Tasks Table -->
        <div class="table-container">
            <h3>Your Active Tasks</h3>
            <table>
                <thead>
                    <tr>
                        <th>Task Title</th>
                        <th>Description</th>
                        <th>Related Order</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Due Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($myTasks)): ?>
                        <?php foreach ($myTasks as $task): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($task['title']); ?></td>
                            <td class="task-description" title="Click to expand/collapse" onclick="this.classList.toggle('expanded')">
                                <?php echo nl2br(htmlspecialchars($task['description'] ?? 'No description')); ?>
                            </td>
                            <td>
                                <?php if (!empty($task['order_id'])): ?>
                                    <button class="btn btn-info btn-sm" onclick="openOrderDetailsModal(<?php echo $task['order_id']; ?>)" title="View Order Details">
                                        #<?php echo htmlspecialchars($task['order_id']); ?> <i class="fas fa-eye fa-xs"></i>
                                    </button>
                                <?php else: ?>
                                    N/A
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php $priorityClass = strtolower($task['priority'] ?? 'medium'); ?>
                                <span class="priority-<?php echo $priorityClass; ?>"><?php echo htmlspecialchars(ucfirst($priorityClass)); ?></span>
                            </td>
                            <td>
                                <?php // Status logic
                                    $statusValue = strtolower($task['status'] ?? 'unknown');
                                    $statusClass = 'pending'; $statusText = ucfirst($statusValue);
                                    if (in_array($statusValue, ['pending', 'in_progress', 'completed'])) { $statusClass = 'pending'; $statusText = ($statusValue === 'completed' || $statusValue === 'in_progress') ? 'in_progress' : 'pending'; }
                                ?>
                                <span class="status <?php echo $statusClass; ?>"><?php echo htmlspecialchars($statusText); ?></span>
                            </td>
                            <td><?php echo htmlspecialchars(date('d M Y', strtotime($task['due_date']))); ?></td>
                            <td class="actions">
                                <?php if ($statusValue === 'pending'): ?>
                                    <button class="btn btn-primary btn-sm" onclick="updateTaskStatus(<?php echo $task['task_id']; ?>, 'in_progress')">Start Task</button>
                                <?php endif; ?>
                                <?php if (in_array($statusValue, ['pending', 'in_progress', 'completed'])): ?>
                                    <button class="btn btn-success btn-sm" onclick="markTaskComplete(<?php echo $task['task_id']; ?>, 'completed')">Mark Complete</button>
                                <?php endif; ?>
                                <!-- No Delete/Edit for staff by default -->
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" style="text-align: center; padding: 20px;">You have no active tasks assigned.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div><!-- /Assigned Tasks Table -->

         <!-- Optional: Add a section for recently completed tasks if desired -->

    </div><!-- /container -->

    <!-- ========= ADD ORDER DETAILS MODAL ========= -->
    <div id="orderDetailsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="detailOrderHeader">Order Details</h3>
                <span class="close" onclick="closeOrderDetailsModal()">×</span>
            </div>
            <div id="orderDetailsContent">
                <div class="loading-indicator">Loading details...</div>
                <!-- Order details will be loaded here by JavaScript -->
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="closeOrderDetailsModal()">Close</button>
                <!-- Add other action buttons related to the order if needed -->
            </div>
        </div>
    </div>

    <!-- ==== JavaScript ==== -->
    <script>
        // --- Task Status Update Functions ---
        async function updateTaskStatus(taskId, newStatus) {
            const actionText = newStatus === 'in_progress' ? 'start' : (newStatus === 'completed' ? 'complete' : 'update');
            if (!confirm(`Are you sure you want to ${actionText} this task?`)) return;
            try {
                const response = await fetch('components/includes/update_task_status(staff).php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded', }, body: `task_id=${encodeURIComponent(taskId)}&new_status=${encodeURIComponent(newStatus)}` });
                let data = {}; try { data = await response.json(); } catch (e) { if (!response.ok) { const text = await response.text(); throw new Error(`Server Error ${response.status}: ${text || response.statusText}`); } throw new Error('Invalid JSON response.'); }
                if (!response.ok) throw new Error(data.message || `Server responded with status ${response.status}`);
                if (data.success) { alert(`Task marked as ${newStatus}!`); location.reload(); } else { alert('Error: ' + (data.message || 'Failed to update task status.')); }
            } catch (error) { console.error('Error updating task status:', error); alert('An error occurred: ' + error.message); }
        }

        function markTaskComplete(taskId) {
            if (!confirm('Mark this task as complete?')) return;
            fetch('components/includes/markTaskComplete.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded', }, body: 'task_id=' + encodeURIComponent(taskId) })
            .then(response => { if (!response.ok) { return response.text().then(text => { throw new Error(`Server error ${response.status}: ${text}`); }); } return response.json(); })
            .then(data => { if (data.success) { alert('Task marked as complete!'); location.reload(); } else { alert('Error: ' + (data.message || 'Failed to mark task as complete.')); } })
            .catch(error => { console.error('Error completing task:', error); alert('An error occurred: ' + error.message); });
        }

        // --- Order Details Modal Functions ---

        // Get references to modal elements (Done ONCE when the page loads)
        const orderModal = document.getElementById('orderDetailsModal');
        const orderModalContent = document.getElementById('orderDetailsContent');
        const orderModalHeader = document.getElementById('detailOrderHeader');

        // Function to close the modal
        function closeOrderDetailsModal() {
            if(orderModal) orderModal.style.display = 'none';
            if(orderModalContent) orderModalContent.innerHTML = ''; // Clear content
        }

        // Close modal if clicking outside the content area
        window.onclick = function(event) {
            if (event.target == orderModal) {
                closeOrderDetailsModal();
            }
        }

        // Function to open modal and fetch/display data
        async function openOrderDetailsModal(orderId) {
            // Ensure modal elements exist
            if (!orderModal || !orderModalContent || !orderModalHeader) {
                console.error("Modal elements not found! Check HTML IDs and JS declarations.");
                return;
            }
            if (!orderId) {
                alert("Invalid Order ID provided to function.");
                return;
            }

            // Show modal with loading state
            orderModalContent.innerHTML = '<div class="loading-indicator" style="text-align:center; padding:30px;">Loading details...</div>';
            orderModalHeader.textContent = `Loading Order #${orderId}...`;
            orderModal.style.display = 'block';

            try {
                // Fetch data from the PHP endpoint
                const response = await fetch(`components/includes/get_order_details.php?id=${orderId}`);

                if (!response.ok) {
                    const errorText = await response.text();
                    throw new Error(`HTTP error! Status: ${response.status} - ${errorText || 'Server did not provide details.'}`);
                }

                const orderData = await response.json();

                if (orderData.error) {
                     orderModalContent.innerHTML = `<div class="error-message" style="color:red; text-align:center; padding:20px;">${escapeHTML(orderData.error)}</div>`;
                     orderModalHeader.textContent = 'Error Loading Order';
                }
                else if (orderData.order_id) {
                    orderModalHeader.textContent = `Details for Order #${orderData.order_id}`;

                    // ----- Build HTML Content from orderData (orders table fields + user) -----
                    const orderStatusInfo = formatOrderStatus(orderData.order_status);
                    const paymentStatusInfo = formatPaymentStatus(orderData.payment_status);

                    let detailsHTML = `<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 15px 20px; margin-bottom: 20px;">
                        <div style="margin-bottom:10px;"><strong>Order ID:</strong><br><span>#${escapeHTML(orderData.order_id)}</span></div>
                        <div style="margin-bottom:10px;"><strong>Customer:</strong><br><span>${escapeHTML(orderData.customer_name || 'N/A')} (ID: ${escapeHTML(orderData.user_id)})</span></div>
                        <div style="margin-bottom:10px;"><strong>Order Date:</strong><br><span>${formatDateTime(orderData.created_at)}</span></div>
                        <div style="margin-bottom:10px;"><strong>Last Updated:</strong><br><span>${formatDateTime(orderData.updated_at)}</span></div>
                        <div style="margin-bottom:10px;"><strong>Order Status:</strong><br><span class="status ${orderStatusInfo.class}">${escapeHTML(orderStatusInfo.text)}</span></div>
                        <div style="margin-bottom:10px;"><strong>Payment Status:</strong><br><span class="status ${paymentStatusInfo.class}">${escapeHTML(paymentStatusInfo.text)}</span></div>
                        <div style="margin-bottom:10px;"><strong>Payment Method:</strong><br><span>${escapeHTML(orderData.payment_method || 'N/A')}</span></div>
                        <div style="margin-bottom:10px;"><strong>Total Amount:</strong><br><span>RM ${escapeHTML(parseFloat(orderData.total_amount || 0).toFixed(2))}</span></div>
                        <div style="margin-bottom:10px;"><strong>Shipping Addr. ID:</strong><br><span>${escapeHTML(orderData.shipping_address_id || 'N/A')}</span></div>
                        <div style="margin-bottom:10px;"><strong>Billing Addr. ID:</strong><br><span>${escapeHTML(orderData.billing_address_id || 'N/A')}</span></div>
                        `;
                    if (orderData.special_instructions) {
                        detailsHTML += `<div style="grid-column: 1 / -1; background-color: #f8f8f8; padding: 10px; border-radius: 3px; margin-top: 5px;"><strong>Instructions:</strong><p style="white-space: pre-wrap; margin: 5px 0 0 0;">${nl2br(escapeHTML(orderData.special_instructions))}</p></div>`;
                    }
                    detailsHTML += `</div>`; // Close the grid div

                    // ----- Inject Content into Modal -----
                    orderModalContent.innerHTML = detailsHTML;

                } else {
                    orderModalContent.innerHTML = `<div class="error-message" style="color:red; text-align:center; padding:20px;">Received incomplete data.</div>`;
                    orderModalHeader.textContent = 'Data Error';
                }

            } catch (error) {
                console.error('Failed to fetch or display order details:', error);
                orderModalContent.innerHTML = `<div class="error-message" style="color:red; text-align:center; padding:20px;">An error occurred:<br>${escapeHTML(error.message)}</div>`;
                orderModalHeader.textContent = 'Error';
            }
        }

        // --- Utility Functions ---
        function escapeHTML(str) {
    if (str === null || str === undefined) return '';
    if (typeof str !== 'string') {
        try { 
            str = JSON.stringify(str); 
        } catch (e) { 
            str = String(str); 
        }
    }
    const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
    return str.replace(/[&<>"']/g, match => map[match]);
}


         function formatDateTime(dateString) {
            if (!dateString) return 'N/A';
            try {
                const date = new Date(dateString);
                const options = { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true };
                return date.toLocaleString('en-GB', options);
            } catch (e) {
                console.error("Error formatting date:", dateString, e); // Log specific date error
                return 'Invalid Date';
            }
         }

        function formatOrderStatus(statusString) {
             if (!statusString) return { text: 'Unknown', class: 'pending' };
             let statusValue = String(statusString).toLowerCase().replace('_', '-');
             let statusClass = 'pending';
             let statusText = statusValue.charAt(0).toUpperCase() + statusValue.slice(1);
             const statusMap = {
                 'pending': { text: 'Pending', class: 'pending' },
                 'processing': { text: 'Processing', class: 'processing' },
                 'shipped': { text: 'Shipped', class: 'shipped' },
                 'delivered': { text: 'Delivered', class: 'delivered' },
                 'completed': { text: 'Completed', class: 'completed' },
                 'cancelled': { text: 'Cancelled', class: 'cancelled' }
             };
             return statusMap[statusValue] || { text: statusText, class: statusClass };
         }

          function formatPaymentStatus(statusString) {
             if (!statusString) return { text: 'Unknown', class: 'pending' };
             let statusValue = String(statusString).toLowerCase().replace('_', '-');
             let statusClass = 'pending';
             let statusText = statusValue.charAt(0).toUpperCase() + statusValue.slice(1);
             const paymentStatusMap = {
                 'pending': { text: 'Pending', class: 'pending' },
                 'paid': { text: 'Paid', class: 'paid' },
                 'failed': { text: 'Failed', class: 'failed' },
                 'refunded': { text: 'Refunded', class: 'refunded' }
             };
             // Example mapping to reuse CSS classes if specific ones don't exist
             if (statusValue === 'paid') statusClass = 'approved';
             else if (statusValue === 'failed' || statusValue === 'refunded') statusClass = 'cancelled';

             return paymentStatusMap[statusValue] || { text: statusText, class: statusClass };
          }

         function nl2br(str) {
            if (typeof str === 'string') { return str.replace(/(\r\n|\n\r|\r|\n)/g, '<br>'); }
            return str;
         }

    </script>

</body>
</html>