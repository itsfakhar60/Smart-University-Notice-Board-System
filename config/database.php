<?php
/**
 * Database Configuration
 * This file contains the database connection settings
 */

// Database credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'notice_board');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set character set
$conn->set_charset("utf8");

// Ensure MySQL session uses the same timezone as PHP (Asia/Karachi)
// This aligns MySQL NOW() with application expectations
@$conn->query("SET time_zone = '+05:00'");
?>
