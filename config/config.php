<?php
/**
 * Main Configuration File
 * Contains application-wide settings and constants
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Site settings
define('SITE_NAME', 'Smart University Notice Board');
define('SITE_URL', 'http://localhost/notice');
define('UPLOAD_DIR', $_SERVER['DOCUMENT_ROOT'] . '/notice/assets/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'pdf']);

// Include database configuration
require_once 'database.php';

// Error reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Time zone
date_default_timezone_set('Asia/Karachi');
?>
