<?php
require_once 'components/includes/PDOconn.php'; // Ensure correct path

// --- Existing Data Fetching Logic ---
// Fetch sales data for the last 7 days
$salesDataQuery = "
    SELECT DATE(created_at) AS date, SUM(total_amount) AS total_sales
    FROM orders
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at)
    ORDER BY date ASC"; // Added ORDER BY for chart consistency
$salesDataStmt = $pdo->prepare($salesDataQuery);
$salesDataStmt->execute();
$salesData = $salesDataStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch popular products
$popularProductsQuery = "
    SELECT p.name, COUNT(oi.product_id) AS sales_count -- Use order_items alias if needed
    FROM order_items oi -- Assuming order_items table
    JOIN products p ON oi.product_id = p.product_id
    GROUP BY p.product_id, p.name -- Group by id and name
    ORDER BY sales_count DESC
    LIMIT 5";
$popularProductsStmt = $pdo->prepare($popularProductsQuery);
$popularProductsStmt->execute();
$popularProducts = $popularProductsStmt->fetchAll(PDO::FETCH_ASSOC);


// --- Fetch Top 5 Most Searched Queries (Corrected) ---
$searchResults = [];
try {
    $searchQuery = "
        SELECT search_query, COUNT(*) AS frequency
        FROM search_logs
        WHERE timestamp >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY search_query
        ORDER BY frequency DESC
        LIMIT 5";
    $searchStmt = $pdo->prepare($searchQuery);
    $searchStmt->execute();
    $searchResults = $searchStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
     error_log("Error fetching search logs: " . $e->getMessage());
}

// --- Fetch Most Clicked Products from Search ---
$mostSearchedProducts = [];
try {
    $mspQuery = "SELECT p.name AS product_name, COUNT(src.click_id) AS search_clicks
                 FROM search_result_clicks src
                 JOIN products p ON src.product_id = p.product_id -- *** ADJUST products.product_id if needed ***
                 WHERE src.product_id IS NOT NULL
                   AND src.click_timestamp >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                 GROUP BY src.product_id, p.name
                 ORDER BY search_clicks DESC
                 LIMIT 5";
    $mspStmt = $pdo->prepare($mspQuery);
    $mspStmt->execute();
    $mostSearchedProducts = $mspStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching most searched products clicked: " . $e->getMessage());
}

// --- Fetch Most Clicked Vendors from Search ---
$mostSearchedVendors = [];
try {
    $msvQuery = "SELECT u.username AS vendor_username, 
                        v.business_name AS vendor_business_name,
                        COUNT(src.click_id) AS search_clicks
                 FROM search_result_clicks src
                 JOIN users u ON src.vendor_id = u.user_id
                 JOIN vendors v ON u.user_id = v.user_id
                 WHERE src.vendor_id IS NOT NULL
                   AND u.user_type = 'vendor'
                   AND src.click_timestamp >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                 GROUP BY src.vendor_id, u.username, v.business_name
                 ORDER BY search_clicks DESC
                 LIMIT 5";
    $msvStmt = $pdo->prepare($msvQuery);
    $msvStmt->execute();
    $mostSearchedVendors = $msvStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching most searched vendors clicked: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AgriMarket Solutions - Reporting & Analytics</title> <!-- Changed Title -->

    <!-- Added Font Awesome Link -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <!-- Copied Styles from Dashboard -->
    <style>
        :root {
            --primary-color: #2e7d32;
            --secondary-color: #81c784;
            --dark-color: #1b5e20;
            --light-color: #e8f5e9;
            --danger-color: #c62828;
            --warning-color: #f9a825;
            --info-color: #0277bd;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f5f5f5;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styles */
        .sidebar {
            width: 250px;
            background-color: var(--primary-color);
            color: white;
            padding: 20px 0;
            transition: all 0.3s;
            position: fixed;
            height: 100%;
            z-index: 1;
            z-index: 1000;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            text-align: center;
        }
        
        .sidebar-header h3 {
            color: white;
            font-size: 1.3rem;
        }
        
        .sidebar-menu {
            padding: 20px 0;
        }
        
        .sidebar-menu ul {
            list-style: none;
        }
        
        .sidebar-menu li {
            margin-bottom: 5px;
        }
        
        .sidebar-menu a {
            display: block;
            padding: 10px 20px;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background-color: var(--dark-color);
        }
        
        .sidebar-menu i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        /* Main Content Styles */
        .main-content {
            flex: 1;
            margin-left: 250px; /* Make space for the fixed sidebar */
            padding: 20px;
            transition: margin-left 0.3s;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            background-color: white;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
            border-radius: 5px;
        }

        .header h2 {
            color: var(--primary-color);
        }

        /* Table and Chart Container Styles (Add if missing) */
        .chart-container, .table-container {
            background-color: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .chart-container h3, .table-container h3 {
             color: var(--primary-color);
             margin-bottom: 15px;
             padding-bottom: 10px;
             border-bottom: 1px solid #eee;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table th, table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        table th {
            background-color: #f9f9f9;
            color: #555;
            font-weight: 600;
            white-space: nowrap; /* Prevent header text wrapping */
        }

        table tr:hover {
            background-color: #f5f5f5;
        }

        /* Responsive Styles */
        @media (max-width: 768px) {
            .sidebar {
                width: 80px;
                overflow: hidden;
            }
            .sidebar-header h3, .sidebar-menu a span {
                display: none;
            }
            .sidebar-menu a {
                justify-content: center; /* Center icon when sidebar is collapsed */
                padding: 15px 5px;
            }
            .sidebar-menu i {
                margin-right: 0;
                font-size: 1.3rem; /* Make icons bigger when collapsed */
            }
            .main-content {
                margin-left: 80px;
            }
        }
         /* Add other styles from dashboard if needed (user-info, cards etc. are not used here but keep if needed elsewhere) */

    </style>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="dashboard-container">

        <!-- Added Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h3>AgriMarket Admin</h3>
            </div>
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

        <!-- Main Content for Reporting Page -->
        <div class="main-content">
            <div class="header">
                <h2>Reporting & Analytics</h2>
                <!-- You might want to add the user-info section here too if needed -->
                 <!-- <div class="user-info"> -->
                 <!--   <img src="/path/to/admin/image.jpg" alt="Admin"> -->
                 <!--   <span>Admin User</span> -->
                 <!-- </div> -->
            </div>

            <!-- Sales Chart -->
            <div class="chart-container">
                <h3>Sales in the Last 7 Days</h3>
                <canvas id="salesChart" style="max-height: 300px;"></canvas> <!-- Added max-height -->
            </div>

            <!-- Data Tables -->
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px;">

                <!-- Popular Products -->
                <div class="table-container">
                    <h3>Top 5 Popular Products</h3>
                    <?php if (!empty($popularProducts)): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Product Name</th>
                                <th>Sales Count</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($popularProducts as $product): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($product['name']); ?></td>
                                <td><?php echo htmlspecialchars($product['sales_count']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <p>No popular product data available.</p>
                    <?php endif; ?>
                </div>

                 <!-- Most Searched Queries (Existing - Corrected) -->
                 <div class="table-container">
                    <h3>Top 5 Most Searched Queries (Raw)</h3>
                     <?php if (!empty($searchResults)): ?>
                    <table>
                        <thead><tr><th>Search Query</th><th>Frequency</th></tr></thead>
                        <tbody>
                            <?php foreach ($searchResults as $search): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($search['search_query']); ?></td>
                                <td><?php echo htmlspecialchars($search['frequency']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                     <?php else: ?>
                     <p>No search data available. Ensure search logging is implemented.</p>
                     <?php endif; ?>
                </div>

                <!-- Most Searched Products (Clicked) -->
                <div class="table-container">
                    <h3>Top 5 Products Clicked from Search</h3>
                    <?php if (!empty($mostSearchedProducts)): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Product Name</th>
                                <th>Clicks from Search</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($mostSearchedProducts as $product): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($product['product_name']); ?></td>
                                <td><?php echo htmlspecialchars($product['search_clicks']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <p>No product click data available from searches. Ensure click logging is implemented.</p>
                    <?php endif; ?>
                </div>

                <!-- Most Searched Vendors (Clicked) -->
                <div class="table-container">
                    <h3>Top 5 Vendors Clicked from Search</h3>
                    <?php if (!empty($mostSearchedVendors)): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Business Name</th>
                                <th>Username</th>
                                <th>Clicks from Search</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($mostSearchedVendors as $vendor): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($vendor['vendor_business_name']); ?></td>
                                <td><?php echo htmlspecialchars($vendor['vendor_username']); ?></td>
                                <td><?php echo htmlspecialchars($vendor['search_clicks']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <p>No vendor click data available from searches. Ensure click logging is implemented.</p>
                    <?php endif; ?>
                </div>

            </div> <!-- end grid -->

            <!-- Footer (Optional - Add if needed) -->
            <footer style="text-align: center; padding-top: 30px; margin-top: 20px; border-top: 1px solid #eee; color: #666; font-size: 0.9rem;">
                <p>AgriMarket Solutions © <?php echo date('Y'); ?> | Admin Panel</p>
            </footer>

        </div> <!-- /main-content -->
    </div> <!-- /dashboard-container -->

    <script>
        const salesLabels = <?php echo json_encode(array_column($salesData, 'date')); ?>;
        const salesValues = <?php echo json_encode(array_map('floatval', array_column($salesData, 'total_sales'))); ?>; // Ensure numbers

        const salesCtx = document.getElementById('salesChart')?.getContext('2d');

        if(salesCtx && salesLabels.length > 0) { // Check if context exists and data is available
            new Chart(salesCtx, {
                type: 'line',
                data: {
                    labels: salesLabels,
                    datasets: [{
                        label: 'Sales (RM)',
                        data: salesValues,
                        backgroundColor: 'rgba(46, 125, 50, 0.2)',
                        borderColor: 'rgba(46, 125, 50, 1)',
                        borderWidth: 2,
                        tension: 0.1,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false, // Important for controlling height via CSS/style
                    scales: {
                        y: {
                            beginAtZero: true,
                            suggestedMax: 100,
                            ticks: {
                                stepSize: 10,
                                callback: function(value, index, values) {
                                    return 'RM' + value.toLocaleString();
                                }
                            }
                        }
                    },
                     plugins: {
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    let label = context.dataset.label || '';
                                    if (label) {
                                        label += ': ';
                                    }
                                    if (context.parsed.y !== null) {
                                        // Format tooltip value as currency
                                        label += 'RM' + context.parsed.y.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                                    }
                                    return label;
                                }
                            }
                        },
                        legend: {
                            position: 'bottom', // Position the legend below the chart
                            align: 'center'
                        }
                    }
                }
            });
        } else if (salesCtx) {
             // Optional: Display a message on the canvas if no data
             salesCtx.font = "16px 'Segoe UI'";
             salesCtx.fillStyle = "#888";
             salesCtx.textAlign = "center";
             salesCtx.fillText("No sales data available for the last 7 days.", salesCtx.canvas.width / 2, salesCtx.canvas.height / 2);
        }

        // Add similar JS for other charts if needed
    </script>
</body>
</html>