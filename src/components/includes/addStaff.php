<?php
// components/includes/addStaff.php

require_once 'PDOconn.php'; // Adjust path if needed

header('Content-Type: application/json'); // Response type

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

// Get POST data
$username = trim($_POST['username'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? ''; // Don't trim password initially
$confirmPassword = $_POST['confirm_password'] ?? '';

// --- Basic Server-Side Validation ---
$errors = [];
if (empty($username)) {
    $errors[] = 'Username is required.';
}
if (empty($email)) {
    $errors[] = 'Email is required.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Invalid email format.';
}
if (empty($password)) {
    $errors[] = 'Password is required.';
} elseif (strlen($password) < 8) {
    $errors[] = 'Password must be at least 8 characters long.';
}
if ($password !== $confirmPassword) {
    $errors[] = 'Passwords do not match.';
}

// If validation errors exist, return them
if (!empty($errors)) {
    echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
    exit;
}

// --- Check for existing username or email ---
try {
    $checkSql = "SELECT user_id FROM users WHERE username = :username OR email = :email LIMIT 1";
    $checkStmt = $pdo->prepare($checkSql);
    $checkStmt->bindParam(':username', $username, PDO::PARAM_STR);
    $checkStmt->bindParam(':email', $email, PDO::PARAM_STR);
    $checkStmt->execute();

    if ($checkStmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Username or Email already exists.']);
        exit;
    }

} catch (PDOException $e) {
    // Log error in production
    echo json_encode(['success' => false, 'message' => 'Database error during check: ' . $e->getMessage()]);
    exit;
}


// --- Hash the password ---
// IMPORTANT: Never store plain text passwords!
$hashedPassword = password_hash($password, PASSWORD_DEFAULT); // Or PASSWORD_BCRYPT
if ($hashedPassword === false) {
     echo json_encode(['success' => false, 'message' => 'Failed to hash password.']);
     exit;
}


// --- Insert the new staff user ---
try {
    $insertSql = "INSERT INTO users (username, email, password, user_type, status)
                  VALUES (:username, :email, :password, :user_type, :status)";
    $insertStmt = $pdo->prepare($insertSql);

    $userType = 'staff';   // Set the user type
    $status = 'active';  // Set default status

    $insertStmt->bindParam(':username', $username, PDO::PARAM_STR);
    $insertStmt->bindParam(':email', $email, PDO::PARAM_STR);
    $insertStmt->bindParam(':password', $hashedPassword, PDO::PARAM_STR); // Store the HASHED password
    $insertStmt->bindParam(':user_type', $userType, PDO::PARAM_STR);
    $insertStmt->bindParam(':status', $status, PDO::PARAM_STR);

    if ($insertStmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Staff member added successfully.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to add staff member to database.']);
    }

} catch (PDOException $e) {
     // Log error in production
     echo json_encode(['success' => false, 'message' => 'Database error during insert: ' . $e->getMessage()]);
     exit;
}

exit;
?>