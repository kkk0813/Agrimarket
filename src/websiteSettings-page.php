<?php
// Add this line at the absolute top
if (session_status() == PHP_SESSION_NONE) { // Check if session is already started
    session_start();
}

require_once 'components/includes/PDOconn.php'; // Ensure correct path

// --- Fetch Announcements ---
$announcements = [];
try {
    $announcementsQuery = "SELECT id, text, created_at FROM announcements ORDER BY created_at DESC";
    $announcementsStmt = $pdo->prepare($announcementsQuery);
    $announcementsStmt->execute();
    $announcements = $announcementsStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error fetching announcements: " . $e->getMessage());
    $_SESSION['message'] = ['type' => 'error', 'text' => 'Could not fetch announcements.'];
}

// --- Fetch Promotion Banners ---
$banners = [];
try {
    $bannerQuery = "SELECT id, image_path, alt_text, is_active, uploaded_at FROM promotion_banners ORDER BY is_active DESC, uploaded_at DESC";
    $bannerStmt = $pdo->prepare($bannerQuery);
    $bannerStmt->execute();
    $banners = $bannerStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error fetching banners: " . $e->getMessage());
    if (!isset($_SESSION['message'])) {
         $_SESSION['message'] = ['type' => 'error', 'text' => 'Could not fetch promotion banners.'];
    }
}

// --- Fetch Knowledge Hub Articles ---
$knowledgeArticles = [];
try {
    $knowledgeQuery = "SELECT id, title, is_published, created_at FROM knowledge_hub ORDER BY created_at DESC";
    $knowledgeStmt = $pdo->prepare($knowledgeQuery);
    $knowledgeStmt->execute();
    $knowledgeArticles = $knowledgeStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error fetching knowledge hub articles: " . $e->getMessage());
    if (!isset($_SESSION['message'])) {
         $_SESSION['message'] = ['type' => 'error', 'text' => 'Could not fetch knowledge hub articles.'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AgriMarket Solutions - Website Settings</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* === Base Styles (Keep As Is) === */
        :root { /* CSS Variables */
            --primary-color: #2e7d32; --secondary-color: #81c784; --dark-color: #1b5e20;
            --light-color: #e8f5e9; --danger-color: #c62828; --warning-color: #f9a825;
            --info-color: #0277bd; --grey-light: #f5f5f5; --grey-dark: #555;
            --success-color: #28a745;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: var(--grey-light); color: #333; }
        .dashboard-container { display: flex; min-height: 100vh; }
        .sidebar { width: 250px; background-color: var(--primary-color); color: white; padding: 20px 0; transition: all 0.3s; position: fixed; height: 100%; z-index: 1000; overflow-y: auto; }
        .sidebar-header { padding: 0 20px 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.2); text-align: center; }
        .sidebar-header h3 { color: white; font-size: 1.3rem; }
        .sidebar-menu { padding: 20px 0; }
        .sidebar-menu ul { list-style: none; }
        .sidebar-menu li { margin-bottom: 5px; }
        .sidebar-menu a { display: block; padding: 10px 20px; color: white; text-decoration: none; transition: all 0.3s; }
        .sidebar-menu a:hover, .sidebar-menu a.active { background-color: var(--dark-color); }
        .sidebar-menu i { margin-right: 10px; width: 20px; text-align: center; }
        .main-content { flex-grow: 1; margin-left: 250px; padding: 25px; transition: margin-left 0.3s ease; }
        .header { display: flex; justify-content: space-between; align-items: center; padding: 15px 20px; background-color: white; box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1); margin-bottom: 25px; border-radius: 5px; }
        .header h2 { color: var(--primary-color); font-size: 1.6rem; }
        .table-container { background-color: white; padding: 25px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1); margin-bottom: 25px; overflow-x: auto; }
        .table-container h3 { color: var(--primary-color); margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid #eee; font-size: 1.2rem; }
        table { width: 100%; border-collapse: collapse; }
        table th, table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; vertical-align: middle; }
        table th { background-color: #f9f9f9; color: var(--grey-dark); font-weight: 600; white-space: nowrap; }
        table tr:hover { background-color: var(--grey-light); }
        .action-cell form { margin: 0 5px 5px 0; display: inline-block; vertical-align: middle; }
        .action-cell .btn { vertical-align: middle; margin-bottom: 5px; }
        .btn { padding: 6px 12px; border: none; border-radius: 4px; cursor: pointer; font-size: 0.9rem; transition: all 0.3s; text-decoration: none; display: inline-block; vertical-align: middle; }
        .btn-primary { background-color: var(--primary-color); color: white; } .btn-primary:hover { background-color: var(--dark-color); }
        .btn-danger { background-color: var(--danger-color); color: white; } .btn-danger:hover { background-color: #a02020; }
        .btn-warning { background-color: var(--warning-color); color: #333; } .btn-warning:hover { background-color: #e69500; }
        .btn-success { background-color: var(--success-color); color: white; } .btn-success:hover { background-color: #218838; }
        .btn-secondary { background-color: #6c757d; color: white; } .btn-secondary:hover { background-color: #5a6268; }
        .btn-sm { padding: 3px 8px; font-size: 0.75rem; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; color: var(--grey-dark); }
        .form-group input[type="text"], .form-group textarea, .form-group select { width: 100%; padding: 10px 12px; border: 1px solid #ccc; border-radius: 4px; font-size: 1rem; transition: border-color 0.2s; }
        .form-group input:focus, .form-group textarea:focus, .form-group select:focus { border-color: var(--primary-color); outline: none; }
        .form-group textarea { resize: vertical; min-height: 80px; } /* Increased min-height slightly */
        .form-group small { color: var(--grey-dark); font-size: 0.85rem; display: block; margin-top: 5px; }
        .table-container form:first-of-type { margin-bottom: 20px; padding-bottom: 20px; border-bottom: 1px solid #eee; }
        .message { padding: 15px; margin-bottom: 20px; border-radius: 4px; border: 1px solid transparent; font-weight: 500; }
        .message.success { color: #155724; background-color: #d4edda; border-color: #c3e6cb; }
        .message.error { color: #721c24; background-color: #f8d7da; border-color: #f5c6cb; }

        /* Styles specific to Announcement Inline Editing */
        .announcement-text-cell { position: relative; }
        .display-text { white-space: pre-wrap; display: block; }
        .edit-textarea { width: 100%; min-height: 60px; box-sizing: border-box; display: none; margin-top: 5px; padding: 8px 10px; border: 1px solid #ccc; border-radius: 4px; font-size: 0.95rem; resize: vertical; }

        /* Banner Section Styles */
        .banner-upload-form { margin-bottom: 30px; padding-bottom: 20px; border-bottom: 1px solid #eee; }
        .banner-upload-form .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px 20px; align-items: end; }
        .banner-upload-form button { grid-column: 1 / -1; width: auto; padding: 10px 20px; justify-self: start; margin-top: 10px; }
        .banner-list { list-style: none; padding: 0; margin: 0; }
        .banner-item { display: flex; align-items: flex-start; gap: 20px; padding: 15px 0; border-bottom: 1px solid #eee; }
        .banner-item:last-child { border-bottom: none; }
        .banner-thumbnail img { display: block; max-width: 200px; max-height: 100px; height: auto; border: 1px solid #ddd; border-radius: 4px; }
        .banner-info { flex-grow: 1; }
        .banner-info p { margin: 0 0 8px 0; font-size: 0.95rem; color: #555;}
        .banner-info p strong { color: #333; margin-right: 5px; }
        .banner-status { font-weight: bold; padding: 3px 8px; border-radius: 4px; font-size: 0.8rem; }
        .banner-status.active { background-color: var(--success-color); color: white; }
        .banner-status.inactive { background-color: var(--grey-dark); color: white; }
        .banner-actions { display: flex; flex-direction: column; gap: 8px; align-items: flex-start; margin-top: 10px; }
        .banner-actions form { margin: 0; }
        .banner-actions .btn { width: 100px; text-align: center; }

        /* --- NEW: Modal CSS --- */
        .modal { display: none; position: fixed; z-index: 1050; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.5); }
        .modal-content { background-color: #fefefe; margin: 8% auto; border: 1px solid #888; width: 90%; max-width: 600px; border-radius: 5px; box-shadow: 0 5px 15px rgba(0,0,0,0.2); display: flex; flex-direction: column; }
        .modal-content.large { max-width: 800px; }
        .modal-header { padding: 15px 25px; border-bottom: 1px solid #e5e5e5; display: flex; justify-content: space-between; align-items: center; }
        .modal-header h3 { margin: 0; font-size: 1.3rem; color: var(--primary-color); }
        .close { color: #aaa; font-size: 28px; font-weight: bold; line-height: 1; cursor: pointer; }
        .close:hover, .close:focus { color: black; text-decoration: none; }
        .modal-body { padding: 20px 25px; flex-grow: 1; overflow-y: auto; max-height: 65vh; }
        .modal-body .form-group { margin-bottom: 15px; }
        .modal-footer { padding: 15px 25px; text-align: right; border-top: 1px solid #e5e5e5; background-color: #f9f9f9; border-bottom-left-radius: 5px; border-bottom-right-radius: 5px;}
        .modal-footer .btn + .btn { margin-left: 10px; }

        /* Responsive Adjustments */
        @media (min-width: 768px) {
            .add-announcement-form button { width: auto; display: inline-block; }
            .banner-upload-form button { grid-column: auto; }
            .banner-actions { flex-direction: row; align-items: center; flex-wrap: wrap; }
            .banner-actions .btn { width: auto; }
        }
        @media (max-width: 768px) {
            .sidebar { width: 80px; }
            .sidebar-header h3, .sidebar-menu a span { display: none; }
            .sidebar-menu a { justify-content: center; padding: 15px 5px; }
            .sidebar-menu i { margin-right: 0; font-size: 1.3rem; }
            .main-content { margin-left: 80px; }
            .modal-content { width: 95%; margin: 5% auto; } /* Adjust modal for smaller screens */
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
             <div class="sidebar-header"><h3>AgriMarket Admin</h3></div>
             <div class="sidebar-menu">
                <ul>
                    <li><a href="adminDashboard-page.php" class="active"><i class="fas fa-tachometer-alt"></i> <span>Dashboard</span></a></li>
                    <li><a href="staffManagement-page.php"><i class="fas fa-user-shield"></i> <span>Staff Management</span></a></li>
                    <li><a href="productCategories-page.php"><i class="fas fa-boxes"></i> <span>Product Categories</span></a></li>
                    <li><a href="websiteSettings-page.php"><i class="fas fa-cog"></i> <span>Website Settings</span></a></li>
                    <li><a href="reportingAnalytics-page.php"><i class="fas fa-chart-line"></i> <span>Reports and Analytics</span></a></li>
                    <li><a href="refund-page.php"><i class="fas fa-undo"></i> <span>Refund Processing</span></a></li>
                    
                    <!-- Add a separator line and then the home button -->
                    <li style="border-top: 1px solid rgba(255,255,255,0.1); margin-top: 15px; padding-top: 15px;"></li>
                    <li><a href="home-page.php"><i class="fas fa-home"></i> <span>Back to Home</span></a></li>
                </ul>
            </div>
         </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h2>Website Settings</h2>
            </div>

            <!-- Display Session Messages -->
            <?php if (isset($_SESSION['message'])): ?>
                <div class="message <?php echo $_SESSION['message']['type']; ?>">
                    <?php echo htmlspecialchars($_SESSION['message']['text']); unset($_SESSION['message']); ?>
                </div>
            <?php endif; ?>

            <!-- Announcements Section -->
            <div class="table-container">
                <h3>Manage Announcements</h3>
                <!-- Add Announcement Form -->
                <form action="components/includes/addAnnouncement.php" method="POST" class="add-announcement-form" style="margin-bottom: 30px;">
                    <div class="form-group">
                        <label for="announcementText">New Announcement Text</label>
                        <textarea id="announcementText" name="announcement_text" rows="3" required placeholder="Enter announcement text..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Add Announcement</button>
                </form>

                <!-- Announcements Table -->
                <table>
                     <thead>
                         <tr>
                             <th style="width: 60%;">Announcement Text</th>
                             <th>Date Created</th>
                             <th>Action</th>
                         </tr>
                     </thead>
                     <tbody>
                          <?php if (!empty($announcements)): ?>
                             <?php foreach ($announcements as $announcement): ?>
                             <tr data-announcement-id="<?php echo $announcement['id']; ?>">
                                 <td class="announcement-text-cell">
                                     <span class="display-text"><?php echo nl2br(htmlspecialchars($announcement['text'])); ?></span>
                                     <form action="components/includes/updateAnnouncement.php" method="POST" class="edit-form" style="display: none;" id="edit-form-<?php echo $announcement['id']; ?>">
                                         <input type="hidden" name="announcement_id" value="<?php echo $announcement['id']; ?>">
                                         <textarea name="announcement_text" class="edit-textarea" rows="4"><?php echo htmlspecialchars($announcement['text']); ?></textarea>
                                     </form>
                                 </td>
                                 <td><?php echo htmlspecialchars(date('d M Y, H:i', strtotime($announcement['created_at']))); ?></td>
                                 <td class="action-cell">
                                     <form action="components/includes/deleteAnnouncement.php" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this announcement?');">
                                         <input type="hidden" name="announcement_id" value="<?php echo $announcement['id']; ?>">
                                         <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                     </form>
                                     <button type="button" class="btn btn-warning btn-sm edit-btn" onclick="toggleEditMode(this)">Edit</button>
                                     <button type="submit" class="btn btn-success btn-sm save-btn" style="display: none;" form="edit-form-<?php echo $announcement['id']; ?>">Save</button>
                                     <button type="button" class="btn btn-secondary btn-sm cancel-btn" style="display: none;" onclick="cancelEditMode(this)">Cancel</button>
                                 </td>
                             </tr>
                             <?php endforeach; ?>
                         <?php else: ?>
                             <tr><td colspan="3" style="text-align: center;">No announcements found. Add one above!</td></tr>
                         <?php endif; ?>
                     </tbody>
                </table>
            </div>

            <!-- Promotion Banner Section -->
            <div class="table-container">
                <h3>Manage Promotion Banner</h3>
                 <!-- Upload Banner Form -->
                <form action="components/includes/upload_banner.php" method="POST" enctype="multipart/form-data" class="banner-upload-form">
                     <h4>Upload New Banner</h4>
                      <div class="form-grid">
                          <div class="form-group">
                              <label for="banner_image">Banner Image*</label>
                              <input type="file" id="banner_image" name="banner_image" accept="image/jpeg, image/png, image/gif, image/webp" required>
                              <small>Recommended size: approx. 1200px wide. Max 5MB.</small>
                          </div>
                          <div class="form-group">
                              <label for="alt_text">Alt Text (Optional)</label>
                              <input type="text" id="alt_text" name="alt_text" placeholder="Describe the banner image">
                          </div>
                      </div>
                      <button type="submit" class="btn btn-primary">Upload Banner</button>
                 </form>

                 <!-- List Existing Banners -->
                 <h4>Current Banners</h4>
                 <?php if (!empty($banners)): ?>
                     <ul class="banner-list">
                        <?php foreach ($banners as $banner): ?>
                            <li class="banner-item">
                            <div class="banner-thumbnail">
                                <img src="<?php echo htmlspecialchars($banner['image_path']); ?>" alt="<?php echo htmlspecialchars($banner['alt_text'] ?? 'Banner Image'); ?>">
                            </div>
                            <div class="banner-info">
                                     <p><strong>Status:</strong> <span class="banner-status <?php echo $banner['is_active'] ? 'active' : 'inactive'; ?>"><?php echo $banner['is_active'] ? 'Active' : 'Inactive'; ?></span></p>
                                     <p><strong>Alt Text:</strong> <?php echo htmlspecialchars($banner['alt_text'] ?? '<em>None</em>'); ?></p>
                                     <p><strong>Uploaded:</strong> <?php echo htmlspecialchars(date('d M Y, H:i', strtotime($banner['uploaded_at']))); ?></p>
                                      <div class="banner-actions">
                                          <form action="components/includes/toggle_banner_status.php" method="POST" style="display: inline;">
                                              <input type="hidden" name="banner_id" value="<?php echo $banner['id']; ?>">
                                              <?php if ($banner['is_active']): ?>
                                                  <input type="hidden" name="action" value="deactivate"><button type="submit" class="btn btn-secondary btn-sm">Deactivate</button>
                                              <?php else: ?>
                                                  <input type="hidden" name="action" value="activate"><button type="submit" class="btn btn-success btn-sm">Activate</button>
                                              <?php endif; ?>
                                          </form>
                                          <form action="components/includes/delete_banner.php" method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this banner permanently? This cannot be undone.');">
                                              <input type="hidden" name="banner_id" value="<?php echo $banner['id']; ?>">
                                              <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                          </form>
                                      </div>
                                 </div>
                             </li>
                         <?php endforeach; ?>
                     </ul>
                 <?php else: ?>
                     <p style="text-align: center; padding: 20px 0;">No promotion banners have been uploaded yet.</p>
                 <?php endif; ?>
            </div>

            <!-- Knowledge Hub Section -->
            <div class="table-container">
                <h3>Manage Knowledge Hub</h3>
                <!-- Add Knowledge Hub Article Form -->
                <form action="components/includes/add_knowledge_article.php" method="POST" class="add-knowledge-form" style="margin-bottom: 30px; padding-bottom: 20px; border-bottom: 1px solid #eee;">
                    <h4>Add New Article</h4>
                     <div class="form-group">
                         <label for="knowledgeTitle">Article Title*</label>
                         <input type="text" id="knowledgeTitle" name="title" required placeholder="Enter the title of the article..." maxlength="255">
                     </div>
                     <div class="form-group">
                         <label for="knowledgeContent">Article Content*</label>
                         <textarea id="knowledgeContent" name="content" rows="8" required placeholder="Enter the full content of the article..."></textarea>
                     </div>
                     <div class="form-group">
                         <label for="is_published">Status</label>
                         <select name="is_published" id="is_published">
                             <option value="1" selected>Published (Visible to Users)</option>
                             <option value="0">Draft (Hidden from Users)</option>
                         </select>
                     </div>
                     <button type="submit" class="btn btn-primary">Add Article</button>
                </form>

                <!-- List Existing Knowledge Hub Articles -->
                <h4>Current Articles</h4>
                <?php if (!empty($knowledgeArticles)): ?>
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 40%;">Title</th>
                                <th>Status</th>
                                <th>Created Date</th>
                                <th style="width: 25%;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($knowledgeArticles as $article): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($article['title']); ?></td>
                                    <td><span class="banner-status <?php echo $article['is_published'] ? 'active' : 'inactive'; ?>"><?php echo $article['is_published'] ? 'Published' : 'Draft'; ?></span></td>
                                    <td><?php echo htmlspecialchars(date('d M Y, H:i', strtotime($article['created_at']))); ?></td>
                                    <td class="action-cell">
                                        <form action="components/includes/toggle_knowledge_status.php" method="POST" style="display: inline;">
                                            <input type="hidden" name="article_id" value="<?php echo $article['id']; ?>">
                                            <?php if ($article['is_published']): ?>
                                                <input type="hidden" name="action" value="unpublish"><button type="submit" class="btn btn-secondary btn-sm" title="Make Draft">Unpublish</button>
                                            <?php else: ?>
                                                <input type="hidden" name="action" value="publish"><button type="submit" class="btn btn-success btn-sm" title="Make Visible">Publish</button>
                                            <?php endif; ?>
                                        </form>
                                        <form action="components/includes/delete_knowledge_article.php" method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this article permanently?');">
                                            <input type="hidden" name="article_id" value="<?php echo $article['id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                        <!-- === MODIFIED Edit Button === -->
                                        <button type="button" class="btn btn-warning btn-sm edit-knowledge-btn" onclick="openEditKnowledgeModal(<?php echo $article['id']; ?>)">Edit</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="text-align: center; padding: 20px 0;">No knowledge hub articles found. Add one above!</p>
                <?php endif; ?>
            </div> <!-- /table-container for Knowledge Hub -->

            <!-- Footer -->
            <footer style="text-align: center; padding-top: 30px; margin-top: 20px; border-top: 1px solid #eee; color: #666; font-size: 0.9rem;">
               <p>AgriMarket Solutions © <?php echo date('Y'); ?> | Admin Panel</p>
           </footer>

        </div> <!-- /main-content -->
    </div> <!-- /dashboard-container -->

    <!-- ==================== Edit Knowledge Hub Article Modal HTML ==================== -->
    <div id="editKnowledgeModal" class="modal"> <!-- Style already defined in <head> -->
        <div class="modal-content large">
            <div class="modal-header">
                <h3>Edit Knowledge Hub Article</h3>
                <span class="close" onclick="closeModal('editKnowledgeModal')">×</span>
            </div>
            <div class="modal-body">
                <form id="editKnowledgeForm">
                    <input type="hidden" id="edit_article_id" name="article_id">
                    <div class="form-group">
                        <label for="edit_knowledgeTitle">Article Title*</label>
                        <input type="text" id="edit_knowledgeTitle" name="title" required placeholder="Enter the title..." maxlength="255">
                    </div>
                    <div class="form-group">
                        <label for="edit_knowledgeContent">Article Content*</label>
                        <textarea id="edit_knowledgeContent" name="content" rows="10" required placeholder="Enter the full content..."></textarea>
                    </div>
                    <div class="form-group">
                        <label for="edit_is_published">Status</label>
                        <select name="is_published" id="edit_is_published">
                            <option value="1">Published (Visible to Users)</option>
                            <option value="0">Draft (Hidden from Users)</option>
                        </select>
                    </div>
                     <div id="editKnowledgeError" class="message error" style="display: none; margin-top: 15px;"></div>
                </form>
            </div>
            <div class="modal-footer">
                 <button type="button" class="btn btn-secondary" onclick="closeModal('editKnowledgeModal')">Cancel</button>
                 <button type="submit" class="btn btn-success" form="editKnowledgeForm">Save Changes</button>
            </div>
        </div>
    </div>
    <!-- ==================== End Edit Modal ==================== -->


    <script>
        // --- START: JavaScript for Announcement Inline Editing ---
        function toggleEditMode(editButton) {
            const row = editButton.closest('tr');
            const textCell = row.querySelector('.announcement-text-cell');
            const displaySpan = textCell.querySelector('.display-text');
            const editForm = textCell.querySelector('.edit-form');
            const editTextArea = editForm.querySelector('.edit-textarea');

            const actionCell = row.querySelector('.action-cell');
            const saveButton = actionCell.querySelector('.save-btn');
            const cancelButton = actionCell.querySelector('.cancel-btn');
            const deleteButtonForm = actionCell.querySelector('form[action*="deleteAnnouncement.php"]');

            const announcementId = row.dataset.announcementId;
            // Ensure the form has the unique ID if it wasn't set in PHP (it is in this case)
            if (!editForm.id) editForm.id = `edit-form-${announcementId}`;
            // Link save button to this specific form
            saveButton.setAttribute('form', editForm.id);

            displaySpan.style.display = 'none';
            editForm.style.display = 'block';
            editTextArea.style.display = 'block';
            editTextArea.focus();

            editButton.style.display = 'none';
            if (deleteButtonForm) deleteButtonForm.style.display = 'none';
            saveButton.style.display = 'inline-block';
            cancelButton.style.display = 'inline-block';
        }

        function cancelEditMode(cancelButton) {
            const row = cancelButton.closest('tr');
            const textCell = row.querySelector('.announcement-text-cell');
            const displaySpan = textCell.querySelector('.display-text');
            const editForm = textCell.querySelector('.edit-form');

            const actionCell = row.querySelector('.action-cell');
            const editButton = actionCell.querySelector('.edit-btn');
            const saveButton = actionCell.querySelector('.save-btn');
            const deleteButtonForm = actionCell.querySelector('form[action*="deleteAnnouncement.php"]');

            displaySpan.style.display = 'block';
            editForm.style.display = 'none';

            editButton.style.display = 'inline-block';
            if (deleteButtonForm) deleteButtonForm.style.display = 'inline-block';
            saveButton.style.display = 'none';
            cancelButton.style.display = 'none';
        }
         // --- END: JavaScript for Announcement Inline Editing ---


         // --- START: JavaScript for Knowledge Hub Edit Modal ---
         const editModal = document.getElementById('editKnowledgeModal');
         const editForm = document.getElementById('editKnowledgeForm');
         const editArticleIdInput = document.getElementById('edit_article_id');
         const editTitleInput = document.getElementById('edit_knowledgeTitle');
         const editContentInput = document.getElementById('edit_knowledgeContent');
         const editStatusSelect = document.getElementById('edit_is_published');
         const editErrorDiv = document.getElementById('editKnowledgeError');

         // Generic function to close any modal by ID
         function closeModal(modalId) {
             const modal = document.getElementById(modalId);
             if (modal) {
                 modal.style.display = 'none';
                 const errorDiv = modal.querySelector('.message.error');
                 if (errorDiv) errorDiv.style.display = 'none'; // Hide errors on close
             }
         }

         // Function to open and populate the edit modal
         async function openEditKnowledgeModal(articleId) {
             // Basic check if modal elements exist
             if (!editModal || !editForm || !editArticleIdInput || !editTitleInput || !editContentInput || !editStatusSelect || !editErrorDiv) {
                 console.error("Edit modal JS elements not found!");
                 alert("Error: Could not initialize article editing interface.");
                 return;
             }

             editErrorDiv.style.display = 'none';
             editForm.reset(); // Reset form fields
             editModal.style.display = 'block';
             editArticleIdInput.value = articleId;

             editTitleInput.disabled = true; // Disable inputs while loading
             editContentInput.disabled = true;
             editStatusSelect.disabled = true;
             editTitleInput.value = "Loading...";
             editContentInput.value = "Loading...";

             try {
                 // --- Adjust fetch path if your includes folder is different ---
                 const response = await fetch(`components/includes/get_knowledge_article_details.php?id=${articleId}`);
                 if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
                 const data = await response.json();
                 if (data.error) throw new Error(data.error);

                 if (data.article) {
                     editTitleInput.value = data.article.title || '';
                     editContentInput.value = data.article.content || '';
                     // Ensure value is treated as string for comparison if needed, '0' or '1'
                     editStatusSelect.value = String(data.article.is_published ?? '1');
                 } else {
                     throw new Error("Article data not found.");
                 }
             } catch (error) {
                 console.error('Failed to fetch article details:', error);
                 editErrorDiv.textContent = `Error loading details: ${error.message}. Please close and try again.`;
                 editErrorDiv.style.display = 'block';
                 editTitleInput.value = ""; // Clear loading text on error
                 editContentInput.value = "";
             } finally {
                  editTitleInput.disabled = false; // Re-enable inputs
                  editContentInput.disabled = false;
                  editStatusSelect.disabled = false;
                  // Clear loading text if successful and fields are now populated
                  if(editTitleInput.value === "Loading...") editTitleInput.value = "";
                  if(editContentInput.value === "Loading...") editContentInput.value = "";
             }
         }

         // Handle the edit form submission using Fetch API
         if(editForm) { // Ensure form exists before adding listener
             editForm.addEventListener('submit', async function(event) {
                 event.preventDefault();
                 editErrorDiv.style.display = 'none';

                 const formData = new FormData(editForm);
                 if (!formData.get('title').trim() || !formData.get('content').trim()) {
                      editErrorDiv.textContent = 'Title and Content cannot be empty.';
                      editErrorDiv.style.display = 'block';
                      return;
                 }

                 const saveButton = editForm.closest('.modal').querySelector('button[type="submit"]');
                 const originalButtonText = saveButton.textContent;
                 saveButton.disabled = true;
                 saveButton.textContent = 'Saving...';

                 try {
                     // --- Adjust fetch path and ensure PHP file is named edit_knowledge_article.php ---
                     const response = await fetch('components/includes/edit_knowledge_article.php', {
                         method: 'POST',
                         body: formData
                     });

                     // Try to parse JSON regardless of ok status to get potential error message
                     let result = {};
                      try {
                          result = await response.json();
                      } catch (e) {
                          // Response wasn't JSON, handle as generic HTTP error
                           if (!response.ok) {
                              throw new Error(`HTTP error! Status: ${response.status} - ${response.statusText}`);
                           } else {
                               // Response was ok but not JSON? Unexpected.
                               throw new Error('Received non-JSON response from server.');
                           }
                      }

                     if (!response.ok) { // Check ok status AFTER trying to parse JSON
                          throw new Error(result.message || `HTTP error! Status: ${response.status}`);
                     }


                     if (result.success) {
                         closeModal('editKnowledgeModal');
                         location.reload(); // Reload page to see changes
                         // alert('Article updated successfully!'); // Optional alternative
                     } else {
                         throw new Error(result.message || 'Failed to update article.');
                     }

                 } catch (error) {
                     console.error('Failed to update article:', error);
                     editErrorDiv.textContent = `Error saving changes: ${error.message}`;
                     editErrorDiv.style.display = 'block';
                 } finally {
                      saveButton.disabled = false;
                      saveButton.textContent = originalButtonText;
                 }
             });
        } else {
            console.error("Edit knowledge form element not found for event listener setup.");
        }

         // Close modal on outside click
         window.addEventListener('click', function(event) {
              if (event.target == editModal) {
                  closeModal('editKnowledgeModal');
              }
          });
          // --- END: JavaScript for Knowledge Hub Edit Modal ---

    </script>

</body>
</html>