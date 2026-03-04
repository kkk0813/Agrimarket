<?php
if (session_status() == PHP_SESSION_NONE) { session_start(); }
require_once 'PDOconn.php'; // Adjust path if needed

// --- Basic Admin Check (Implement your actual check) ---
// if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
//     $_SESSION['message'] = ['type' => 'error', 'text' => 'Access denied.'];
//     header('Location: ../../websiteSettings-page.php'); // Redirect back
//     exit;
// }
// --------------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    // Get is_published as 1 or 0 (true/false for boolean DB field)
    $is_published = isset($_POST['is_published']) && $_POST['is_published'] == '1' ? 1 : 0;

    if (empty($title) || empty($content)) {
        $_SESSION['message'] = ['type' => 'error', 'text' => 'Title and Content are required.'];
    } else {
        try {
            $sql = "INSERT INTO knowledge_hub (title, content, is_published) VALUES (:title, :content, :is_published)";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':title', $title, PDO::PARAM_STR);
            $stmt->bindParam(':content', $content, PDO::PARAM_STR);
            $stmt->bindParam(':is_published', $is_published, PDO::PARAM_INT); // Use INT for boolean 0/1

            if ($stmt->execute()) {
                $_SESSION['message'] = ['type' => 'success', 'text' => 'Knowledge Hub article added successfully.'];
            } else {
                $_SESSION['message'] = ['type' => 'error', 'text' => 'Failed to add article.'];
            }
        } catch (PDOException $e) {
            error_log("Error adding knowledge article: " . $e->getMessage());
            $_SESSION['message'] = ['type' => 'error', 'text' => 'Database error adding article.'];
        }
    }
} else {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'Invalid request method.'];
}

header('Location: ../../websiteSettings-page.php'); // Redirect back to the settings page
exit;
?>