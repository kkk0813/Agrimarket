<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'PDOconn.php'; // Adjust path

// *** Set Content-Type to JSON ***
header('Content-Type: application/json');

// Prepare the response array
$response = ['success' => false, 'message' => 'An unknown error occurred.'];

// --- Admin/Authorization Check ---
// if (!isAdmin()) {
//     $response['message'] = 'Access Denied';
//     http_response_code(403); // Forbidden
//     echo json_encode($response);
//     exit;
// }
// ---------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $staff_id = filter_input(INPUT_POST, 'staff_id', FILTER_VALIDATE_INT);
    $title = trim($_POST['task_title'] ?? '');
    $description = trim($_POST['task_description'] ?? ''); // Allow empty description
    $due_date = $_POST['due_date'] ?? null;
    $priority = $_POST['priority'] ?? 'Medium';
    $order_id_input = $_POST['order_id'] ?? '';

    // Basic validation (Description is now optional based on previous request)
    if (!$staff_id || empty($title) || empty($due_date) || empty($priority)) {
         $response['message'] = 'Missing required task fields (Title, Due Date, Priority).';
         http_response_code(400); // Bad Request
    } else {
        $order_id_to_insert = (!empty($order_id_input) && filter_var($order_id_input, FILTER_VALIDATE_INT)) ? (int)$order_id_input : null;

        try {
            $sql = "INSERT INTO staff_tasks
                        (staff_id, title, description, due_date, priority, status, assigned_date, order_id)
                    VALUES
                        (:staff_id, :title, :description, :due_date, :priority, 'Pending', NOW(), :order_id)";
            $stmt = $pdo->prepare($sql);

            $stmt->bindParam(':staff_id', $staff_id, PDO::PARAM_INT);
            $stmt->bindParam(':title', $title, PDO::PARAM_STR);
            // Bind description even if empty
            $stmt->bindParam(':description', $description, PDO::PARAM_STR);
            $stmt->bindParam(':due_date', $due_date, PDO::PARAM_STR);
            $stmt->bindParam(':priority', $priority, PDO::PARAM_STR);

            if ($order_id_to_insert === null) {
                $stmt->bindValue(':order_id', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindParam(':order_id', $order_id_to_insert, PDO::PARAM_INT);
            }

            if ($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = 'Task assigned successfully.';
                // You can optionally still set a session message if you want it displayed after the JS reload
                // $_SESSION['message'] = ['type' => 'success', 'text' => 'Task assigned successfully.'];
            } else {
                $response['message'] = 'Failed to assign task (database error).';
                 http_response_code(500); // Internal Server Error
            }

        } catch (PDOException $e) {
             error_log("Assign Task Error: " . $e->getMessage());
             if ($e->getCode() == '23000') { // Integrity constraint violation
                 $response['message'] = 'Database error: The selected Order ID or Staff ID might not exist.';
                 http_response_code(400); // Bad Request
             } else {
                 $response['message'] = 'Database error assigning task.';
                  http_response_code(500); // Internal Server Error
             }
        }
    }
} else {
     $response['message'] = 'Invalid request method.';
     http_response_code(405); // Method Not Allowed
}

// *** Remove the redirect and echo JSON instead ***
// header('Location: ../../staffManagement-page.php');
echo json_encode($response);
exit;
?>