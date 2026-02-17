<?php
/**
 * Admin Department Controller
 * Handles CRUD operations for departments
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
    
    // Create or update department
    if ($action === 'create' || $action === 'update') {
        // Get form data
        $departmentId = isset($_POST['department_id']) ? (int)$_POST['department_id'] : 0;
        $name = sanitize($_POST['name']);
        $description = sanitize($_POST['description']);
        
        // Validate input
        if (empty($name)) {
            setMessage('Department name is required', 'danger');
            header('Location: ' . SITE_URL . '/views/admin/departments.php?action=' . ($action === 'create' ? 'add' : 'edit&id=' . $departmentId));
            exit;
        }
        
        global $conn;
        
        if ($action === 'create') {
            // Create new department
            $stmt = $conn->prepare("INSERT INTO departments (name, description) VALUES (?, ?)");
            $stmt->bind_param("ss", $name, $description);
            
            if ($stmt->execute()) {
                $departmentId = $conn->insert_id;
                logAction($_SESSION['user_id'], 'Created new department: ' . $name, 'ID: ' . $departmentId);
                setMessage('Department created successfully', 'success');
            } else {
                setMessage('Error creating department: ' . $conn->error, 'danger');
            }
        } else {
            // Update existing department
            $stmt = $conn->prepare("UPDATE departments SET name = ?, description = ? WHERE id = ?");
            $stmt->bind_param("ssi", $name, $description, $departmentId);
            
            if ($stmt->execute()) {
                logAction($_SESSION['user_id'], 'Updated department: ' . $name, 'ID: ' . $departmentId);
                setMessage('Department updated successfully', 'success');
            } else {
                setMessage('Error updating department: ' . $conn->error, 'danger');
            }
        }
        
        header('Location: ' . SITE_URL . '/views/admin/departments.php');
        exit;
    }
    
    // Delete department
    elseif ($action === 'delete') {
        $departmentId = (int)$_POST['department_id'];
        
        global $conn;
        
        // Get department details for logging
        $stmt = $conn->prepare("SELECT name FROM departments WHERE id = ?");
        $stmt->bind_param("i", $departmentId);
        $stmt->execute();
        $result = $stmt->get_result();
        $department = $result->fetch_assoc();
        
        // Check if department has users
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM users WHERE department_id = ?");
        $stmt->bind_param("i", $departmentId);
        $stmt->execute();
        $result = $stmt->get_result();
        $userCount = $result->fetch_assoc()['count'];
        
        if ($userCount > 0) {
            setMessage('Cannot delete department. There are users assigned to this department.', 'danger');
            header('Location: ' . SITE_URL . '/views/admin/departments.php');
            exit;
        }
        
        // Check if department has notices
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM notices WHERE department_id = ?");
        $stmt->bind_param("i", $departmentId);
        $stmt->execute();
        $result = $stmt->get_result();
        $noticeCount = $result->fetch_assoc()['count'];
        
        if ($noticeCount > 0) {
            setMessage('Cannot delete department. There are notices associated with this department.', 'danger');
            header('Location: ' . SITE_URL . '/views/admin/departments.php');
            exit;
        }
        
        // Delete the department
        $stmt = $conn->prepare("DELETE FROM departments WHERE id = ?");
        $stmt->bind_param("i", $departmentId);
        
        if ($stmt->execute()) {
            logAction($_SESSION['user_id'], 'Deleted department: ' . $department['name'], 'ID: ' . $departmentId);
            setMessage('Department deleted successfully', 'success');
        } else {
            setMessage('Error deleting department: ' . $conn->error, 'danger');
        }
        
        header('Location: ' . SITE_URL . '/views/admin/departments.php');
        exit;
    }
}

// If not a POST request, redirect to departments page
header('Location: ' . SITE_URL . '/views/admin/departments.php');
exit;
?>
