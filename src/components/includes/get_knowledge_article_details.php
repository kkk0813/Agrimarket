<?php
// No session needed usually for just fetching public/admin data via ID
require_once 'PDOconn.php'; // Adjust path if needed
header('Content-Type: application/json');

$response = ['article' => null, 'error' => null];
$article_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// --- Optional: Add Admin Check if needed ---
// session_start();
// if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') { ... exit; }
// ---------------------------------------------

if (!$article_id) {
    http_response_code(400); // Bad Request
    $response['error'] = 'Invalid Article ID provided.';
    echo json_encode($response);
    exit;
}

if (!isset($pdo)) {
     http_response_code(500); // Internal Server Error
     $response['error'] = 'Database connection failed.';
     echo json_encode($response);
     exit;
}

try {
    $sql = "SELECT id, title, content, is_published FROM knowledge_hub WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':id', $article_id, PDO::PARAM_INT);
    $stmt->execute();
    $article = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($article) {
        $response['article'] = $article;
    } else {
        http_response_code(404); // Not Found (article with this ID doesn't exist)
        $response['error'] = 'Article not found.';
    }

} catch (PDOException $e) {
    error_log("Error fetching article details: " . $e->getMessage());
    http_response_code(500); // Internal Server Error
    $response['error'] = 'Database error fetching article details.';
}

echo json_encode($response);
exit;
?>

