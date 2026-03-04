<?php
require_once 'classes/Database.php';
include 'components/header.php';

// Use Database singleton
$db = Database::getInstance();

// Fetch published articles
$articles = [];
try {
    $query = "SELECT id, title, SUBSTRING(content, 1, 200) AS preview, created_at, updated_at 
              FROM knowledge_hub 
              WHERE is_published = 1 
              ORDER BY created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching knowledge hub articles: " . $e->getMessage());
}
?>

<div class="container">
    <div class="knowledge-hub-header">
        <h1>Knowledge Hub</h1>
        <p class="subtitle">Learn about farming practices, agricultural tips, and sustainable techniques.</p>
    </div>

    <!-- Display articles grid -->
    <div class="article-grid">
        <?php if (!empty($articles)): ?>
            <?php foreach ($articles as $article): ?>
                <div class="article-card">
                    <div class="article-content">
                        <h2 class="article-title">
                            <a href="knowledgearticle-page.php?id=<?php echo $article['id']; ?>">
                                <?php echo htmlspecialchars($article['title']); ?>
                            </a>
                        </h2>
                        <div class="article-meta">
                            <span class="article-date">
                                <i class="far fa-calendar-alt"></i> 
                                <?php echo date('F j, Y', strtotime($article['created_at'])); ?>
                            </span>
                            <?php if ($article['updated_at'] != $article['created_at']): ?>
                                <span class="article-date">
                                    <i class="fas fa-sync-alt"></i> Updated: 
                                    <?php echo date('F j, Y', strtotime($article['updated_at'])); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="article-preview">
                            <?php 
                                $preview = html_entity_decode(strip_tags($article['preview']));
                                echo htmlspecialchars($preview) . (strlen($preview) >= 200 ? '...' : ''); 
                            ?>
                        </div>
                        <a href="knowledgearticle-page.php?id=<?php echo $article['id']; ?>" class="read-more-btn">
                            Read More <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">
                    <i class="fas fa-book-open"></i>
                </div>
                <h3 class="empty-state-title">No articles available yet</h3>
                <p class="empty-state-message">Check back soon for informative articles!</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
    .knowledge-hub-header {
        text-align: center;
        margin: 40px 0;
        padding: 0 15px;
    }
    
    .knowledge-hub-header h1 {
        color: #333;
        font-size: 2.5rem;
        margin-bottom: 10px;
    }
    
    .subtitle {
        color: #666;
        font-size: 1.1rem;
        max-width: 800px;
        margin: 0 auto;
    }
    
    .article-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
        gap: 25px;
        margin-bottom: 50px;
    }
    
    .article-card {
        background-color: white;
        border-radius: 10px;
        box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        transition: transform 0.3s, box-shadow 0.3s;
        overflow: hidden;
        height: 100%;
        display: flex;
        flex-direction: column;
        border: 1px solid #eee;
    }
    
    .article-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    
    .article-content {
        padding: 25px;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
    }
    
    .article-title {
        font-size: 1.4rem;
        margin: 0 0 15px;
        line-height: 1.3;
    }
    
    .article-title a {
        color: #3a7563;
        text-decoration: none;
        transition: color 0.2s;
    }
    
    .article-title a:hover {
        color: #2c5a4c;
    }
    
    .article-meta {
        margin-bottom: 15px;
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        font-size: 0.85rem;
        color: #777;
    }
    
    .article-date i {
        margin-right: 5px;
    }
    
    .article-preview {
        color: #555;
        margin-bottom: 20px;
        line-height: 1.6;
        flex-grow: 1;
    }
    
    .read-more-btn {
        align-self: flex-start;
        display: inline-flex;
        align-items: center;
        color: #3a7563;
        text-decoration: none;
        font-weight: 600;
        font-size: 0.9rem;
        transition: color 0.2s;
        padding: 5px 0;
        border-bottom: 2px solid transparent;
    }
    
    .read-more-btn:hover {
        color: #2c5a4c;
        border-bottom-color: #2c5a4c;
    }
    
    .read-more-btn i {
        margin-left: 5px;
        font-size: 0.8rem;
        transition: transform 0.2s;
    }
    
    .read-more-btn:hover i {
        transform: translateX(3px);
    }
    
    .empty-state {
        text-align: center;
        padding: 50px 20px;
        grid-column: 1 / -1;
        background-color: white;
        border-radius: 10px;
        box-shadow: 0 3px 10px rgba(0,0,0,0.05);
    }
    
    .empty-state-icon {
        font-size: 3rem;
        color: #3a7563;
        opacity: 0.3;
        margin-bottom: 20px;
    }
    
    .empty-state-title {
        color: #333;
        margin-bottom: 10px;
    }
    
    .empty-state-message {
        color: #777;
    }
    
    @media (max-width: 768px) {
        .knowledge-hub-header h1 {
            font-size: 2rem;
        }
        
        .article-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<?php include 'components/footer.php'; ?>