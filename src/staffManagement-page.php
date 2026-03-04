<?php
// Add this line at the absolute top if not already present
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'components/includes/PDOconn.php'; // Ensure correct path

// --- Fetch Staff Members ---
$staffMembers = [];
try {
    $staffQuery = "SELECT user_id, username, email
                   FROM users
                   WHERE user_type = 'staff' AND status = 'active'
                   ORDER BY username ASC";
    $staffStmt = $pdo->prepare($staffQuery);
    $staffStmt->execute();
    $staffMembers = $staffStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error fetching staff members: " . $e->getMessage());
    // Set session message or handle appropriately
}

// --- Fetch Current/Active Tasks ---
$assignedTasks = [];
try {
    $tasksQuery = "
        SELECT t.task_id, t.title, t.status, t.priority, t.due_date, t.description, t.staff_id,
               u.username AS assigned_to_username
        FROM staff_tasks t
        JOIN users u ON t.staff_id = u.user_id
        WHERE u.user_type = 'staff' AND t.status NOT IN ('Completed', 'Cancelled')
        ORDER BY t.due_date ASC, t.priority DESC";
    $tasksStmt = $pdo->prepare($tasksQuery);
    $tasksStmt->execute();
    $assignedTasks = $tasksStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error fetching active tasks: " . $e->getMessage());
    // Set session message or handle appropriately
}

// --- Fetch Finished Tasks ---
$finishedTasks = [];
try {
    $finishedTasksQuery = "
    SELECT
        t.task_id,
        t.title,
        t.status,
        t.priority,
        t.due_date,
        COALESCE(t.completed_date, t.assigned_date) as finished_date,
        u.username AS assigned_to_username
    FROM staff_tasks t
    JOIN users u ON t.staff_id = u.user_id
    WHERE u.user_type = 'staff'
      AND t.status = 'completed'  /* Only exact match for 'completed' */
    ORDER BY finished_date DESC";
    $finishedTasksStmt = $pdo->prepare($finishedTasksQuery);
    $finishedTasksStmt->execute();
    $finishedTasks = $finishedTasksStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching finished tasks: " . $e->getMessage());
    // Set session message or handle appropriately
}

// --- Fetch Pending Orders ---
$pendingOrders = [];
try {
    // *** Adjust WHERE clause based on YOUR pending order statuses ***
    $pendingQuery = "SELECT order_id, user_id, created_at
                     FROM orders
                     WHERE order_status = 'processing' OR order_status = 'pending'
                     ORDER BY created_at ASC";
    $pendingStmt = $pdo->prepare($pendingQuery);
    $pendingStmt->execute();
    $pendingOrders = $pendingStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error fetching pending orders: " . $e->getMessage());
    if (!isset($_SESSION['message'])) {
         $_SESSION['message'] = ['type' => 'error', 'text' => 'Could not fetch pending orders for task assignment.'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AgriMarket Solutions - Staff Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* === CSS Variables === */
        :root {
            --primary-color: #2e7d32;
            --secondary-color: #81c784;
            --dark-color: #1b5e20;
            --light-color: #e8f5e9;
            --danger-color: #c62828;
            --warning-color: #f9a825;
            --info-color: #0277bd;
            --grey-light: #f5f5f5;
            --grey-dark: #555;
            --success-color: #2e7d32; /* Note: Same as primary */
            --success-bg: #e8f5e9;
            --error-color: #c62828;
            --error-bg: #ffebee;
        }

        /* === Base & Global Styles === */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        body {
            background-color: var(--grey-light);
            color: #333;
        }
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* === Sidebar Styles === */
        .sidebar {
            width: 250px;
            background-color: var(--primary-color);
            color: white;
            padding: 20px 0;
            transition: all 0.3s;
            position: fixed;
            height: 100%;
            z-index: 1000;
            overflow-y: auto;
        }
        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            text-align: center;
        }
        .sidebar-header h3 { color: white; font-size: 1.3rem; }
        .sidebar-menu { padding: 20px 0; }
        .sidebar-menu ul { list-style: none; }
        .sidebar-menu li { margin-bottom: 5px; }
        .sidebar-menu a { display: block; padding: 10px 20px; color: white; text-decoration: none; transition: all 0.3s; }
        .sidebar-menu a:hover,
        .sidebar-menu a.active { background-color: var(--dark-color); }
        .sidebar-menu i { margin-right: 10px; width: 20px; text-align: center; }

        /* === Main Content & Header Styles === */
        .main-content {
            flex-grow: 1;
            margin-left: 250px;
            padding: 25px;
            transition: margin-left 0.3s ease;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            background-color: white;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            margin-bottom: 25px;
            border-radius: 5px;
        }
        .header h2 { color: var(--primary-color); font-size: 1.6rem; }

        /* === Table & Container Styles === */
        .table-container {
            background-color: white;
            padding: 25px;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            margin-bottom: 25px;
            overflow-x: auto;
        }
        .table-header-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
            flex-wrap: wrap;
            gap: 10px;
        }
        .table-header-actions h3 { color: var(--primary-color); font-size: 1.2rem; margin: 0; }
        .table-container h3 { /* Heading within container but NOT in header actions */
            color: var(--primary-color);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
            font-size: 1.2rem;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px; /* Prevent excessive squishing */
        }
        table th,
        table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }
        table th {
            background-color: #f9f9f9;
            color: var(--grey-dark);
            font-weight: 600;
            white-space: nowrap;
        }
        table tr:hover { background-color: var(--grey-light); }
        table td:last-child { /* Often actions column */
            text-align: center;
            white-space: nowrap;
        }

        /* === Status & Priority Styles === */
        .status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            display: inline-block;
            white-space: nowrap;
        }
        .status.pending { background-color: #fff3e0; color: #e65100; }
        .status.approved { background-color: var(--success-bg); color: var(--success-color); }
        .status.rejected { background-color: var(--error-bg); color: var(--error-color); }
        .priority-low { color: #388e3c; }
        .priority-medium { color: #f57c00; }
        .priority-high { color: #d32f2f; }

        /* === Button Styles === */
        .btn {
            padding: 6px 12px; border: none; border-radius: 4px; cursor: pointer;
            font-size: 0.9rem; transition: all 0.3s; text-decoration: none;
            display: inline-block; margin: 2px; vertical-align: middle;
        }
        .btn-primary { background-color: var(--primary-color); color: white; }
        .btn-primary:hover { background-color: var(--dark-color); }
        .btn-danger { background-color: var(--danger-color); color: white; }
        .btn-danger:hover { background-color: #a02020; }
        .btn-warning { background-color: var(--warning-color); color: #333; }
        .btn-warning:hover { background-color: #e69500; }
        .btn-success { background-color: var(--success-color); color: white; }
        .btn-success:hover { background-color: var(--dark-color); } /* Consider a slightly different hover? */
        .btn-info { background-color: var(--info-color); color: white; }
        .btn-info:hover { background-color: #01579b; }
        .btn-secondary { background-color: #6c757d; color: white; }
        .btn-secondary:hover { background-color: #5a6268; }
        .btn-sm { padding: 3px 8px; font-size: 0.75rem; }
        .table-header-actions .btn i { margin-right: 5px; }

        /* === Modal Styles === */
        .modal {
            display: none; position: fixed; z-index: 1001; left: 0; top: 0;
            width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.5);
            padding-top: 60px; /* Add some space at the top */
        }
        .modal-content {
            background-color: #fefefe; margin: 5% auto; padding: 0; /* Remove padding here, add to sections */
            border: 1px solid #ddd; width: 80%; max-width: 600px;
            border-radius: 5px; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            animation: fadeIn 0.3s; display: flex; flex-direction: column;
        }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        .modal-header {
            display: flex; justify-content: space-between; align-items: center;
            padding: 15px 25px; border-bottom: 1px solid #eee;
        }
        .modal-header h3 { color: var(--primary-color); margin: 0; font-size: 1.4rem; }
        .close { color: #aaa; font-size: 30px; font-weight: bold; cursor: pointer; transition: color 0.2s; }
        .close:hover, .close:focus { color: #333; text-decoration: none; }
        .modal-body {
            padding: 25px 30px; /* Add padding here */
            overflow-y: auto;
            max-height: 65vh; /* Limit height */
        }
        .modal-footer {
            display: flex; justify-content: flex-end; align-items: center;
            padding: 15px 25px; border-top: 1px solid #eee; background-color: #f9f9f9;
            border-bottom-left-radius: inherit; border-bottom-right-radius: inherit;
        }
        .modal-footer button { margin-left: 10px; min-width: 80px; }

        /* === Form Styles === */
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; color: var(--grey-dark); }
        .form-group input[type="text"],
        .form-group input[type="email"],
        .form-group input[type="password"],
        .form-group input[type="date"],
        .form-group textarea,
        .form-group select {
            width: 100%; padding: 10px 12px; border: 1px solid #ccc;
            border-radius: 4px; font-size: 1rem; transition: border-color 0.2s;
        }
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus { border-color: var(--primary-color); outline: none; }
        .form-group textarea { resize: vertical; min-height: 80px; }
        .form-group small { display: block; margin-top: 5px; color: #666; font-size: 0.85rem; }

        /* === Message Styles === */
        .message {
            padding: 15px; margin-bottom: 20px; border-radius: 4px;
            border: 1px solid transparent; font-weight: 500;
        }
        .message.success { color: #155724; background-color: #d4edda; border-color: #c3e6cb; }
        .message.error { color: #721c24; background-color: #f8d7da; border-color: #f5c6cb; }
        #addStaffError, #editTaskError { /* Error messages inside modals */
             color: var(--danger-color); margin-top: 10px; font-weight: bold;
         }

        /* === Responsive Styles === */
        @media (max-width: 768px) {
            .sidebar { width: 80px; }
            .sidebar-header h3, .sidebar-menu a span { display: none; }
            .sidebar-menu a { justify-content: center; padding: 15px 5px; }
            .sidebar-menu i { margin-right: 0; font-size: 1.3rem; }
            .main-content { margin-left: 80px; padding: 15px; }
            .header h2 { font-size: 1.4rem; }
            .table-header-actions { flex-direction: column; align-items: flex-start; }
            .table-header-actions .btn { width: 100%; text-align: center; margin-top: 10px; }
            table { min-width: unset; }
            table td:last-child { white-space: normal; }
            .modal-content { width: 95%; margin: 10% auto; }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">

        <!-- ==== Sidebar ==== -->
        <div class="sidebar">
            <div class="sidebar-header"><h3>AgriMarket Admin</h3></div>
            <div class="sidebar-menu">
                <ul>
                    <li><a href="adminDashboard-page.php" class="active"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a></li>
                    <li><a href="staffManagement-page.php"><i class="fas fa-user-shield"></i> <span>Staff Management</span></a></li>
                    <li><a href="productCategories-page.php"><i class="fas fa-boxes"></i> <span>Product Categories</span></a></li>
                    <li><a href="websiteSettings-page.php"><i class="fas fa-cog"></i> <span>Website Settings</span></a></li>
                    <li><a href="reportingAnalytics-page.php"><i class="fas fa-chart-line"></i> <span>Reports and Analytics</span></a></li>
                    <li><a href="refund-page.php"><i class="fas fa-undo"></i> <span>Refund Processing</span></a></li>
                    
                    <!-- Add a separator line and then the home button -->
                    <li style="border-top: 1px solid rgba(255,255,255,0.1); margin-top: 15px; padding-top: 15px;"></li>
                    <li><a href="home-page.php"><i class="fas fa-home"></i> <span>Back to Home</span></a></li>
                </ul>
            </div>
        </div><!-- /Sidebar -->

        <!-- ==== Main Content ==== -->
        <div class="main-content">

            <!-- Header -->
            <div class="header">
                <h2>Staff Management</h2>
                <!-- Optional: User info can go here -->
            </div>

            <!-- Session Messages -->
            <?php if (isset($_SESSION['message'])): ?>
                <div class="message <?php echo $_SESSION['message']['type']; ?>">
                    <?php echo htmlspecialchars($_SESSION['message']['text']); unset($_SESSION['message']); ?>
                </div>
            <?php endif; ?>

            <!-- ==== Staff Members Table ==== -->
            <div class="table-container">
                <div class="table-header-actions">
                    <h3>Staff Members</h3>
                    <button class="btn btn-primary" onclick="openAddStaffModal()">
                        <i class="fas fa-plus"></i> Add New Staff
                    </button>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($staffMembers)): ?>
                            <?php foreach ($staffMembers as $staff): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($staff['username']); ?></td>
                                <td><?php echo htmlspecialchars($staff['email']); ?></td>
                                <td>
                                    <button class="btn btn-primary btn-sm" onclick="openAssignTaskModal(<?php echo htmlspecialchars($staff['user_id']); ?>)">Assign Task</button>
                                    <!-- Add Edit/Delete Staff buttons here if needed -->
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="3" style="text-align: center;">No staff members found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div><!-- /Staff Members Table -->

                        <!-- ==== Current Tasks Table ==== -->
                        <div class="table-container">
                <h3>Current Tasks</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Task Title</th>
                            <th>Assigned To</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Due Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($assignedTasks)): ?>
                            <?php foreach ($assignedTasks as $task): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($task['title']); ?></td>
                                <td><?php echo htmlspecialchars($task['assigned_to_username']); ?></td>
                                <td>
                                    <?php $priorityClass = strtolower($task['priority'] ?? 'medium'); ?>
                                    <span class="priority-<?php echo $priorityClass; ?>"><?php echo htmlspecialchars(ucfirst($priorityClass)); ?></span>
                                </td>
                                <td>
                                    <?php // Status logic
                                        $statusValue = strtolower($task['status'] ?? 'unknown');
                                        $statusClass = 'pending'; $statusText = ucfirst($statusValue);
                                        if (in_array($statusValue, ['pending', 'in progress', 'inprogress'])) { $statusClass = 'pending'; $statusText = ($statusValue === 'inprogress' || $statusValue === 'in progress') ? 'In Progress' : 'Pending'; }
                                        elseif ($statusValue === 'completed') { $statusClass = 'approved'; $statusText = 'Completed'; }
                                        elseif (in_array($statusValue, ['cancelled', 'rejected'])) { $statusClass = 'rejected'; $statusText = 'Cancelled'; }
                                    ?>
                                    <span class="status <?php echo $statusClass; ?>"><?php echo htmlspecialchars($statusText); ?></span>
                                </td>
                                <td><?php echo htmlspecialchars(date('d M Y', strtotime($task['due_date']))); ?></td>
                                <!-- === Corrected: Buttons are now INSIDE the Actions TD === -->
                                <td class="action-cell">
                                    <button class="btn btn-success btn-sm" onclick="markTaskComplete(<?php echo $task['task_id']; ?>)">Done</button>
                                    <button class="btn btn-danger btn-sm" onclick="deleteTask(<?php echo $task['task_id']; ?>)">Delete</button>
                                </td>
                                <!-- ======================================================== -->
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" style="text-align: center;">No active tasks found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div><!-- /Current Tasks Table -->

            <!-- ==== Finished Tasks Table ==== -->
            <div class="table-container">
                <h3>Finished Tasks</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Task Title</th>
                            <th>Assigned To</th>
                            <th>Final Status</th>
                            <th>Finished Date</th>
                             <th>Actions</th>
                        </tr>
                    </thead>
                     <tbody>
                        <?php if (!empty($finishedTasks)): ?>
                            <?php foreach ($finishedTasks as $task): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($task['title']); ?></td>
                                <td><?php echo htmlspecialchars($task['assigned_to_username']); ?></td>
                                <td>
                                     <?php // Status logic (copied from previous code)
                                        $statusValue = strtolower($task['status'] ?? 'unknown');
                                        $statusClass = ($statusValue === 'completed') ? 'approved' : 'rejected';
                                        $statusText = ucfirst($statusValue);
                                    ?>
                                    <span class="status <?php echo $statusClass; ?>"><?php echo htmlspecialchars($statusText); ?></span>
                                </td>
                                <td><?php echo htmlspecialchars(date('d M Y', strtotime($task['finished_date']))); ?></td>
                                <td>
                                     <button class="btn btn-danger btn-sm" onclick="deleteTask(<?php echo $task['task_id']; ?>)">Delete Permanently</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" style="text-align: center;">No finished tasks found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div><!-- /Finished Tasks Table -->

             <!-- ==== Footer ==== -->
             <footer style="text-align: center; padding-top: 30px; margin-top: 20px; border-top: 1px solid #eee; color: #666; font-size: 0.9rem;">
                <p>AgriMarket Solutions © <?php echo date('Y'); ?> | Admin Panel</p>
            </footer>

        </div> <!-- /main-content -->
    </div> <!-- /dashboard-container -->

    <!-- ==== Modals ==== -->

    <!-- Add Staff Modal -->
    <div id="addStaffModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add New Staff Member</h3>
                <span class="close" onclick="closeModal('addStaffModal')">×</span>
            </div>
            <form id="addStaffForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="newStaffUsername">Username</label>
                        <input type="text" id="newStaffUsername" name="username" required>
                    </div>
                    <div class="form-group">
                        <label for="newStaffEmail">Email</label>
                        <input type="email" id="newStaffEmail" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="newStaffPassword">Password</label>
                        <input type="password" id="newStaffPassword" name="password" required minlength="8">
                        <small>Minimum 8 characters required.</small>
                    </div>
                    <div class="form-group">
                        <label for="confirmPassword">Confirm Password</label>
                        <input type="password" id="confirmPassword" name="confirm_password" required minlength="8">
                    </div>
                    <div id="addStaffError"></div><!-- Error message placeholder -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" onclick="closeModal('addStaffModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Staff</button>
                </div>
            </form>
        </div>
    </div><!-- /Add Staff Modal -->

    <!-- Assign Task Modal -->
    <div id="assignTaskModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Assign Task</h3>
                <span class="close" onclick="closeModal('assignTaskModal')">×</span>
            </div>
            <form id="assignTaskForm">
                <div class="modal-body">
                    <input type="hidden" id="staffIdInput" name="staff_id">
                    <div class="form-group">
                        <label for="taskTitle">Task Title</label>
                        <input type="text" id="taskTitle" name="task_title" required>
                    </div>
                    <div class="form-group">
                        <label for="taskDescription">Task Description</label>
                        <textarea id="taskDescription" name="task_description" rows="4"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="orderIdSelect">Related Order (Optional)</label>
                        <select id="orderIdSelect" name="order_id">
                            <option value="">-- None --</option>
                            <?php if (!empty($pendingOrders)): ?>
                                <?php foreach ($pendingOrders as $order): ?>
                                    <option value="<?php echo $order['order_id']; ?>">
                                        Order #<?php echo htmlspecialchars($order['order_id']); ?>
                                        (Placed: <?php echo htmlspecialchars(date('d M Y', strtotime($order['created_at']))); ?>)
                                    </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="" disabled>No pending orders available</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="dueDate">Due Date</label>
                        <input type="date" id="dueDate" name="due_date" required min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="priority">Priority</label>
                        <select id="priority" name="priority" required>
                            <option value="">-- Select Priority --</option>
                            <option value="Low">Low</option>
                            <option value="Medium" selected>Medium</option>
                            <option value="High">High</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" onclick="closeModal('assignTaskModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Assign Task</button>
                </div>
            </form>
        </div>
    </div><!-- /Assign Task Modal -->

    <!-- ==== JavaScript ==== -->
    <script>
        // --- Generic Modal Functions ---
 function closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.style.display = 'none';
            // Optional: Clear errors when closing
            const errorDiv = modal.querySelector('.message.error, #editTaskError, #addStaffError');
            if (errorDiv) {
                 errorDiv.textContent = '';
                 errorDiv.style.display = 'none';
            }
        }
    }

        // Close modal on outside click
        window.onclick = function(event) {
        const assignModal = document.getElementById('assignTaskModal');
        const addModal = document.getElementById('addStaffModal');
        if (event.target == assignModal) closeModal('assignTaskModal');
        if (event.target == addModal) closeModal('addStaffModal');
    }

        // --- Add Staff Modal ---
        function openAddStaffModal() {
            document.getElementById('addStaffForm').reset();
            const errorDiv = document.getElementById('addStaffError');
            if(errorDiv) errorDiv.textContent = '';
            document.getElementById('addStaffModal').style.display = 'block';
        }

        document.getElementById('addStaffForm')?.addEventListener('submit', function(e) {
            e.preventDefault();
            const form = e.target;
            const formData = new FormData(form);
            const errorDiv = document.getElementById('addStaffError');
            const password = formData.get('password');
            const confirmPassword = formData.get('confirm_password');
            errorDiv.textContent = ''; // Clear previous errors

            if (password !== confirmPassword) {
                errorDiv.textContent = 'Passwords do not match.';
                return;
            }
            if (password.length < 8) {
                 errorDiv.textContent = 'Password must be at least 8 characters long.';
                 return;
            }

            const submitButton = form.querySelector('button[type="submit"]');
            submitButton.disabled = true;
            submitButton.textContent = 'Adding...';

            // *** Replace with your actual backend script path ***
            fetch('components/includes/addStaff.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Staff added successfully!');
                    closeModal('addStaffModal');
                    location.reload();
                } else {
                    errorDiv.textContent = 'Error: ' + (data.message || 'Could not add staff.');
                }
            })
            .catch(error => {
                console.error('Error adding staff:', error);
                errorDiv.textContent = 'An unexpected error occurred.';
            })
            .finally(() => {
                submitButton.disabled = false;
                submitButton.textContent = 'Add Staff';
            });
        });

        // --- Assign Task Modal ---
        function openAssignTaskModal(staffUserId) {
            document.getElementById('staffIdInput').value = staffUserId;
            document.getElementById('assignTaskForm').reset(); // Reset form fields
            // Optionally reset the selected order
            const orderSelect = document.getElementById('orderIdSelect');
            if(orderSelect) orderSelect.value = "";
            document.getElementById('assignTaskModal').style.display = 'block';
        }

        document.getElementById('assignTaskForm')?.addEventListener('submit', function(e) {
             e.preventDefault();
             const form = e.target;
             const formData = new FormData(form);
             const submitButton = form.querySelector('button[type="submit"]');
             submitButton.disabled = true;
             submitButton.textContent = 'Assigning...';

              // *** Replace with your actual backend script path ***
             fetch('components/includes/assign_task.php', {
                 method: 'POST',
                 body: formData
             })
             .then(response => response.json())
             .then(data => {
                 if (data.success) {
                     alert('Task assigned successfully!');
                     closeModal('assignTaskModal');
                     location.reload();
                 } else {
                     // Display error near the form or in an alert
                     alert('Error assigning task: ' + (data.message || 'Unknown error'));
                 }
             })
             .catch(error => {
                 console.error('Error assigning task:', error);
                 alert('An error occurred while assigning the task.');
             })
             .finally(() => {
                 submitButton.disabled = false;
                 submitButton.textContent = 'Assign Task';
             });
        });

        // --- Other Task Actions ---
        function markTaskComplete(taskId) {
            if (!confirm('Mark this task as complete?')) return;

            // *** Replace with your actual backend script path ***
            fetch('components/includes/markTaskComplete.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', },
                body: 'task_id=' + encodeURIComponent(taskId)
            })
            .then(response => {
                 if (!response.ok) { return response.text().then(text => { throw new Error(`Server error ${response.status}: ${text}`); }); }
                 return response.json();
            })
            .then(data => {
                if (data.success) {
                    alert('Task marked as complete!');
                    location.reload();
                } else {
                    alert('Error: ' + (data.message || 'Failed to mark task as complete.'));
                }
            })
            .catch(error => {
                console.error('Error completing task:', error);
                alert('An error occurred: ' + error.message);
            });
        }

        function deleteTask(taskId) {
            if (!confirm('Are you sure you want to delete this task? This cannot be undone.')) return;

            // *** Replace with your actual backend script path ***
            fetch('components/includes/deleteTask.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', },
                body: 'task_id=' + encodeURIComponent(taskId)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Task deleted successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + (data.message || 'Failed to delete task'));
                }
            })
            .catch(error => {
                console.error('Error deleting task:', error);
                alert('An error occurred while deleting the task.');
            });
        }
    </script>

</body>
</html>