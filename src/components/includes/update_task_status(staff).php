<?php
// components/includes/update_task_status(staff).php

// Must be at the very top
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');
require_once 'PDOconn.php';

// --- Security Check ---
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'staff') {
    error_log("Unauthorized access attempt to update_task_status(staff).php"); // Log attempt
    echo json_encode(['success' => false, 'message' => 'Unauthorized access. Please log in.']);
    exit;
}

// --- Get Input Data ---
$taskId = $_POST['task_id'] ?? null;
$newStatus = $_POST['new_status'] ?? null;
$staffId = $_SESSION['user_id'];

// --- Log initial input ---
error_log("update_task_status(staff).php - Received: task_id=$taskId, new_status=$newStatus, staff_id=$staffId");

// --- Validate Input ---
if (empty($taskId) || !is_numeric($taskId)) {
    error_log("Validation failed: Invalid Task ID '$taskId'");
    echo json_encode(['success' => false, 'message' => 'Invalid Task ID provided.']);
    exit;
}
if (empty($newStatus) || !in_array($newStatus, ['pending', 'in_progress', 'completed'])) {
    error_log("Validation failed: Invalid New Status '$newStatus'");
    echo json_encode(['success' => false, 'message' => 'Invalid New Status provided.']);
    exit;
}

// --- Database Operations (using Transaction) ---
$pdo->beginTransaction();
error_log("Transaction started for task_id=$taskId");

try {
    // 1. Fetch task details
    $fetchTaskSql = "SELECT staff_id, order_id FROM staff_tasks WHERE task_id = :task_id";
    $fetchStmt = $pdo->prepare($fetchTaskSql);
    $fetchStmt->bindParam(':task_id', $taskId, PDO::PARAM_INT);
    $fetchStmt->execute();
    $taskDetails = $fetchStmt->fetch(PDO::FETCH_ASSOC);

    if (!$taskDetails) {
        error_log("Task not found for task_id=$taskId");
        throw new Exception("Task not found.");
    }
    error_log("Task details fetched: " . print_r($taskDetails, true)); // Log fetched details

    // Verify assignment
    if ($taskDetails['staff_id'] != $staffId) {
        error_log("Authorization failed: Task $taskId assigned to staff {$taskDetails['staff_id']}, accessed by staff $staffId");
        throw new Exception("You are not authorized to update this task.");
    }

    $orderIdToUpdate = $taskDetails['order_id'];
    error_log("Order ID associated with task $taskId: $orderIdToUpdate");

    // 2. Update task status
    $updateTaskSql = "UPDATE staff_tasks SET status = :new_status WHERE task_id = :task_id";
    // ... (prepare and bind params) ...
    $updateTaskStmt = $pdo->prepare($updateTaskSql);
    $updateTaskStmt->bindParam(':new_status', $newStatus, PDO::PARAM_STR);
    $updateTaskStmt->bindParam(':task_id', $taskId, PDO::PARAM_INT);
    $taskUpdateSuccess = $updateTaskStmt->execute();
    error_log("Task update execution result for task $taskId: " . ($taskUpdateSuccess ? 'Success' : 'Failure'));

    if (!$taskUpdateSuccess) {
        throw new Exception("Failed to update task status.");
    }

    // 3. Conditionally update order status
    $orderUpdateAttempted = false; // Flag to see if we even tried
    if ($newStatus === 'in_progress' && !empty($orderIdToUpdate)) {
        $orderUpdateAttempted = true;
        error_log("Condition MET: Attempting to update order $orderIdToUpdate to 'shipped'.");

        // ***** ADDED: Log current order status BEFORE update *****
        $fetchCurrentOrderStatusSql = "SELECT order_status FROM orders WHERE order_id = :order_id";
        $fetchOrderStatusStmt = $pdo->prepare($fetchCurrentOrderStatusSql);
        $fetchOrderStatusStmt->bindParam(':order_id', $orderIdToUpdate, PDO::PARAM_INT);
        $fetchOrderStatusStmt->execute();
        $currentOrderStatus = $fetchOrderStatusStmt->fetchColumn(); // false if not found, or the status
        error_log("Current status of order $orderIdToUpdate BEFORE update attempt: " . ($currentOrderStatus === false ? 'NOT FOUND' : $currentOrderStatus));
        // **********************************************************

        $updateOrderSql = "UPDATE orders
                           SET order_status = 'shipped'
                           WHERE order_id = :order_id
                             AND order_status IN ('pending', 'processing')";
        $updateOrderStmt = $pdo->prepare($updateOrderSql);
        $updateOrderStmt->bindParam(':order_id', $orderIdToUpdate, PDO::PARAM_INT);
        $orderUpdateSuccess = $updateOrderStmt->execute();
        $rowCount = $updateOrderStmt->rowCount(); // Get affected rows
        error_log("Order update execution result for order $orderIdToUpdate: " . ($orderUpdateSuccess ? 'Success' : 'Failure') . ", Rows Affected: $rowCount");

        if (!$orderUpdateSuccess) {
            error_log("Order update query FAILED execution for order $orderIdToUpdate.");
            throw new Exception("Failed to update the related order status.");
        } elseif ($rowCount == 0 && $currentOrderStatus !== false && in_array($currentOrderStatus, ['pending', 'processing'])) {
             // If execute succeeded but no rows affected AND status *should* have allowed it
             error_log("WARNING: Order update for $orderIdToUpdate returned 0 rows affected, but current status was '$currentOrderStatus'. Check for issues.");
        } elseif ($rowCount == 0) {
            error_log("Order $orderIdToUpdate not updated - current status ('$currentOrderStatus') likely not 'pending' or 'processing'.");
        }

    } else {
        error_log("Condition NOT MET for order update. newStatus: '$newStatus', orderIdToUpdate: '$orderIdToUpdate'");
    }

    // Commit
    $pdo->commit();
    error_log("Transaction committed successfully for task $taskId.");
    echo json_encode(['success' => true, 'message' => 'Task status updated successfully.']);

} catch (PDOException $e) {
    $pdo->rollBack();
    error_log("PDOException during task update (Task ID: $taskId): " . $e->getMessage()); // Log specific DB error
    echo json_encode(['success' => false, 'message' => 'Database error. Could not update status.']);
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Exception during task update (Task ID: $taskId): " . $e->getMessage()); // Log general error
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>