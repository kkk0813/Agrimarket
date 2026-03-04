<?php
// Add this line at the absolute top
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once 'components/includes/PDOconn.php';

// --- Fetch data needed for the main dashboard view (cards, top 5 vendors, top 5 orders) ---
// Fetch total sales, customers, vendors, orders... (Keep these queries)
$totalSalesQuery = "SELECT SUM(total_amount) AS total_sales FROM orders"; $totalSalesStmt = $pdo->prepare($totalSalesQuery); $totalSalesStmt->execute(); $totalSales = $totalSalesStmt->fetch(PDO::FETCH_ASSOC)['total_sales'] ?? 0;
$totalCustomersQuery = "SELECT COUNT(*) AS total_customers FROM users WHERE user_type = 'customer'"; $totalCustomersStmt = $pdo->prepare($totalCustomersQuery); $totalCustomersStmt->execute(); $totalCustomers = $totalCustomersStmt->fetch(PDO::FETCH_ASSOC)['total_customers'] ?? 0;
$totalVendorsQuery = "SELECT COUNT(*) AS total_vendors FROM users WHERE user_type = 'vendor'"; $totalVendorsStmt = $pdo->prepare($totalVendorsQuery); $totalVendorsStmt->execute(); $totalVendors = $totalVendorsStmt->fetch(PDO::FETCH_ASSOC)['total_vendors'] ?? 0;
$totalOrdersQuery = "SELECT COUNT(*) AS total_orders FROM orders"; $totalOrdersStmt = $pdo->prepare($totalOrdersQuery); $totalOrdersStmt->execute(); $totalOrders = $totalOrdersStmt->fetch(PDO::FETCH_ASSOC)['total_orders'] ?? 0;

// Fetch TOP 5 recent vendors for the dashboard display
$recentVendors = [];
try {
    $recentVendorsQuery = "SELECT user_id, username, email, created_at FROM users WHERE user_type = 'vendor' ORDER BY created_at DESC LIMIT 5";
    $recentVendorsStmt = $pdo->prepare($recentVendorsQuery);
    $recentVendorsStmt->execute();
    $recentVendors = $recentVendorsStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { echo "<!-- Error fetching recent vendors: " . htmlspecialchars($e->getMessage()) . " -->"; }

// Fetch TOP 5 recent orders for the dashboard display
$recentOrders = [];
try {
    // Corrected ORDER BY clause to use created_at
    $recentOrdersQuery = "SELECT o.order_id, o.total_amount, o.order_status, u.username AS customer_name
                          FROM orders o
                          JOIN users u ON o.user_id = u.user_id
                          ORDER BY o.created_at DESC
                          LIMIT 5";
    $recentOrdersStmt = $pdo->prepare($recentOrdersQuery);
    $recentOrdersStmt->execute();
    $recentOrders = $recentOrdersStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Log the actual error for debugging
    error_log("Error fetching recent orders: " . $e->getMessage());
    echo "<!-- Error fetching recent orders. Check server logs. -->";
    // $recentOrders remains empty
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AgriMarket Solutions - Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* === Paste your full CSS block from the previous example === */
        /* Make sure it includes .modal, .modal-content, .close, .table-container, .pagination etc. */
        :root { /* CSS Variables */
            --primary-color: #2e7d32; --secondary-color: #81c784; --dark-color: #1b5e20;
            --light-color: #e8f5e9; --danger-color: #c62828; --warning-color: #f9a825;
            --info-color: #0277bd; --grey-light: #f5f5f5; --grey-dark: #555;
            --success-color: #28a745;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: var(--grey-light); color: #333; }
        .dashboard-container { display: flex; min-height: 100vh; }
        /* Sidebar Styles */
        .sidebar { width: 250px; background-color: var(--primary-color); color: white; padding: 20px 0; transition: all 0.3s; position: fixed; height: 100%; z-index: 1000; overflow-y: auto; }
        .sidebar-header { padding: 0 20px 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.2); text-align: center; }
        .sidebar-header h3 { color: white; font-size: 1.3rem; }
        .sidebar-menu { padding: 20px 0; }
        .sidebar-menu ul { list-style: none; }
        .sidebar-menu li { margin-bottom: 5px; }
        .sidebar-menu a { display: block; padding: 10px 20px; color: white; text-decoration: none; transition: all 0.3s; }
        .sidebar-menu a:hover, .sidebar-menu a.active { background-color: var(--dark-color); }
        .sidebar-menu i { margin-right: 10px; width: 20px; text-align: center; }
        /* Main Content Styles */
        .main-content { flex: 1; margin-left: 250px; padding: 20px; transition: all 0.3s; }
        .header { display: flex; justify-content: space-between; align-items: center; padding: 15px 20px; background-color: white; box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1); margin-bottom: 20px; border-radius: 5px; }
        .header h2 { color: var(--primary-color); }
        .user-info { display: flex; align-items: center; }
        .user-info img { width: 40px; height: 40px; border-radius: 50%; margin-right: 10px; }
        /* Cards Section */
        .cards { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 20px; }
        .card { background-color: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1); transition: all 0.3s; }
        .card:hover { transform: translateY(-5px); box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1); }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
        .card-header h3 { font-size: 1rem; color: #666; }
        .card-header i { font-size: 1.5rem; color: var(--primary-color); }
        .card-body h2 { font-size: 2rem; color: var(--primary-color); margin-bottom: 5px; }
        .card-body p { color: #666; font-size: 0.9rem; }
        .card.sales { border-left: 4px solid var(--primary-color); }
        .card.customers { border-left: 4px solid var(--info-color); }
        .card.vendors { border-left: 4px solid var(--warning-color); }
        .card.orders { border-left: 4px solid var(--danger-color); }
        /* Tables Section */
        .tables { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
        .table-container { background-color: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1); overflow-x: auto; }
        .table-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
        .table-header h3 { color: var(--primary-color); margin: 0; }
        /* Changed 'a' to 'button' styling */
        .table-header button.link-button { background: none; border: none; color: var(--primary-color); cursor: pointer; text-decoration: none; font-size: 0.9rem; font-weight: 500; padding: 0; }
        .table-header button.link-button:hover { text-decoration: underline; }
        table { width: 100%; border-collapse: collapse; min-width: 500px; }
        table th, table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; vertical-align: middle; }
        table th { background-color: #f9f9f9; color: var(--grey-dark); font-weight: 600; white-space: nowrap; }
        table tr:hover { background-color: var(--grey-light); }
        table td:last-child { text-align: center; white-space: nowrap; }
        .status { padding: 5px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: 500; display: inline-block; text-transform: capitalize; }
        .status.pending { background-color: #fff3e0; color: #e65100; }
        .status.approved, .status.active { background-color: #e8f5e9; color: #2e7d32; }
        .status.rejected, .status.suspended { background-color: #ffebee; color: #c62828; }
        .btn { padding: 5px 10px; border: none; border-radius: 3px; cursor: pointer; font-size: 0.8rem; transition: all 0.3s; text-decoration: none; display: inline-block; margin: 2px; }
        .btn-primary { background-color: var(--primary-color); color: white; }
        .btn-danger { background-color: var(--danger-color); color: white; }
        .btn-warning { background-color: var(--warning-color); color: #333; }
        .btn-info { background-color: var(--info-color); color: white; }
        .btn-secondary { background-color: #6c757d; color: white; }
        .btn-sm { padding: 3px 8px; font-size: 0.75rem; }
        .btn:hover { opacity: 0.9; }
        /* Chart Section */
        .chart-container { background-color: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1); margin-bottom: 20px; }
        /* Modal Styles (Keep existing) */
        .modal { display: none; position: fixed; z-index: 1001; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.5); padding-top: 40px; padding-bottom: 40px; }
        .modal-content { background-color: #fefefe; margin: 3% auto; padding: 25px 30px; border: 1px solid #ddd; width: 90%; max-width: 800px; /* Wider modal for table */ border-radius: 5px; box-shadow: 0 4px 8px rgba(0,0,0,0.2); animation: fadeIn 0.3s; }
        /* Modal for details can be narrower */
        .modal-content.details-modal { max-width: 650px; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        .modal-header { display: flex; justify-content: space-between; align-items: center; padding-bottom: 15px; border-bottom: 1px solid #eee; margin-bottom: 20px; }
        .modal-header h3 { color: var(--primary-color); margin: 0; font-size: 1.4rem; }
        .close { color: #aaa; font-size: 30px; font-weight: bold; cursor: pointer; transition: color 0.2s; }
        .close:hover, .close:focus { color: #333; text-decoration: none; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 500; color: #555; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 1rem; }
        .form-actions { display: flex; justify-content: flex-end; margin-top: 20px; padding-top: 15px; border-top: 1px solid #eee; }
        .form-actions button { margin-left: 10px; min-width: 80px; }
        /* Styles for Vendor Details Modal */
        .details-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px 25px; }
        .detail-item label { font-weight: 600; color: var(--grey-dark); display: block; margin-bottom: 3px; font-size: 0.9em; }
        .detail-item span, .detail-item p { display: block; padding: 5px 0; color: #333; }
        /* Table inside modal */
        .modal-table-container { max-height: 400px; overflow-y: auto; margin-top: 15px; }
        .loading-indicator { text-align: center; padding: 20px; color: var(--grey-dark); font-style: italic; }
        .error-message { color: var(--danger-color); font-weight: bold; text-align: center; padding: 10px; }
        /* Responsive Styles (Keep existing) */
        @media (max-width: 1200px) { .cards { grid-template-columns: repeat(2, 1fr); } .tables { grid-template-columns: 1fr; } }
        @media (max-width: 768px) { .sidebar { width: 80px; } .sidebar-header h3, .sidebar-menu a span { display: none; } .sidebar-menu a { justify-content: center; padding: 15px 5px; } .sidebar-menu i { margin-right: 0; font-size: 1.3rem; } .main-content { margin-left: 80px; padding: 15px; } .cards { grid-template-columns: 1fr; } .modal-content { width: 95%; margin: 5% auto; } }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar (Keep existing) -->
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
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h2>Admin Dashboard</h2>
            </div>

            <!-- Cards Section (Keep existing) -->
            <div class="cards">
                 <div class="card sales"><div class="card-header"><h3>Total Sales</h3><i class="fas fa-dollar-sign"></i></div><div class="card-body"><h2>RM<?php echo number_format($totalSales, 2); ?></h2></div></div>
                 <div class="card customers"><div class="card-header"><h3>Customers</h3><i class="fas fa-users"></i></div><div class="card-body"><h2><?php echo $totalCustomers; ?></h2></div></div>
                 <div class="card vendors"><div class="card-header"><h3>Vendors</h3><i class="fas fa-store"></i></div><div class="card-body"><h2><?php echo $totalVendors; ?></h2></div></div>
                 <div class="card orders"><div class="card-header"><h3>Orders</h3><i class="fas fa-shopping-cart"></i></div><div class="card-body"><h2><?php echo $totalOrders; ?></h2></div></div>
            </div>

            <!-- Tables Section -->
            <div class="tables">
                <!-- Recent Vendors Table -->
                <div class="table-container">
                    <div class="table-header">
                        <h3>Recent Vendors</h3>
                        <!-- Changed link to button trigger -->
                        <button class="link-button" onclick="openAllVendorsModal()">View All Vendors</button>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Vendor Name</th>
                                <th>Email</th>
                                <th>Registered On</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($recentVendors)): ?>
                                <?php foreach ($recentVendors as $vendor): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($vendor['username']); ?></td>
                                    <td><?php echo htmlspecialchars($vendor['email']); ?></td>
                                    <td><?php echo htmlspecialchars(date('d M Y', strtotime($vendor['created_at']))); ?></td>
                                    <td>
                                        <!-- Changed link to button trigger -->
                                        <button class="btn btn-info btn-sm" onclick="openVendorDetailsModal(<?php echo $vendor['user_id']; ?>)">
                                            <i class="fas fa-eye"></i> Details
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="4" style="text-align: center;">No recent vendors found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Recent Orders Table (Keep existing structure) -->
                <div class="table-container">
                     <div class="table-header">
                         <h3>Recent Orders</h3>
                         <button class="link-button" onclick="openAllOrdersModal()">View All Orders</button>
                     </div>
                     <table>
                         <thead>
                             <tr><th>Order ID</th><th>Customer</th><th>Amount</th><th>Status</th><th>Action</th></tr>
                         </thead>
                         <tbody>
                             <?php if (!empty($recentOrders)): ?>
                                 <?php foreach ($recentOrders as $order): ?>
                                 <tr>
                                     <td>#<?php echo htmlspecialchars($order['order_id']); ?></td>
                                     <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                     <td>RM<?php echo htmlspecialchars(number_format($order['total_amount'], 2)); ?></td>
                                     <td>
                                         <?php /* Your existing status logic */
                                             $statusValue = strtolower($order['order_status'] ?? 'unknown'); $statusClass = 'pending'; $statusText = ucfirst($statusValue);
                                             if (in_array($statusValue, ['processing', 'pending', 'awaiting payment'])) { $statusClass = 'pending'; $statusText = 'Processing'; }
                                             elseif (in_array($statusValue, ['shipped', 'delivered', 'completed'])) { $statusClass = 'approved'; $statusText = ($statusValue === 'shipped') ? 'Shipped' : 'Completed'; }
                                             elseif (in_array($statusValue, ['cancelled', 'rejected', 'failed', 'refunded'])) { $statusClass = 'rejected'; $statusText = 'Cancelled'; }
                                         ?>
                                         <span class="status <?php echo $statusClass; ?>"><?php echo htmlspecialchars($statusText); ?></span>
                                         <td>
                                            <button class="btn btn-primary btn-sm" onclick="openOrderDetailsModal(<?php echo $order['order_id']; ?>)">
                                                <i class="fas fa-eye"></i> View
                                            </button>
                                         </td>
                                     </td>
                                 </tr>
                                 <?php endforeach; ?>
                             <?php else: ?>
                                 <tr><td colspan="5" style="text-align: center;">No recent orders found.</td></tr>
                             <?php endif; ?>
                         </tbody>
                     </table>
                </div>
            </div>

            <!-- Chart Section (Keep existing) -->
            <div class="chart-container">
                 <div class="table-header"><h3>Sales Analytics</h3><div><select id="chart-period" onchange="updateChart()"><option value="week">Last 7 Days</option><option value="month" selected>Last 30 Days</option><option value="last_quarter">Last Quarter</option><option value="q1">Q1 (Jan-Mar)</option><option value="q2">Q2 (Apr-Jun)</option><option value="q3">Q3 (Jul-Sep)</option><option value="q4">Q4 (Oct-Dec)</option><option value="year">Last 12 Months</option></select></div></div>
                 <div style="height: 300px; position: relative;"><canvas id="chartCanvas" style="width: 100%; height: 100%;"></canvas></div>
            </div>

            <!-- Footer (Keep existing) -->
             <footer style="text-align: center; padding: 20px; margin-top: 20px; border-top: 1px solid #eee; color: #666; font-size: 0.9rem;"><p>AgriMarket Solutions © <?php echo date('Y'); ?> | Admin Panel</p></footer>
        </div> <!-- /main-content -->
    </div> <!-- /dashboard-container -->

    <!-- ========= MODALS ========= -->

    <!-- Modal for displaying ALL Vendors -->
    <div id="allVendorsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>All Registered Vendors</h3>
                <span class="close" onclick="closeModal('allVendorsModal')">×</span>
            </div>
            <div id="allVendorsContent">
                <div class="loading-indicator">Loading vendors...</div>
                <!-- Table will be loaded here by JavaScript -->
            </div>
            <!-- Optional: Add pagination controls here if needed -->
        </div>
    </div>

    <!-- Modal for displaying Vendor Details -->
    <div id="vendorDetailsModal" class="modal">
        <div class="modal-content details-modal"> <!-- Added details-modal class for potential specific styling -->
             <div class="modal-header">
                <h3 id="detailVendorNameHeader">Vendor Details</h3>
                <span class="close" onclick="closeModal('vendorDetailsModal')">×</span>
            </div>
             <div id="vendorDetailsContent">
                 <div class="loading-indicator">Loading details...</div>
                 <!-- Details will be loaded here by JavaScript -->
             </div>
             <div class="form-actions">
                 <button type="button" class="btn btn-secondary" onclick="closeModal('vendorDetailsModal')">Close</button>
                 <!-- Add other action buttons like Suspend, Approve etc. if needed -->
             </div>
        </div>
    </div>

    <!-- Modal for displaying ALL Orders -->
    <div id="allOrdersModal" class="modal">
        <div class="modal-content"> <!-- Can use the same width as all vendors -->
            <div class="modal-header">
                <h3>All Orders</h3>
                <span class="close" onclick="closeModal('allOrdersModal')">×</span>
            </div>
            <div id="allOrdersContent">
                <div class="loading-indicator">Loading orders...</div>
                <!-- Table will be loaded here by JavaScript -->
            </div>
            <!-- Optional: Add pagination controls here if needed -->
        </div>
    </div>

     <!-- Modal for displaying Order Details -->
    <div id="orderDetailsModal" class="modal">
        <div class="modal-content details-modal"> <!-- Can use the same width as vendor details -->
             <div class="modal-header">
                <h3 id="detailOrderHeader">Order Details</h3>
                <span class="close" onclick="closeModal('orderDetailsModal')">×</span>
            </div>
             <div id="orderDetailsContent">
                 <div class="loading-indicator">Loading details...</div>
                 <!-- Details will be loaded here by JavaScript -->
             </div>
             <div class="form-actions">
                 <button type="button" class="btn btn-secondary" onclick="closeModal('orderDetailsModal')">Close</button>
                 <!-- Add other action buttons like Mark Shipped, Cancel etc. if needed -->
             </div>
        </div>
    </div>

    <!-- ========= END MODALS ========= -->

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // --- Modal Control Functions ---
        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) modal.style.display = 'none';
        }

        // Close modal if clicking outside the content area
        window.onclick = function(event) {
            const allVendorsM = document.getElementById('allVendorsModal');
            const vendorDetailsM = document.getElementById('vendorDetailsModal');
            if (event.target == allVendorsM) closeModal('allVendorsModal');
            if (event.target == vendorDetailsM) closeModal('vendorDetailsModal');
        }

        // --- "View All Vendors" Modal Logic ---
        async function openAllVendorsModal() {
            const modal = document.getElementById('allVendorsModal');
            const contentDiv = document.getElementById('allVendorsContent');
            contentDiv.innerHTML = '<div class="loading-indicator">Loading vendors...</div>'; // Show loading
            modal.style.display = 'block';

            try {
                const response = await fetch('components/includes/get_all_vendors.php');
                if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
                const vendors = await response.json(); // Expecting JSON array

                if (vendors.error) {
                    contentDiv.innerHTML = `<div class="error-message">${vendors.error}</div>`;
                } else if (vendors.length > 0) {
                    let tableHTML = `
                        <div class="modal-table-container">
                            <table>
                                <thead>
                                    <tr><th>Username</th><th>Email</th><th>Registered On</th><th>Status</th><th>Action</th></tr>
                                </thead>
                                <tbody>`;
                    vendors.forEach(vendor => {
                        // Determine status class (you'll need to adjust this based on your actual statuses)
                        let statusClass = (vendor.status || 'pending').toLowerCase();
                        if (!['pending', 'approved', 'active', 'rejected', 'suspended'].includes(statusClass)) {
                            statusClass = 'pending';
                        }
                        let statusText = vendor.status ? vendor.status.charAt(0).toUpperCase() + vendor.status.slice(1) : 'Pending';

                        tableHTML += `
                            <tr>
                                <td>${escapeHTML(vendor.username || '')}</td>
                                <td>${escapeHTML(vendor.email || '')}</td>
                                <td>${formatDate(vendor.created_at)}</td>
                                <td><span class="status ${statusClass}">${escapeHTML(statusText)}</span></td>
                                <td>
                                    <button class="btn btn-info btn-sm" onclick="openVendorDetailsModalFromList(${vendor.user_id})">
                                        <i class="fas fa-eye"></i> Details
                                    </button>
                                    <!-- Add other actions for the full list if needed -->
                                </td>
                            </tr>`;
                    });
                    tableHTML += `</tbody></table></div>`;
                    contentDiv.innerHTML = tableHTML;
                } else {
                    contentDiv.innerHTML = '<div class="loading-indicator">No vendors found.</div>';
                }
            } catch (error) {
                console.error('Failed to fetch vendors:', error);
                contentDiv.innerHTML = `<div class="error-message">Error loading vendors. Please try again later.</div>`;
            }
        }

        // --- "View Vendor Details" Modal Logic ---
        async function openVendorDetailsModal(vendorId) {
            const modal = document.getElementById('vendorDetailsModal');
            const contentDiv = document.getElementById('vendorDetailsContent');
            const header = document.getElementById('detailVendorNameHeader');
            contentDiv.innerHTML = '<div class="loading-indicator">Loading details...</div>'; // Show loading
            header.textContent = 'Vendor Details'; // Reset header
            modal.style.display = 'block';

            try {
                // ** IMPORTANT: Create this PHP script **
                const response = await fetch(`components/includes/get_vendor_details.php?id=${vendorId}`);
                if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
                const vendor = await response.json(); // Expecting JSON object

                if (vendor.error) {
                     contentDiv.innerHTML = `<div class="error-message">${vendor.error}</div>`;
                } else if (vendor.user_id) {
                    header.textContent = `Details for ${escapeHTML(vendor.username || '')}`;

                    // Determine status class
                    let statusClass = (vendor.status || 'pending').toLowerCase();
                    if (!['pending', 'approved', 'active', 'rejected', 'suspended'].includes(statusClass)) {
                         statusClass = 'pending';
                    }
                     let statusText = vendor.status ? vendor.status.charAt(0).toUpperCase() + vendor.status.slice(1) : 'Pending';

                    // Build HTML for details grid (Add more fields as needed)
                    let detailsHTML = `
                        <div class="details-grid">
                            <div class="detail-item"><label>Vendor ID</label><span>${vendor.user_id}</span></div>
                            <div class="detail-item"><label>Username</label><span>${escapeHTML(vendor.username || '')}</span></div>
                            <div class="detail-item"><label>Email</label><span>${escapeHTML(vendor.email || '')}</span></div>
                            <div class="detail-item"><label>Registered On</label><span>${formatDateTime(vendor.created_at)}</span></div>
                            <div class="detail-item"><label>Status</label><span class="status ${statusClass}">${escapeHTML(statusText)}</span></div>
                            <!-- Add more fields here using vendor.column_name -->
                            <!-- Example: -->
                            <!-- <div class="detail-item"><label>Business Name</label><span>${escapeHTML(vendor.business_name || 'N/A')}</span></div> -->
                            <!-- <div class="detail-item" style="grid-column: 1 / -1;"><label>Address</label><p>${escapeHTML(vendor.address || 'N/A').replace(/\n/g, '<br>')}</p></div> -->
                        </div>`;
                    contentDiv.innerHTML = detailsHTML;
                } else {
                     contentDiv.innerHTML = `<div class="error-message">Vendor details not found.</div>`;
                }

            } catch (error) {
                console.error('Failed to fetch vendor details:', error);
                contentDiv.innerHTML = `<div class="error-message">Error loading details. Please try again later.</div>`;
            }
        }

        // Helper function if clicking details from the "All Vendors" modal
        function openVendorDetailsModalFromList(vendorId) {
            closeModal('allVendorsModal'); // Close the list modal first
            openVendorDetailsModal(vendorId); // Then open the details modal
        }

        // --- Utility Functions ---
        function escapeHTML(str) {
            if (str === null || str === undefined) return '';
            return String(str).replace(/[&<>"']/g, function (match) {
                return {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#39;'
                }[match];
            });
        }

        function formatDate(dateString) { // Format YYYY-MM-DD HH:MM:SS to d M Y
            if (!dateString) return 'N/A';
            try {
                const date = new Date(dateString);
                return date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
            } catch (e) { return 'Invalid Date'; }
        }
         function formatDateTime(dateString) { // Format YYYY-MM-DD HH:MM:SS to d M Y, H:i
            if (!dateString) return 'N/A';
            try {
                const date = new Date(dateString);
                return date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: false });
            } catch (e) { return 'Invalid Date'; }
        }

        // --- NEW: Format Order Status ---
        function formatOrderStatus(statusString) {
             if (!statusString) return { text: 'Unknown', class: 'pending' };
             let statusValue = String(statusString).toLowerCase();
             let statusClass = 'pending'; // Default class
             let statusText = statusValue.charAt(0).toUpperCase() + statusValue.slice(1); // Default display text

             if (['processing', 'pending', 'awaiting payment'].includes(statusValue)) { statusClass = 'pending'; statusText = 'Processing'; }
             else if (['shipped', 'delivered', 'completed'].includes(statusValue)) { statusClass = 'approved'; statusText = (statusValue === 'shipped') ? 'Shipped' : 'Completed'; }
             else if (['cancelled', 'rejected', 'failed', 'refunded'].includes(statusValue)) { statusClass = 'rejected'; statusText = 'Cancelled'; }
             // Add more specific statuses if needed

             return { text: statusText, class: statusClass };
         }

                 // --- NEW: Order Modal Logic ---
        async function openAllOrdersModal() {
            const modal = document.getElementById('allOrdersModal');
            const contentDiv = document.getElementById('allOrdersContent');
            contentDiv.innerHTML = '<div class="loading-indicator">Loading orders...</div>'; // Show loading
            modal.style.display = 'block';

            try {
                // ** IMPORTANT: Create this PHP script **
                const response = await fetch('components/includes/get_all_orders.php');
                if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
                const orders = await response.json(); // Expecting JSON array

                if (orders.error) {
                    contentDiv.innerHTML = `<div class="error-message">${escapeHTML(orders.error)}</div>`;
                } else if (orders.length > 0) {
                    let tableHTML = `
                        <div class="modal-table-container">
                            <table>
                                <thead>
                                    <tr><th>Order ID</th><th>Customer</th><th>Amount</th><th>Date</th><th>Status</th><th>Action</th></tr>
                                </thead>
                                <tbody>`;
                    orders.forEach(order => {
                        const statusInfo = formatOrderStatus(order.order_status); // Use helper
                        tableHTML += `
                            <tr>
                                <td>#${escapeHTML(order.order_id || '')}</td>
                                <td>${escapeHTML(order.customer_name || 'N/A')}</td>
                                <td>RM${escapeHTML(parseFloat(order.total_amount || 0).toFixed(2))}</td>
                                <td>${formatDate(order.order_date)}</td>
                                <td><span class="status ${statusInfo.class}">${escapeHTML(statusInfo.text)}</span></td>
                                <td>
                                    <button class="btn btn-primary btn-sm" onclick="openOrderDetailsModalFromList(${order.order_id})">
                                        <i class="fas fa-eye"></i> View
                                    </button>
                                </td>
                            </tr>`;
                    });
                    tableHTML += `</tbody></table></div>`;
                    contentDiv.innerHTML = tableHTML;
                } else {
                    contentDiv.innerHTML = '<div class="loading-indicator">No orders found.</div>';
                }
            } catch (error) {
                console.error('Failed to fetch orders:', error);
                contentDiv.innerHTML = `<div class="error-message">Error loading orders. Please try again later.</div>`;
            }
        }

        async function openOrderDetailsModal(orderId) {
            const modal = document.getElementById('orderDetailsModal');
            const contentDiv = document.getElementById('orderDetailsContent');
            const header = document.getElementById('detailOrderHeader');
            contentDiv.innerHTML = '<div class="loading-indicator">Loading details...</div>';
            header.textContent = 'Order Details';
            modal.style.display = 'block';

            try {
                const response = await fetch(`components/includes/get_order_details.php?id=${orderId}`);
                if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
                const order = await response.json(); // Receives order details (with total_amount) and items (with base_price as price_per_unit)
                console.log("Received Order Data:", order); // Keep for debugging

                if (order.error) {
                     contentDiv.innerHTML = `<div class="error-message">${escapeHTML(order.error)}</div>`;
                } else if (order.order_id) {
                    header.textContent = `Details for Order #${order.order_id}`;
                    const statusInfo = formatOrderStatus(order.order_status);

                    // --- Construct Shipping Address (No change needed here) ---
                    let shippingAddressHTML = 'N/A';
                    if (order.shipping_address_id && order.street_address) {
                        shippingAddressHTML = `
                            ${escapeHTML(order.recipient_name || '')}<br>
                            ${escapeHTML(order.street_address || '')}<br>
                            ${escapeHTML(order.city || '')}, ${escapeHTML(order.state || '')} ${escapeHTML(order.postal_code || '')}<br>
                            ${escapeHTML(order.country || '')}
                            ${order.shipping_phone_number ? '<br>Tel: ' + escapeHTML(order.shipping_phone_number) : ''}
                        `;
                    }
                    // --- END: CONSTRUCT SHIPPING ADDRESS ---

                    const orderDateFormatted = order.created_at ? formatDateTime(order.created_at) : 'N/A';

                    // Build HTML for order details grid (No change needed here)
                    let detailsHTML = `
                        <div class="details-grid">
                            <div class="detail-item"><label>Order ID</label><span>#${order.order_id}</span></div>
                            <div class="detail-item"><label>Customer</label><span>${escapeHTML(order.customer_name || 'N/A')}</span></div>
                            <div class="detail-item"><label>Order Date</label><span>${orderDateFormatted}</span></div>
                            <div class="detail-item"><label>Status</label><span class="status ${statusInfo.class}">${escapeHTML(statusInfo.text)}</span></div>
                            <div class="detail-item"><label>Total Amount</label><span>RM${escapeHTML(parseFloat(order.total_amount || 0).toFixed(2))}</span></div>
                            <div class="detail-item" style="grid-column: 1 / -1;"><label>Shipping Address</label><p>${shippingAddressHTML}</p></div>
                        </div>`;

                    // Build HTML for order items table
                    if (order.items && order.items.length > 0) {
                        detailsHTML += `<div class="order-items-table"><h4>Order Items</h4><table><thead><tr><th>Product</th><th>Quantity</th><th>Price Per Unit</th><th>Subtotal</th></tr></thead><tbody>`;

                        order.items.forEach(item => {

                            detailsHTML += `
                                <tr>
                                    <td>${escapeHTML(item.product_name || 'N/A')}</td>
                                    <td>${escapeHTML(item.quantity || 0)}</td>
                                    <td>RM${escapeHTML(parseFloat(item.price_per_unit || 0).toFixed(2))}</td>
                                    <td>RM${escapeHTML(parseFloat(order.total_amount || 0).toFixed(2))}</td>
                                </tr>`;
                        });
                        detailsHTML += `</tbody></table></div>`;
                    } else {
                         detailsHTML += `<p>No items found for this order.</p>`;
                    }

                    contentDiv.innerHTML = detailsHTML;
                } else {
                     contentDiv.innerHTML = `<div class="error-message">Order details not found.</div>`;
                }

            } catch (error) {
                console.error('Failed to fetch order details:', error);
                contentDiv.innerHTML = `<div class="error-message">Error loading details. Please try again later.</div>`;
            }
        }

         // Helper function if clicking details from the "All Orders" modal
         function openOrderDetailsModalFromList(orderId) {
            closeModal('allOrdersModal'); // Close the list modal first
            openOrderDetailsModal(orderId); // Then open the details modal
        }

        // --- Chart.js Logic (Keep existing) ---
        let salesChart = null;
        function renderChart(chartLabels, chartData) { /* ... Keep your existing renderChart function ... */
            const ctx = document.getElementById('chartCanvas')?.getContext('2d'); if (!ctx) { console.error("Chart canvas not found!"); return; }
            const chartConfig = { type: 'line', data: { labels: chartLabels, datasets: [{ label: 'Sales (RM)', data: chartData, backgroundColor: 'rgba(46, 125, 50, 0.2)', borderColor: 'rgba(46, 125, 50, 1)', borderWidth: 2, tension: 0.1, fill: true }] }, options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, suggestedMax: 100, ticks: { stepSize: 10, callback: value => 'RM' + value.toLocaleString() } } }, plugins: { tooltip: { callbacks: { label: context => `${context.dataset.label || ''}: RM${context.parsed.y.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}` } } } } };
            if (salesChart) { salesChart.data = chartConfig.data; salesChart.options = chartConfig.options; salesChart.update(); } else { salesChart = new Chart(ctx, chartConfig); }
         }
         async function updateChart() { /* ... Keep your existing updateChart function ... */
            const period = document.getElementById('chart-period')?.value || 'month'; const chartContainer = document.getElementById('sales-chart'); if(chartContainer) chartContainer.style.opacity = '0.5';
            try { const response = await fetch(`components/includes/get_sales_data.php?period=${period}`); if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`); const salesData = await response.json(); if (salesData.error) { console.error("Error fetching sales data:", salesData.error); renderChart([], []); } else { renderChart(salesData.labels, salesData.data); } } catch (error) { console.error('Failed to fetch/process sales data:', error); renderChart([], []); } finally { if(chartContainer) chartContainer.style.opacity = '1'; }
         }
         window.onload = function() { updateChart(); };

    </script>
</body>
</html>