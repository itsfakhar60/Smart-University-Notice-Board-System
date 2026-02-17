<?php
/**
 * Profile Controller
 * Handles profile updates and password changes for all user roles
 */

// Include configuration and authentication
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/auth.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/functions.php';

// Require login
requireLogin();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    // Update profile
    if ($action === 'update_profile') {
        // Check if user is a student - students cannot update their profile
        if ($_SESSION['role'] === 'student') {
            setMessage('Students cannot update their profile information. Please contact your department HOD.', 'danger');
            header('Location: ' . SITE_URL . '/views/student/profile.php');
            exit;
        }
        
        // Get form data
        $fullName = sanitize($_POST['full_name']);
        $email = sanitize($_POST['email']);
        $userId = $_SESSION['user_id'];
        
        // Validate input
        if (empty($fullName) || empty($email)) {
            setMessage('Please fill in all required fields', 'danger');
            header('Location: ' . SITE_URL . '/views/' . $_SESSION['role'] . '/profile.php');
            exit;
        }
        
        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setMessage('Please enter a valid email address', 'danger');
            header('Location: ' . SITE_URL . '/views/' . $_SESSION['role'] . '/profile.php');
            exit;
        }
        
        global $conn;
        
        // Check if email is taken by another user
        if (isEmailTaken($email, $userId)) {
            setMessage('Email is already taken by another user', 'danger');
            header('Location: ' . SITE_URL . '/views/' . $_SESSION['role'] . '/profile.php');
            exit;
        }
        
        // Update profile
        $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?");
        $stmt->bind_param("ssi", $fullName, $email, $userId);
        
        if ($stmt->execute()) {
            // Update session data
            $_SESSION['full_name'] = $fullName;
            $_SESSION['email'] = $email;
            
            logAction($userId, 'Updated profile information');
            setMessage('Profile updated successfully', 'success');
        } else {
            setMessage('Error updating profile: ' . $conn->error, 'danger');
        }
        
        header('Location: ' . SITE_URL . '/views/' . $_SESSION['role'] . '/profile.php');
        exit;
    }
    
    // Change password
    elseif ($action === 'change_password') {
        // Get form data
        $currentPassword = $_POST['current_password'];
        $newPassword = $_POST['new_password'];
        $confirmPassword = $_POST['confirm_password'];
        $userId = $_SESSION['user_id'];
        
        // Validate input
        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            setMessage('Please fill in all password fields', 'danger');
            header('Location: ' . SITE_URL . '/views/' . $_SESSION['role'] . '/change_password.php');
            exit;
        }
        
        // Check if new password matches confirmation
        if ($newPassword !== $confirmPassword) {
            setMessage('New password and confirmation do not match', 'danger');
            header('Location: ' . SITE_URL . '/views/' . $_SESSION['role'] . '/change_password.php');
            exit;
        }
        
        // Check password length
        if (strlen($newPassword) < 8) {
            setMessage('New password must be at least 8 characters long', 'danger');
            header('Location: ' . SITE_URL . '/views/' . $_SESSION['role'] . '/change_password.php');
            exit;
        }
        
        global $conn;
        
        // Verify current password
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        if (!password_verify($currentPassword, $user['password'])) {
            setMessage('Current password is incorrect', 'danger');
            header('Location: ' . SITE_URL . '/views/' . $_SESSION['role'] . '/change_password.php');
            exit;
        }
        
        // Update password
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hashedPassword, $userId);
        
        if ($stmt->execute()) {
            logAction($userId, 'Changed password');
            setMessage('Password changed successfully', 'success');
        } else {
            setMessage('Error changing password: ' . $conn->error, 'danger');
        }
        
        header('Location: ' . SITE_URL . '/views/' . $_SESSION['role'] . '/profile.php');
        exit;
    }
}

// If not a POST request, redirect to profile page
header('Location: ' . SITE_URL . '/views/' . $_SESSION['role'] . '/profile.php');
exit;
?>
