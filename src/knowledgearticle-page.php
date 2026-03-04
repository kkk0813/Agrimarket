<?php
require_once 'classes/Database.php';
include 'components/header.php';

// Use Database singleton
$db = Database::getInstance();

// Get article ID from URL
$article_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Fetch the article
$article = null;
if ($article_id) {
    try {
        $query = "SELECT id, title, content, created_at, updated_at 
                  FROM knowledge_hub 
                  WHERE id = :id AND is_published = 1";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $article_id, PDO::PARAM_INT);
        $stmt->execute();
        $article = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching knowledge article: " . $e->getMessage());
    }
}

// Get related articles
$relatedArticles = [];
if ($article) {
    try {
        $query = "SELECT id, title, created_at 
                  FROM knowledge_hub 
                  WHERE id != :id AND is_published = 1 
                  ORDER BY created_at DESC 
                  LIMIT 3";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $article_id, PDO::PARAM_INT);
        $stmt->execute();
        $relatedArticles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching related articles: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo ($article ? htmlspecialchars($article['title']) : 'Article Not Found') ?> | Knowledge Hub</title>
    <!-- Font Awesome is already included in your header, so we don't need to include it again -->
    <style>
        /* Article specific styles */
        .main-content {
            background-color: #f8f8f8;
            min-height: 100vh;
            padding-bottom: 50px;
        }
        
        .article-container {
            max-width: 900px;
            padding: 0 15px;
            margin: 30px auto 50px;
        }
        
        .article-back-link {
            margin: 30px 0;
        }
        
        .article-back-link a {
            color: #3a7563;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            font-weight: 500;
        }
        
        .article-back-link a i {
            margin-right: 5px;
        }
        
        .knowledge-article {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
            padding: 40px;
            margin-bottom: 50px;
        }
        
        .article-header {
            margin-bottom: 30px;
            border-bottom: 1px solid #eee;
            padding-bottom: 20px;
        }
        
        .article-header h1 {
            font-size: 2rem;
            color: #333;
            margin-bottom: 15px;
            line-height: 1.3;
        }
        
        .article-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            color: #777;
            font-size: 0.9rem;
        }
        
        .article-date i {
            margin-right: 5px;
        }
        
        .article-content {
            line-height: 1.8;
            color: #444;
            margin-bottom: 40px;
        }
        
        .article-content h2 {
            margin-top: 35px;
            margin-bottom: 15px;
            color: #333;
        }
        
        .article-content p {
            margin-bottom: 20px;
        }
        
        .article-content ul, .article-content ol {
            margin-bottom: 20px;
            padding-left: 25px;
        }
        
        .article-content li {
            margin-bottom: 10px;
        }
        
        .related-articles {
            margin-top: 50px;
            padding-top: 30px;
            border-top: 1px solid #eee;
        }
        
        .related-articles h3 {
            color: #333;
            margin-bottom: 20px;
        }
        
        .related-articles ul {
            list-style: none;
            padding: 0;
        }
        
        .related-articles li {
            margin-bottom: 15px;
            padding-left: 20px;
            position: relative;
        }
        
        .related-articles li:before {
            content: "•";
            color: #3a7563;
            position: absolute;
            left: 0;
            top: 0;
            font-size: 1.2rem;
        }
        
        .related-articles a {
            color: #3a7563;
            text-decoration: none;
            font-weight: 500;
        }
        
        .related-articles a:hover {
            text-decoration: underline;
        }
        
        .related-date {
            color: #999;
            font-size: 0.85rem;
            margin-left: 10px;
        }
        
        .article-not-found {
            text-align: center;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
            padding: 60px 40px;
            margin: 40px 0;
        }
        
        .article-not-found .empty-state-icon {
            font-size: 3.5rem;
            color: #ddd;
            margin-bottom: 20px;
        }
        
        .article-not-found h2 {
            color: #333;
            margin-bottom: 15px;
        }
        
        .article-not-found p {
            color: #777;
            margin-bottom: 25px;
        }
        
        @media (max-width: 768px) {
            .knowledge-article {
                padding: 25px;
            }
            
            .article-header h1 {
                font-size: 1.6rem;
            }
        }
    </style>
</head>
<body>
    <!-- Main Content -->
    <div class="main-content">
        <div class="article-container">
            <div class="article-back-link">
                <a href="knowledgehub-page.php"><i class="fas fa-arrow-left"></i> Back to Knowledge Hub</a>
            </div>
            
            <?php if ($article): ?>
                <article class="knowledge-article">
                    <header class="article-header">
                        <h1><?php echo htmlspecialchars($article['title']); ?></h1>
                        <div class="article-meta">
                            <span class="article-date">
                                <i class="far fa-calendar-alt"></i> 
                                Published: <?php echo date('F j, Y', strtotime($article['created_at'])); ?>
                            </span>
                            <?php if ($article['updated_at'] != $article['created_at']): ?>
                                <span class="article-date">
                                    <i class="fas fa-sync-alt"></i> 
                                    Updated: <?php echo date('F j, Y', strtotime($article['updated_at'])); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </header>
                    
                    <div class="article-content">
                        <?php echo html_entity_decode($article['content']); ?>
                    </div>
                    
                    <?php if (!empty($relatedArticles)): ?>
                        <div class="related-articles">
                            <h3>Related Articles</h3>
                            <ul>
                                <?php foreach ($relatedArticles as $related): ?>
                                    <li>
                                        <a href="knowledgearticle-page.php?id=<?php echo $related['id']; ?>">
                                            <?php echo htmlspecialchars($related['title']); ?>
                                        </a>
                                        <span class="related-date">
                                            <?php echo date('M j, Y', strtotime($related['created_at'])); ?>
                                        </span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </article>
            <?php else: ?>
                <div class="article-not-found">
                    <div class="empty-state-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <h2>Article Not Found</h2>
                    <p>The article you're looking for doesn't exist or is no longer published.</p>
                    <a href="knowledgehub-page.php" class="btn btn-primary">Back to Knowledge Hub</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

<?php include 'components/footer.php'; ?>