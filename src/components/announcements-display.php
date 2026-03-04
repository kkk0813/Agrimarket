<?php
// components/announcements-display.php

// Check if PDO connection exists, otherwise create it
if (!isset($db) || !$db instanceof PDO) {
    require_once 'classes/Database.php';
    $db = Database::getInstance();
}

// Fetch active announcements
$announcements = [];
try {
    $stmt = $db->prepare("SELECT id, text, created_at FROM announcements ORDER BY created_at DESC");
    $stmt->execute();
    $announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching announcements: " . $e->getMessage());
}

// Only display if we have announcements
if (!empty($announcements)):
?>
<div class="announcements-wrapper" id="announcements-section">
    <div class="announcements-container">
        <div class="announcements-header">
            <h3><i class="fas fa-bullhorn"></i> Announcements</h3>
            <button class="dismiss-all-btn" onclick="dismissAllAnnouncements()">
                Dismiss All
            </button>
        </div>
        
        <div class="announcements-list-wrapper">
            <div class="announcements-list">
                <?php foreach ($announcements as $announcement): ?>
                <div class="announcement-card" data-id="<?php echo $announcement['id']; ?>">
                    <div class="announcement-content">
                        <i class="fas fa-info-circle announcement-icon"></i>
                        <p><?php echo html_entity_decode($announcement['text']); ?></p>
                    </div>
                    <button class="announcement-close" onclick="dismissAnnouncement(<?php echo $announcement['id']; ?>)">
                        &times;
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Scroll indicator -->
            <div class="scroll-indicator" id="announcements-scroll-indicator">
                <i class="fas fa-chevron-down"></i>
            </div>
        </div>
    </div>
</div>

<style>
.announcements-wrapper {
    margin: 20px auto 30px;
    max-width: 1200px;
    padding: 0 15px;
}

.announcements-container {
    background-color: #f8f9fa;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    overflow: hidden;
}

.announcements-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 20px;
    background-color: #3a7563;
    color: white;
    position: sticky;
    top: 0;
    z-index: 1;
}

.announcements-header h3 {
    margin: 0;
    font-size: 1.1rem;
    display: flex;
    align-items: center;
}

.announcements-header h3 i {
    margin-right: 8px;
}

.dismiss-all-btn {
    background-color: rgba(255,255,255,0.2);
    border: none;
    color: white;
    padding: 5px 10px;
    border-radius: 4px;
    font-size: 0.8rem;
    cursor: pointer;
    transition: background-color 0.2s;
}

.dismiss-all-btn:hover {
    background-color: rgba(255,255,255,0.3);
}

.announcements-list-wrapper {
    position: relative;
    max-height: 300px; /* Maximum height before scrolling */
}

.announcements-list {
    padding: 10px 15px;
    max-height: 300px;
    overflow-y: auto;
    scrollbar-width: thin;
    scrollbar-color: #c1c1c1 #f0f0f0;
}

.announcements-list::-webkit-scrollbar {
    width: 8px;
}

.announcements-list::-webkit-scrollbar-track {
    background: #f0f0f0;
}

.announcements-list::-webkit-scrollbar-thumb {
    background-color: #c1c1c1;
    border-radius: 20px;
    border: 2px solid #f0f0f0;
}

.announcement-card {
    background-color: white;
    border-radius: 8px;
    padding: 12px 15px;
    margin-bottom: 10px;
    border-left: 4px solid #3a7563;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    display: flex;
    justify-content: space-between;
    align-items: center;
    animation: fadeIn 0.3s;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.announcement-content {
    display: flex;
    align-items: center;
    flex: 1;
}

.announcement-icon {
    color: #3a7563;
    font-size: 1.2rem;
    margin-right: 12px;
    flex-shrink: 0;
}

.announcement-content p {
    margin: 0;
    line-height: 1.4;
    color: #333;
}

.announcement-close {
    background: none;
    border: none;
    color: #aaa;
    font-size: 1.5rem;
    cursor: pointer;
    padding: 0 5px;
    height: 28px;
    line-height: 28px;
    border-radius: 50%;
    margin-left: 10px;
    flex-shrink: 0;
}

.announcement-close:hover {
    color: #666;
    background: #f0f0f0;
}

/* Scroll indicator styles */
.scroll-indicator {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    text-align: center;
    padding: 8px 0;
    background: linear-gradient(to top, rgba(248,249,250,0.9), rgba(248,249,250,0));
    color: #666;
    font-size: 0.9rem;
    display: none; /* Hidden by default, shown via JS when scrollable */
    animation: bounce 1.5s infinite;
    cursor: pointer;
}

@keyframes bounce {
    0%, 20%, 50%, 80%, 100% {transform: translateY(0);}
    40% {transform: translateY(-5px);}
    60% {transform: translateY(-3px);}
}

@media (max-width: 768px) {
    .announcements-wrapper {
        margin: 15px auto 25px;
    }
    
    .announcements-list-wrapper {
        max-height: 250px; /* Smaller on mobile */
    }
    
    .announcements-list {
        max-height: 250px;
    }
    
    .announcement-card {
        padding: 10px 12px;
    }
    
    .announcement-content p {
        font-size: 0.9rem;
    }
}
</style>

<script>
// Function to dismiss a single announcement
function dismissAnnouncement(id) {
    const card = document.querySelector(`.announcement-card[data-id="${id}"]`);
    if (card) {
        card.style.opacity = '0';
        card.style.transform = 'translateY(-10px)';
        
        // Remove the card after animation
        setTimeout(() => {
            card.remove();
            
            // If no more announcements, hide the section
            if (document.querySelectorAll('.announcement-card').length === 0) {
                document.getElementById('announcements-section').style.display = 'none';
            }
            
            // Update scroll indicator
            checkScrollIndicator();
        }, 300);
    }
}

// Function to dismiss all announcements
function dismissAllAnnouncements() {
    const section = document.getElementById('announcements-section');
    if (section) {
        section.style.opacity = '0';
        
        // Hide the section after animation
        setTimeout(() => {
            section.style.display = 'none';
        }, 300);
    }
}

// Function to check if scroll indicator should be shown
function checkScrollIndicator() {
    const listElement = document.querySelector('.announcements-list');
    const indicator = document.getElementById('announcements-scroll-indicator');
    
    if (listElement && indicator) {
        // Show indicator if content is scrollable
        if (listElement.scrollHeight > listElement.clientHeight) {
            indicator.style.display = 'block';
            
            // Hide indicator when scrolled to bottom
            listElement.onscroll = function() {
                if (listElement.scrollHeight - listElement.scrollTop - listElement.clientHeight < 10) {
                    indicator.style.display = 'none';
                } else {
                    indicator.style.display = 'block';
                }
            };
        } else {
            indicator.style.display = 'none';
        }
    }
}

// Scroll to bottom of announcements when indicator is clicked
document.getElementById('announcements-scroll-indicator')?.addEventListener('click', function() {
    const listElement = document.querySelector('.announcements-list');
    listElement.scrollTo({
        top: listElement.scrollHeight,
        behavior: 'smooth'
    });
});

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    checkScrollIndicator();
});
</script>
<?php endif; ?>