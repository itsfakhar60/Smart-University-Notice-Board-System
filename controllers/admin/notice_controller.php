<?php
/**
 * Admin Notice Controller
 * Handles CRUD operations for notices by admin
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
    
    // Create or update notice
    if ($action === 'create' || $action === 'update') {
        // Get form data
        $noticeId = isset($_POST['notice_id']) ? (int)$_POST['notice_id'] : 0;
        $title = sanitize($_POST['title']);
        $description = sanitize($_POST['description']);
        $type = sanitize($_POST['type']);
        $departmentId = ($type === 'department') ? (int)$_POST['department_id'] : null;
        $isScheduled = isset($_POST['is_scheduled']) ? 1 : 0;
        // Handle active status based on scheduling
        if ($isScheduled) {
            $isActive = 0; // Start inactive, cron job will activate when scheduled
        } else {
            $isActive = isset($_POST['is_active']) ? 1 : 0;
        }
        $scheduledStart = !empty($_POST['scheduled_start']) ? sanitize($_POST['scheduled_start']) : null;
        $scheduledEnd = !empty($_POST['scheduled_end']) ? sanitize($_POST['scheduled_end']) : null;
        
        // Validate input
        if (empty($title) || empty($description)) {
            setMessage('Please fill in all required fields', 'danger');
            header('Location: ' . SITE_URL . '/views/admin/notices.php?action=' . ($action === 'create' ? 'add' : 'edit&id=' . $noticeId));
            exit;
        }
        
        // Handle file upload
        $attachment = null;
        if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
            $attachment = uploadFile($_FILES['attachment'], 'notices');
            if ($attachment === false) {
                // Error message is set by uploadFile function
                header('Location: ' . SITE_URL . '/views/admin/notices.php?action=' . ($action === 'create' ? 'add' : 'edit&id=' . $noticeId));
                exit;
            }
        }
        
        global $conn;
        
        if ($action === 'create') {
            // Create new notice
            $stmt = $conn->prepare("
                INSERT INTO notices (title, description, type, department_id, attachment, created_by, is_scheduled, scheduled_start, scheduled_end, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $userId = $_SESSION['user_id'];
            $stmt->bind_param("sssisiissi", $title, $description, $type, $departmentId, $attachment, $userId, $isScheduled, $scheduledStart, $scheduledEnd, $isActive);
            
            if ($stmt->execute()) {
                $noticeId = $conn->insert_id;
                logAction($_SESSION['user_id'], 'Created new notice: ' . $title, 'ID: ' . $noticeId);
                setMessage('Notice created successfully', 'success');
            } else {
                setMessage('Error creating notice: ' . $conn->error, 'danger');
            }
        } else {
            // Update existing notice
            $sql = "UPDATE notices SET title = ?, description = ?, type = ?, department_id = ?, is_scheduled = ?, scheduled_start = ?, scheduled_end = ?, is_active = ?";
            // Correct types for the 8 fields above
            $types = "sssiissi"; // s,s,s,i,i,s,s,i
            $values = [&$title, &$description, &$type, &$departmentId, &$isScheduled, &$scheduledStart, &$scheduledEnd, &$isActive];
            
            // Only update attachment if a new one was uploaded
            if ($attachment !== null) {
                $sql .= ", attachment = ?";
                $types .= "s";
                $values[] = &$attachment;
            }
            
            $sql .= " WHERE id = ?";
            $types .= "i";
            $values[] = &$noticeId;
            
            $stmt = $conn->prepare($sql);
            // Bind by reference requirement
            $bindParams = array_merge([$types], $values);
            // Convert to references
            foreach ($bindParams as $k => $v) { $bindParams[$k] = &$bindParams[$k]; }
            call_user_func_array([$stmt, 'bind_param'], $bindParams);
            
            if ($stmt->execute()) {
                logAction($_SESSION['user_id'], 'Updated notice: ' . $title, 'ID: ' . $noticeId);
                setMessage('Notice updated successfully', 'success');
            } else {
                setMessage('Error updating notice: ' . $conn->error, 'danger');
            }
        }
        
        header('Location: ' . SITE_URL . '/views/admin/notices.php');
        exit;
    }
    
    // Delete notice
    elseif ($action === 'delete') {
        $noticeId = (int)$_POST['notice_id'];
        
        global $conn;
        
        // Get notice details for logging
        $stmt = $conn->prepare("SELECT title FROM notices WHERE id = ?");
        $stmt->bind_param("i", $noticeId);
        $stmt->execute();
        $result = $stmt->get_result();
        $notice = $result->fetch_assoc();
        
        // Delete the notice
        $stmt = $conn->prepare("DELETE FROM notices WHERE id = ?");
        $stmt->bind_param("i", $noticeId);
        
        if ($stmt->execute()) {
            logAction($_SESSION['user_id'], 'Deleted notice: ' . $notice['title'], 'ID: ' . $noticeId);
            setMessage('Notice deleted successfully', 'success');
        } else {
            setMessage('Error deleting notice: ' . $conn->error, 'danger');
        }
        
        header('Location: ' . SITE_URL . '/views/admin/notices.php');
        exit;
    }
}

// If not a POST request, redirect to notices page
header('Location: ' . SITE_URL . '/views/admin/notices.php');
exit;
?>
