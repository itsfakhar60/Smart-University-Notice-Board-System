<?php
/**
 * Admin User Controller
 * Handles CRUD operations for users (HODs and students)
 */

// Include configuration and authentication
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/auth.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/functions.php';

// Require admin role
requireRole('admin');

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    // Create or update user
    if ($action === 'create' || $action === 'update') {
        // Get form data
        $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
        $username = sanitize($_POST['username']);
        $fullName = sanitize($_POST['full_name']);
        $email = sanitize($_POST['email']);
        $role = sanitize($_POST['role']);
        $departmentId = isset($_POST['department_id']) ? (int)$_POST['department_id'] : null;
        
        // Validate input
        if (empty($username) || empty($fullName) || empty($email) || empty($role)) {
            setMessage('Please fill in all required fields', 'danger');
            header('Location: ' . SITE_URL . '/views/admin/' . ($role === 'hod' ? 'hods.php' : 'students.php') . '?action=' . ($action === 'create' ? 'add' : 'edit&id=' . $userId));
            exit;
        }
        
        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setMessage('Please enter a valid email address', 'danger');
            header('Location: ' . SITE_URL . '/views/admin/' . ($role === 'hod' ? 'hods.php' : 'students.php') . '?action=' . ($action === 'create' ? 'add' : 'edit&id=' . $userId));
            exit;
        }
        
        global $conn;
        
        // Check if username is taken
        if (isUsernameTaken($username, $userId)) {
            setMessage('Username is already taken', 'danger');
            header('Location: ' . SITE_URL . '/views/admin/' . ($role === 'hod' ? 'hods.php' : 'students.php') . '?action=' . ($action === 'create' ? 'add' : 'edit&id=' . $userId));
            exit;
        }
        
        // Check if email is taken
        if (isEmailTaken($email, $userId)) {
            setMessage('Email is already taken', 'danger');
            header('Location: ' . SITE_URL . '/views/admin/' . ($role === 'hod' ? 'hods.php' : 'students.php') . '?action=' . ($action === 'create' ? 'add' : 'edit&id=' . $userId));
            exit;
        }
        
        // For HOD role, check if department already has an HOD
        if ($role === 'hod' && $action === 'create') {
            $stmt = $conn->prepare("SELECT COUNT(*) as count FROM users WHERE role = 'hod' AND department_id = ?");
            $stmt->bind_param("i", $departmentId);
            $stmt->execute();
            $result = $stmt->get_result();
            $hodCount = $result->fetch_assoc()['count'];
            
            if ($hodCount > 0) {
                setMessage('This department already has an HOD assigned', 'danger');
                header('Location: ' . SITE_URL . '/views/admin/hods.php?action=add');
                exit;
            }
        }
        
        if ($action === 'create') {
            // Create new user
            // Default password is "password123" - should be changed on first login
            $password = password_hash('password123', PASSWORD_DEFAULT);
            
            $stmt = $conn->prepare("
                INSERT INTO users (username, password, full_name, email, role, department_id) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("sssssi", $username, $password, $fullName, $email, $role, $departmentId);
            
            if ($stmt->execute()) {
                $userId = $conn->insert_id;
                logAction($_SESSION['user_id'], 'Created new ' . strtoupper($role) . ' user: ' . $username, 'ID: ' . $userId);
                setMessage('User created successfully. Default password is "password123"', 'success');
            } else {
                setMessage('Error creating user: ' . $conn->error, 'danger');
            }
        } else {
            // Update existing user
            $stmt = $conn->prepare("
                UPDATE users 
                SET username = ?, full_name = ?, email = ?, department_id = ? 
                WHERE id = ?
            ");
            $stmt->bind_param("sssii", $username, $fullName, $email, $departmentId, $userId);
            
            if ($stmt->execute()) {
                logAction($_SESSION['user_id'], 'Updated ' . strtoupper($role) . ' user: ' . $username, 'ID: ' . $userId);
                setMessage('User updated successfully', 'success');
            } else {
                setMessage('Error updating user: ' . $conn->error, 'danger');
            }
        }
        
        header('Location: ' . SITE_URL . '/views/admin/' . ($role === 'hod' ? 'hods.php' : 'students.php'));
        exit;
    }
    
    // Reset password
    elseif ($action === 'reset_password') {
        $userId = (int)$_POST['user_id'];
        
        global $conn;
        
        // Get user details for logging
        $stmt = $conn->prepare("SELECT username, role FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        // Reset password to "password123"
        $password = password_hash('password123', PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $password, $userId);
        
        if ($stmt->execute()) {
            logAction($_SESSION['user_id'], 'Reset password for ' . strtoupper($user['role']) . ' user: ' . $user['username'], 'ID: ' . $userId);
            setMessage('Password reset successfully. New password is "password123"', 'success');
        } else {
            setMessage('Error resetting password: ' . $conn->error, 'danger');
        }
        
        header('Location: ' . SITE_URL . '/views/admin/' . ($user['role'] === 'hod' ? 'hods.php' : 'students.php'));
        exit;
    }
    
    // Delete user
    elseif ($action === 'delete') {
        $userId = (int)$_POST['user_id'];
        
        global $conn;
        
        // Get user details for logging
        $stmt = $conn->prepare("SELECT username, role FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        // Check if user has created notices
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM notices WHERE created_by = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $noticeCount = $result->fetch_assoc()['count'];
        
        if ($noticeCount > 0) {
            setMessage('Cannot delete user. This user has created notices.', 'danger');
            header('Location: ' . SITE_URL . '/views/admin/' . ($user['role'] === 'hod' ? 'hods.php' : 'students.php'));
            exit;
        }
        
        // Delete the user
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        
        if ($stmt->execute()) {
            logAction($_SESSION['user_id'], 'Deleted ' . strtoupper($user['role']) . ' user: ' . $user['username'], 'ID: ' . $userId);
            setMessage('User deleted successfully', 'success');
        } else {
            setMessage('Error deleting user: ' . $conn->error, 'danger');
        }
        
        header('Location: ' . SITE_URL . '/views/admin/' . ($user['role'] === 'hod' ? 'hods.php' : 'students.php'));
        exit;
    }
}

// If not a POST request, redirect to users page
header('Location: ' . SITE_URL . '/views/admin/users.php');
exit;
?>
