<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

/**
 * Login Process Controller
 * Handles user authentication
 */

// Include configuration and auth functions
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/auth.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/functions.php';

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $username = sanitize($_POST['username']);
    $password = $_POST['password']; // Don't sanitize password
    
    // Validate input
    if (empty($username) || empty($password)) {
        setMessage('Please enter both username and password', 'danger');
        header('Location: ' . SITE_URL . '/views/auth/login.php');
        exit;
    }
    
    // Authenticate user
    $user = authenticateUser($username, $password);
    
    if ($user) {
        // Create user session
        createUserSession($user);
        // Redirect is handled by createUserSession
    } else {
        // Authentication failed
        setMessage('Invalid username or password', 'danger');
        header('Location: ' . SITE_URL . '/views/auth/login.php');
        exit;
    }
} else {
    // If not POST request, redirect to login page
    header('Location: ' . SITE_URL . '/views/auth/login.php');
    exit;
}
?>
