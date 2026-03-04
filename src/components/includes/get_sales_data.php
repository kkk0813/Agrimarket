<?php
require_once 'PDOconn.php'; // Adjust path if needed

header('Content-Type: application/json');

$period = $_GET['period'] ?? 'month'; // Default to month if not set

$labels = [];
$data = [];
$today = new DateTime();
$currentYear = $today->format('Y');

// --- Default Settings (can be overridden below) ---
$endDate = $today->format('Y-m-d 23:59:59'); // Default end date
$intervalFormat = 'Y-m-d'; // Default grouping format (daily)
$sqlDateFormat = '%Y-%m-%d'; // SQL format for grouping
$phpLabelFormat = 'd M';    // PHP format for display labels
$groupByClause = "DATE(o.created_at)";
$startDateObj = null;       // Will hold DateTime object for start
$endDateObj = null;         // Will hold DateTime object for end
$isQuarterView = false;     // Flag for specific quarter logic

try {
    // --- Determine Date Range and Aggregation based on Period ---
    if ($period === 'week') {
        $startDateObj = (new DateTime())->modify('-6 days')->setTime(0, 0, 0);
        $endDateObj = new DateTime(); // Today
        $currentDate = clone $startDateObj;
        // Generate daily labels for the week
        while ($currentDate <= $endDateObj) {
            $labels[] = $currentDate->format($phpLabelFormat);
            $data[$currentDate->format($intervalFormat)] = 0;
            $currentDate->modify('+1 day');
        }
    } elseif ($period === 'month') {
        $startDateObj = (new DateTime())->modify('-29 days')->setTime(0, 0, 0);
        $endDateObj = new DateTime(); // Today
        $currentDate = clone $startDateObj;
        // Generate daily labels for the month
        while ($currentDate <= $endDateObj) {
            $labels[] = $currentDate->format($phpLabelFormat);
            $data[$currentDate->format($intervalFormat)] = 0;
            $currentDate->modify('+1 day');
        }
    } elseif ($period === 'last_quarter') {
        $isQuarterView = true;
        // Calculate previous quarter dates (same logic as before)
        $currentMonth = (int)$today->format('n');
        $currentQuarter = ceil($currentMonth / 3);
        $previousQuarter = $currentQuarter - 1;
        $yearOfPreviousQuarter = (int)$currentYear;

        if ($previousQuarter == 0) {
            $previousQuarter = 4;
            $yearOfPreviousQuarter--;
        }

        if ($previousQuarter == 1) { $startMonth = 1; $endMonth = 3; }
        elseif ($previousQuarter == 2) { $startMonth = 4; $endMonth = 6; }
        elseif ($previousQuarter == 3) { $startMonth = 7; $endMonth = 9; }
        else { $startMonth = 10; $endMonth = 12; } // Quarter 4

        $startDateObj = new DateTime("$yearOfPreviousQuarter-$startMonth-01");
        $endDateObj = new DateTime("$yearOfPreviousQuarter-$endMonth-01");
        $endDateObj->modify('last day of this month');

    } elseif ($period === 'q1') {
        $isQuarterView = true;
        $startDateObj = new DateTime("$currentYear-01-01");
        $endDateObj = new DateTime("$currentYear-03-31");
    } elseif ($period === 'q2') {
        $isQuarterView = true;
        $startDateObj = new DateTime("$currentYear-04-01");
        $endDateObj = new DateTime("$currentYear-06-30");
    } elseif ($period === 'q3') {
        $isQuarterView = true;
        $startDateObj = new DateTime("$currentYear-07-01");
        $endDateObj = new DateTime("$currentYear-09-30");
    } elseif ($period === 'q4') {
        $isQuarterView = true;
        $startDateObj = new DateTime("$currentYear-10-01");
        $endDateObj = new DateTime("$currentYear-12-31");
    } elseif ($period === 'year') {
        $startDateObj = (new DateTime())->modify('-11 months')->modify('first day of this month')->setTime(0, 0, 0);
        $endDateObj = new DateTime(); // End of today
        $groupByClause = "DATE_FORMAT(o.created_at, '%Y-%m')"; // Group by month
        $intervalFormat = 'Y-m'; // Key format
        $sqlDateFormat = '%Y-%m'; // SQL format
        $phpLabelFormat = 'M Y'; // PHP label format e.g., Apr 2023

        $currentDate = clone $startDateObj;
        // Generate monthly labels for the year
        while ($currentDate <= $endDateObj) {
            $labels[] = $currentDate->format($phpLabelFormat);
            $data[$currentDate->format($intervalFormat)] = 0;
            $currentDate->modify('+1 month');
        }
    } else {
        throw new Exception("Invalid period specified.");
    }


    // --- Setup for Quarter Views (Weekly Aggregation) ---
    if ($isQuarterView) {
        $intervalFormat = 'Y-W'; // Format for week number (e.g., 2023-15)
        $sqlDateFormat = '%x-%v'; // SQL format: %x = Year for week number, %v = Week (01-53), Monday is first day
        $phpLabelFormat = 'M W'; // Custom label format e.g., "Apr W15"
        $groupByClause = "DATE_FORMAT(o.created_at, '$sqlDateFormat')";

        // Generate weekly labels for the quarter
        $currentWeek = clone $startDateObj;
        while ($currentWeek <= $endDateObj) {
             $weekNum = $currentWeek->format('W'); // Get week number
             $monthAbbr = $currentWeek->format('M'); // Get month abbreviation
             $label = $monthAbbr . " W" . $weekNum;
             $isoWeekYear = $currentWeek->format($intervalFormat); // YYYY-WW format for key

             // Add label only if it's not already there (handles month change mid-week)
             if (!isset($data[$isoWeekYear])) {
                 $labels[] = $label;
                 $data[$isoWeekYear] = 0; // Initialize data point using YYYY-WW key
             }
             // Always advance by one week based on the start date, not just the label
             $currentWeek->modify('+1 week');
         }
         // Ensure the very last week is included if the end date falls within it and wasn't added
         $lastWeekLabelKey = $endDateObj->format($intervalFormat);
         if (!isset($data[$lastWeekLabelKey])) {
             $weekNum = $endDateObj->format('W');
             $monthAbbr = $endDateObj->format('M');
             $label = $monthAbbr . " W" . $weekNum;
             if (!in_array($label, $labels)) $labels[] = $label; // Add label if truly new
             $data[$lastWeekLabelKey] = 0;
         }
    }

    // --- Finalize Date Strings for Query ---
    if (!$startDateObj || !$endDateObj) {
        throw new Exception("Start or End date not properly set for period: $period");
    }
    // Ensure time component is set for accurate BETWEEN query
    $startDate = $startDateObj->format('Y-m-d 00:00:00');
    $endDate = $endDateObj->format('Y-m-d 23:59:59');

    // --- Database Query ---
    $query = "SELECT SUM(o.total_amount) AS sales,
                     DATE_FORMAT(o.created_at, :sqlDateFormat) AS date_group
              FROM orders o
              WHERE o.created_at BETWEEN :startDate AND :endDate
                AND o.payment_status = 'paid' -- Consider only paid orders for sales
              GROUP BY date_group
              ORDER BY date_group ASC"; // Important to order for correct mapping

    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':startDate', $startDate);
    $stmt->bindParam(':endDate', $endDate);
    $stmt->bindParam(':sqlDateFormat', $sqlDateFormat);
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Map results to the data array (using the appropriate date key format)
    foreach ($results as $row) {
        $dateKey = $row['date_group'];
        if (isset($data[$dateKey])) {
            $data[$dateKey] = (float)$row['sales'];
        }
        // Log unexpected date keys if necessary for debugging
        // else { error_log("Warning: Date key mismatch - SQL returned '$dateKey'"); }
    }

    // Final data array should be just the values in the correct order of labels
    // Note: The order relies on the keys being generated chronologically AND the SQL ORDER BY
    $finalData = array_values($data); // Extract values in the order keys were added

    echo json_encode(['labels' => $labels, 'data' => $finalData]);


} catch (PDOException $e) {
    error_log("Database Error: " . $e->getMessage()); // Log actual error
    echo json_encode(['error' => 'Database error fetching sales data.']);
} catch (Exception $e) {
     error_log("General Error: " . $e->getMessage()); // Log actual error
    echo json_encode(['error' => 'Error processing sales data request: ' . $e->getMessage()]);
}
?>