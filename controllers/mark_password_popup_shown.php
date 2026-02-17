<?php
/**
 * Mark Password Popup Shown Controller
 * Marks that the password change popup has been shown to the user
 */

// Include configuration and authentication
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/auth.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/functions.php';

// Require login
requireLogin();

// Remove the password change required flag from session
if (isset($_SESSION['password_change_required'])) {
    unset($_SESSION['password_change_required']);
}

// Return success response
header('Content-Type: application/json');
echo json_encode(['success' => true]);
exit;
?>
