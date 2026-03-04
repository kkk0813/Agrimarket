<?php
session_start();

$projectRoot = dirname(dirname(dirname(__FILE__)));

require_once $projectRoot . '/classes/Database.php';
require_once $projectRoot . '/classes/User.php';

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data and sanitize
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';
    $redirect = htmlspecialchars($_POST['redirect'] ?? 'home-page.php', ENT_QUOTES, 'UTF-8');
    
    // Validate input
    $errors = [];
    if (empty($email)) {
        $errors[] = "Email is required";
    }
    if (empty($password)) {
        $errors[] = "Password is required";
    }
    
    // If no errors, attempt login
    if (empty($errors)) {
        try {
            // Get database connection
            $db = Database::getInstance();
            
            // Create user object
            $user = new User($db);
            
            // Attempt login
            if ($user->login($email, $password)) {
                // Save user data to session
                $user->saveToSession();
                
                // Redirect with success message
                $_SESSION['success_message'] = "Welcome back, " . $user->getUsername() . "!";
                header("Location: ../../" . $redirect);
                exit;
            } else {
                $errors[] = "Invalid email or password";
            }
        } catch (Exception $e) {
            $errors[] = "Login error: " . $e->getMessage();
        }
    }
    
    // If there were errors, redirect back with error messages
    if (!empty($errors)) {
        $_SESSION['login_errors'] = $errors;
        header("Location: ../../login-page.php" . (isset($_POST['redirect']) ? "?redirect=" . urlencode($_POST['redirect']) : ""));
        exit;
    }
} else {
    // If not a POST request, redirect to login page
    header("Location: ../../login-page.php");
    exit;
}
?>