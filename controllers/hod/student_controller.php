<?php
/**
 * HOD Student Controller
 * Handles CRUD operations for students by HOD
 */

// Include configuration and authentication
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/auth.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/functions.php';

// Require HOD role
requireRole('hod');

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    // Create or update student
    if ($action === 'create' || $action === 'update') {
        // Get form data
        $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
        $username = sanitize($_POST['username']);
        $fullName = sanitize($_POST['full_name']);
        $email = sanitize($_POST['email']);
        $departmentId = $_SESSION['department_id']; // HOD can only add students to their department
        
        // Validate input
        if (empty($username) || empty($fullName) || empty($email)) {
            setMessage('Please fill in all required fields', 'danger');
            header('Location: ' . SITE_URL . '/views/hod/students.php?action=' . ($action === 'create' ? 'add' : 'edit&id=' . $userId));
            exit;
        }
        
        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setMessage('Please enter a valid email address', 'danger');
            header('Location: ' . SITE_URL . '/views/hod/students.php?action=' . ($action === 'create' ? 'add' : 'edit&id=' . $userId));
            exit;
        }
        
        global $conn;
        
        // Check if username is taken
        if (isUsernameTaken($username, $userId)) {
            setMessage('Username is already taken', 'danger');
            header('Location: ' . SITE_URL . '/views/hod/students.php?action=' . ($action === 'create' ? 'add' : 'edit&id=' . $userId));
            exit;
        }
        
        // Check if email is taken
        if (isEmailTaken($email, $userId)) {
            setMessage('Email is already taken', 'danger');
            header('Location: ' . SITE_URL . '/views/hod/students.php?action=' . ($action === 'create' ? 'add' : 'edit&id=' . $userId));
            exit;
        }
        
        if ($action === 'create') {
            // Create new student
            // Default password is "password123" - should be changed on first login
            $password = password_hash('password123', PASSWORD_DEFAULT);
            $role = 'student';
            
            $stmt = $conn->prepare("
                INSERT INTO users (username, password, full_name, email, role, department_id) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("sssssi", $username, $password, $fullName, $email, $role, $departmentId);
            
            if ($stmt->execute()) {
                $userId = $conn->insert_id;
                logAction($_SESSION['user_id'], 'Created new student: ' . $username, 'ID: ' . $userId);
                setMessage('Student created successfully. Default password is "password123"', 'success');
            } else {
                setMessage('Error creating student: ' . $conn->error, 'danger');
            }
        } else {
            // Update existing student
            // First check if the student belongs to this HOD's department
            $stmt = $conn->prepare("SELECT department_id FROM users WHERE id = ? AND role = 'student'");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                setMessage('Student not found', 'danger');
                header('Location: ' . SITE_URL . '/views/hod/students.php');
                exit;
            }
            
            $student = $result->fetch_assoc();
            
            // Verify that the student belongs to the HOD's department
            if ($student['department_id'] != $departmentId) {
                setMessage('You do not have permission to edit this student', 'danger');
                header('Location: ' . SITE_URL . '/views/hod/students.php');
                exit;
            }
            
            // Update the student
            $stmt = $conn->prepare("
                UPDATE users 
                SET username = ?, full_name = ?, email = ? 
                WHERE id = ?
            ");
            $stmt->bind_param("sssi", $username, $fullName, $email, $userId);
            
            if ($stmt->execute()) {
                logAction($_SESSION['user_id'], 'Updated student: ' . $username, 'ID: ' . $userId);
                setMessage('Student updated successfully', 'success');
            } else {
                setMessage('Error updating student: ' . $conn->error, 'danger');
            }
        }
        
        header('Location: ' . SITE_URL . '/views/hod/students.php');
        exit;
    }
    
    // Reset password
    elseif ($action === 'reset_password') {
        $userId = (int)$_POST['user_id'];
        $departmentId = $_SESSION['department_id'];
        
        global $conn;
        
        // Check if the student belongs to this HOD's department
        $stmt = $conn->prepare("SELECT username FROM users WHERE id = ? AND role = 'student' AND department_id = ?");
        $stmt->bind_param("ii", $userId, $departmentId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            setMessage('Student not found or you do not have permission to reset their password', 'danger');
            header('Location: ' . SITE_URL . '/views/hod/students.php');
            exit;
        }
        
        $student = $result->fetch_assoc();
        
        // Reset password to "password123"
        $password = password_hash('password123', PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $password, $userId);
        
        if ($stmt->execute()) {
            logAction($_SESSION['user_id'], 'Reset password for student: ' . $student['username'], 'ID: ' . $userId);
            setMessage('Password reset successfully. New password is "password123"', 'success');
        } else {
            setMessage('Error resetting password: ' . $conn->error, 'danger');
        }
        
        header('Location: ' . SITE_URL . '/views/hod/students.php');
        exit;
    }
    
    // Delete student
    elseif ($action === 'delete') {
        $userId = (int)$_POST['user_id'];
        $departmentId = $_SESSION['department_id'];
        
        global $conn;
        
        // Check if the student belongs to this HOD's department
        $stmt = $conn->prepare("SELECT username FROM users WHERE id = ? AND role = 'student' AND department_id = ?");
        $stmt->bind_param("ii", $userId, $departmentId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            setMessage('Student not found or you do not have permission to delete them', 'danger');
            header('Location: ' . SITE_URL . '/views/hod/students.php');
            exit;
        }
        
        $student = $result->fetch_assoc();
        
        // Delete the student
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        
        if ($stmt->execute()) {
            logAction($_SESSION['user_id'], 'Deleted student: ' . $student['username'], 'ID: ' . $userId);
            setMessage('Student deleted successfully', 'success');
        } else {
            setMessage('Error deleting student: ' . $conn->error, 'danger');
        }
        
        header('Location: ' . SITE_URL . '/views/hod/students.php');
        exit;
    }
}

// If not a POST request, redirect to students page
header('Location: ' . SITE_URL . '/views/hod/students.php');
exit;
?>
