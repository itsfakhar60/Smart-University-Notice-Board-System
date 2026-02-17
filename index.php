<?php
/**
 * Main Entry Point
 * Redirects to appropriate page based on user role
 */

// Include configuration
require_once 'config/config.php';
require_once 'includes/auth.php';

// Check if user is logged in
if (isLoggedIn()) {
    // Redirect based on role
    redirectBasedOnRole($_SESSION['role']);
} else {
    // Redirect to login page
    header('Location: ' . SITE_URL . '/views/auth/login.php');
    exit;
}
?>
