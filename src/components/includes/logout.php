<?php
session_start();

$projectRoot = dirname(dirname(dirname(__FILE__)));

require_once $projectRoot . '/classes/User.php';

// Use the static logout method from the User class
User::logout();

// Redirect to login page
header("Location: ../../login-page.php");
exit();
?>