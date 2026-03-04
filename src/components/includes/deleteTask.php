<?php
session_start();
require_once 'PDOconn.php'; // Adjust path as needed

try {
    $taskId = $_POST['task_id'] ?? 0;
    
    $stmt = $pdo->prepare("DELETE FROM staff_tasks WHERE task_id = ?");
    $stmt->execute([$taskId]);
    
    $_SESSION['message'] = [
        'type' => 'success',
        'text' => 'Task deleted successfully'
    ];
    
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>