<?php
if (session_status() == PHP_SESSION_NONE) { session_start(); }
require_once 'PDOconn.php'; // Adjust path if needed
header('Content-Type: application/json'); // Respond with JSON

$response = ['success' => false, 'message' => 'Invalid request.'];

// --- Basic Admin Check (Implement your actual check) ---
// if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
//     $response['message'] = 'Access denied.';
//     echo json_encode($response);
//     exit;
// }
// --------------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $article_id = filter_input(INPUT_POST, 'article_id', FILTER_VALIDATE_INT);
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $is_published = isset($_POST['is_published']) && $_POST['is_published'] == '1' ? 1 : 0;

    if (!$article_id) {
         $response['message'] = 'Missing or invalid Article ID.';
    } elseif (empty($title) || empty($content)) {
        $response['message'] = 'Title and Content are required.';
    } else {
         if (!isset($pdo)) {
              $response['message'] = 'Database connection failed.';
              echo json_encode($response);
              exit;
         }
        try {
            $sql = "UPDATE knowledge_hub
                    SET title = :title, content = :content, is_published = :is_published
                    WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':title', $title, PDO::PARAM_STR);
            $stmt->bindParam(':content', $content, PDO::PARAM_STR);
            $stmt->bindParam(':is_published', $is_published, PDO::PARAM_INT);
            $stmt->bindParam(':id', $article_id, PDO::PARAM_INT);

            if ($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = 'Article updated successfully.';
                // Set session message for page reload confirmation (optional)
                $_SESSION['message'] = ['type' => 'success', 'text' => 'Article updated successfully.'];
            } else {
                $response['message'] = 'Failed to update article in database.';
            }
        } catch (PDOException $e) {
            error_log("Error updating knowledge article: " . $e->getMessage());
            $response['message'] = 'Database error updating article.';
        }
    }
} else {
    $response['message'] = 'Invalid request method.';
}

echo json_encode($response);
exit;
?>