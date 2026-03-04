<?php
// components/promotion-banner.php

// Check if PDO connection exists, otherwise create it
if (!isset($db) || !$db instanceof PDO) {
    require_once 'classes/Database.php';
    $db = Database::getInstance();
}

// Fetch the active banner
$activeBanner = null;
try {
    $bannerQuery = "SELECT id, image_path, alt_text FROM promotion_banners WHERE is_active = 1 LIMIT 1";
    $stmt = $db->prepare($bannerQuery);
    $stmt->execute();
    $activeBanner = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Fix path if needed
    if ($activeBanner && !empty($activeBanner['image_path'])) {
        // If path starts with /Agrimarket, remove it
        if (strpos($activeBanner['image_path'], '/Agrimarket/') === 0) {
            $activeBanner['image_path'] = substr($activeBanner['image_path'], strlen('/Agrimarket'));
        }
    }
} catch (PDOException $e) {
    error_log("Error fetching promotion banner: " . $e->getMessage());
}

// Only display the banner section if an active banner exists
if ($activeBanner): 
?>
<div id="promo-modal" class="promo-modal">
    <div class="promo-modal-content">
        <!-- Close button -->
        <span class="promo-close" onclick="closePromoModal()">&times;</span>
        
        <!-- Banner image - now in a properly padded container -->
        <div class="promo-image-container">
            <img 
                src="<?php echo htmlspecialchars($activeBanner['image_path']); ?>" 
                alt="<?php echo htmlspecialchars($activeBanner['alt_text']); ?>"
                class="promo-banner-image"
            >
        </div>
        
        <!-- Banner text below image -->
        <?php if (!empty($activeBanner['alt_text'])): ?>
            <div class="promo-text">
                <p><?php echo html_entity_decode(htmlspecialchars($activeBanner['alt_text'])); ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
/* Promotion Modal Styles */
.promo-modal {
    display: block;
    position: fixed;
    z-index: 9999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0,0,0,0.6);
    backdrop-filter: blur(3px);
}

.promo-modal-content {
    position: relative;
    background-color: #fff;
    margin: 2% auto;
    padding: 0;
    border-radius: 10px;
    max-width: 700px;
    width: 90%;
    box-shadow: 0 5px 20px rgba(0,0,0,0.3);
    animation: promoFadeIn 0.5s;
    overflow: hidden;
}

@keyframes promoFadeIn {
    from {opacity: 0; transform: translateY(-50px);}
    to {opacity: 1; transform: translateY(0);}
}

.promo-close {
    position: absolute;
    right: 15px;
    top: 10px;
    color: white;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
    z-index: 10;
    text-shadow: 0 0 3px rgba(0,0,0,0.5);
}

.promo-close:hover {
    color: #f0f0f0;
}

.promo-image-container {
    width: 100%;
    padding: 15px 15px 0 15px; /* Add padding to create whitespace */
    display: flex;          /* Use flexbox for centering */
    justify-content: center; /* Center the image horizontally */
    background-color: #f8f8f8; /* Light background for image area */
}

.promo-banner-image {
    max-width: 100%;      /* Ensure image is not wider than container */
    max-height: 70vh;     /* Limit height to 70% of viewport height */
    height: auto;         /* Maintain aspect ratio */
    object-fit: contain;  /* Ensure entire image is visible */
    display: block;       /* Remove any extra space below image */
    border-radius: 6px;   /* Slightly round the image corners */
}

.promo-text {
    padding: 15px 20px;
    text-align: center;
    background-color: #f8f8f8;
    border-top: 1px solid #eee;
}

.promo-text p {
    margin: 0;
    font-size: 1.2rem;
    font-weight: 500;
    color: #333;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .promo-modal-content {
        margin: 10% auto;
        width: 85%;
    }
    
    .promo-banner-image {
        max-height: 60vh; /* Smaller height limit on mobile */
    }
    
    .promo-text p {
        font-size: 1rem;
    }
}
</style>

<script>
// Function to close the promo modal (only for current page visit)
function closePromoModal() {
    document.getElementById('promo-modal').style.display = 'none';
}

document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('promo-modal');
    const modalContent = document.querySelector('.promo-modal-content');
    
    // When user clicks anywhere on the modal
    modal.addEventListener('click', function(event) {
        // If the click is on the background (not on the content)
        if (event.target === modal) {
            closePromoModal();
        }
    });
});
</script>
<?php endif; ?>