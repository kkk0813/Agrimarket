<?php
if (session_status() == PHP_SESSION_NONE) { session_start(); }
require_once 'PDOconn.php'; // Adjust path

// --- Basic Admin Check ---
// if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') { ... exit; }
// ------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['article_id']) && isset($_POST['action'])) {
    $article_id = filter_var($_POST['article_id'], FILTER_VALIDATE_INT);
    $action = $_POST['action']; // 'publish' or 'unpublish'

    if ($article_id && ($action === 'publish' || $action === 'unpublish')) {
        $new_status = ($action === 'publish') ? 1 : 0; // 1 for published, 0 for draft

        try {
            $sql = "UPDATE knowledge_hub SET is_published = :status WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':status', $new_status, PDO::PARAM_INT);
            $stmt->bindParam(':id', $article_id, PDO::PARAM_INT);

            if ($stmt->execute()) {
                $status_text = ($new_status == 1) ? 'published' : 'unpublished (draft)';
                $_SESSION['message'] = ['type' => 'success', 'text' => "Article status updated to {$status_text}."];
            } else {
                $_SESSION['message'] = ['type' => 'error', 'text' => 'Failed to update article status.'];
            }
        } catch (PDOException $e) {
            error_log("Error toggling knowledge status: " . $e->getMessage());
            $_SESSION['message'] = ['type' => 'error', 'text' => 'Database error updating status.'];
        }
    } else {
        $_SESSION['message'] = ['type' => 'error', 'text' => 'Invalid article ID or action.'];
    }
} else {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'Invalid request.'];
}

header('Location: ../../websiteSettings-page.php');
exit;
?>