<?php
// components/includes/toggle_banner_status.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'PDOconn.php';

$redirect_location = '../../websiteSettings-page.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['banner_id']) && is_numeric($_POST['banner_id']) && isset($_POST['action'])) {

    $banner_id = (int)$_POST['banner_id'];
    $action = $_POST['action']; // 'activate' or 'deactivate'

    try {
        $pdo->beginTransaction();

        if ($action === 'activate') {
            // 1. Deactivate all other banners
            $deactivateSql = "UPDATE promotion_banners SET is_active = FALSE WHERE id != :id";
            $deactivateStmt = $pdo->prepare($deactivateSql);
            $deactivateStmt->bindParam(':id', $banner_id, PDO::PARAM_INT);
            $deactivateStmt->execute();

            // 2. Activate the selected banner
            $activateSql = "UPDATE promotion_banners SET is_active = TRUE WHERE id = :id";
            $activateStmt = $pdo->prepare($activateSql);
            $activateStmt->bindParam(':id', $banner_id, PDO::PARAM_INT);
            if ($activateStmt->execute()) {
                 $_SESSION['message'] = ['type' => 'success', 'text' => 'Banner activated successfully.'];
            } else {
                 throw new Exception("Failed to activate banner.");
            }

        } elseif ($action === 'deactivate') {
            // Deactivate the selected banner
            $deactivateSql = "UPDATE promotion_banners SET is_active = FALSE WHERE id = :id";
            $deactivateStmt = $pdo->prepare($deactivateSql);
            $deactivateStmt->bindParam(':id', $banner_id, PDO::PARAM_INT);
             if ($deactivateStmt->execute()) {
                 $_SESSION['message'] = ['type' => 'success', 'text' => 'Banner deactivated successfully.'];
            } else {
                 throw new Exception("Failed to deactivate banner.");
            }
        } else {
             $_SESSION['message'] = ['type' => 'error', 'text' => 'Invalid action specified.'];
             $pdo->rollBack(); // Rollback if action is invalid
             header("Location: " . $redirect_location); exit();
        }

        $pdo->commit(); // Commit transaction if all steps successful

    } catch (Exception $e) { // Catch both PDO and general Exceptions
        $pdo->rollBack();
        error_log("Banner status toggle error: " . $e->getMessage());
        $_SESSION['message'] = ['type' => 'error', 'text' => 'An error occurred while changing banner status.'];
    }

} else {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'Invalid request data for changing banner status.'];
}

header("Location: " . $redirect_location);
exit();
?>