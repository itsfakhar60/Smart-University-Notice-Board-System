<?php
/**
 * Logout Controller
 * Handles user logout
 */

// Include configuration and auth functions
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/auth.php';

// Logout user
logoutUser();
// Redirect is handled by logoutUser
?>
