<?php
if (session_status() == PHP_SESSION_NONE) { session_start(); }
require_once 'PDOconn.php'; // Adjust path

// --- Basic Admin Check ---
// if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') { ... exit; }
// ------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['article_id'])) {
    $article_id = filter_var($_POST['article_id'], FILTER_VALIDATE_INT);

    if ($article_id) {
        try {
            $sql = "DELETE FROM knowledge_hub WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':id', $article_id, PDO::PARAM_INT);

            if ($stmt->execute()) {
                $_SESSION['message'] = ['type' => 'success', 'text' => 'Article deleted successfully.'];
            } else {
                $_SESSION['message'] = ['type' => 'error', 'text' => 'Failed to delete article.'];
            }
        } catch (PDOException $e) {
            error_log("Error deleting knowledge article: " . $e->getMessage());
            $_SESSION['message'] = ['type' => 'error', 'text' => 'Database error deleting article.'];
        }
    } else {
        $_SESSION['message'] = ['type' => 'error', 'text' => 'Invalid article ID.'];
    }
} else {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'Invalid request.'];
}

header('Location: ../../websiteSettings-page.php');
exit;
?>