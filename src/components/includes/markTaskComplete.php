<?php
// components/includes/markTaskComplete.php

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'PDOconn.php'; // Adjust path if needed

// Set header to output JSON
header('Content-Type: application/json');

// Prepare default response
$response = ['success' => false, 'message' => 'Invalid request.'];

// --- Optional: Security Check ---
// Add checks here if needed to ensure only authorized users (admin/assigned staff) can complete
// if (!isAllowedToCompleteTask($_SESSION['user_id'], $_POST['task_id'] ?? null)) {
//      http_response_code(403);
//      $response['message'] = 'Permission denied.';
//      echo json_encode($response);
//      exit;
// }
// --------------------------------

// Validate Input
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['task_id'])) {

    $task_id = filter_input(INPUT_POST, 'task_id', FILTER_VALIDATE_INT);

    if (!$task_id) {
        http_response_code(400); // Bad Request
        $response['message'] = 'Invalid Task ID provided.';
        echo json_encode($response);
        exit;
    }

    // --- Use a Database Transaction ---
    $pdo->beginTransaction();

    try {
        // 1. Fetch the associated order_id for this task
        $orderId = null; // Default to null
        $fetchOrderSql = "SELECT order_id FROM staff_tasks WHERE task_id = :task_id";
        $fetchStmt = $pdo->prepare($fetchOrderSql);
        $fetchStmt->bindParam(':task_id', $task_id, PDO::PARAM_INT);
        $fetchStmt->execute();
        $result = $fetchStmt->fetch(PDO::FETCH_ASSOC);

        if ($result && !empty($result['order_id'])) {
            $orderId = $result['order_id']; // Store the order ID if found
        }

        // 2. Update the task status and completed_date
        $updateTaskSql = "UPDATE staff_tasks
                          SET status = 'completed', completed_date = NOW()
                          WHERE task_id = :task_id";
                          // Optional: Add AND status != 'completed' to prevent re-completing
                          // WHERE task_id = :task_id AND status != 'completed'";
        $updateTaskStmt = $pdo->prepare($updateTaskSql);
        $updateTaskStmt->bindParam(':task_id', $task_id, PDO::PARAM_INT);
        $taskUpdated = $updateTaskStmt->execute();
        $taskRowsAffected = $updateTaskStmt->rowCount();


        // 3. If task update was successful AND there's a related order_id, update the order status
        $orderUpdated = true; // Assume success if no order needs updating
        if ($taskUpdated && $taskRowsAffected > 0 && $orderId !== null) {
            // *** Make sure 'delivered' is the EXACT status string your system uses for orders ***
            $updateOrderSql = "UPDATE orders
                               SET order_status = 'delivered'
                               WHERE order_id = :order_id";
                               // Optional: Add AND order_status != 'delivered'/'cancelled'
            $updateOrderStmt = $pdo->prepare($updateOrderSql);
            $updateOrderStmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
            $orderUpdated = $updateOrderStmt->execute(); // Store success/failure
        }

        // 4. Commit or Rollback Transaction
        if ($taskUpdated && $taskRowsAffected > 0 && $orderUpdated) {
            $pdo->commit(); // Both updates were successful
            $response['success'] = true;
            $response['message'] = 'Task marked as complete';
            if ($orderId !== null) {
                $response['message'] .= ' and related order status updated to delivered.';
            }
            // Set optional session message for display after reload
            $_SESSION['message'] = ['type' => 'success', 'text' => $response['message']];
        } elseif ($taskUpdated && $taskRowsAffected == 0) {
             $pdo->rollBack(); // Roll back even if only tas    k wasn't found/updated
             $response['message'] = 'Task not found or already completed.';
             http_response_code(404); // Not Found or Bad Request
        } else {
            // Task update worked but order update failed, or task update failed
            $pdo->rollBack(); // IMPORTANT: Roll back changes if anything failed
            $response['message'] = 'Failed to update task or related order status.';
            http_response_code(500); // Internal Server Error
        }

    } catch (PDOException $e) {
        $pdo->rollBack(); // Roll back on any database exception
        error_log("Mark Task Complete Error (Task ID: {$task_id}): " . $e->getMessage());
        http_response_code(500);
        $response['message'] = 'Database error during task completion.';
    }
}

// --- Output final JSON response ---
echo json_encode($response);
exit;
?>