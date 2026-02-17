<?php
/**
 * Comment Controller
 * Handles all comment-related operations
 */

// Include necessary files
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/auth.php';

/**
 * Add a new comment to a notice
 * 
 * @param int $noticeId The ID of the notice
 * @param string $comment The comment text
 * @param int $parentId The parent comment ID (optional, for replies)
 * @return bool True if comment added successfully, false otherwise
 */
function addComment($noticeId, $comment, $parentId = null) {
    global $conn;
    
    // Get the current user ID
    $userId = $_SESSION['user_id'];
    
    // Prepare and execute the query
    $stmt = $conn->prepare("INSERT INTO comments (notice_id, user_id, parent_id, comment) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiis", $noticeId, $userId, $parentId, $comment);
    
    if ($stmt->execute()) {
        return true;
    } else {
        return false;
    }
}

/**
 * Get all comments for a notice
 * 
 * @param int $noticeId The ID of the notice
 * @param bool $includeReplies Whether to include replies (default: true)
 * @param string $status Filter by status (default: 'approved')
 * @return array Array of comments
 */
function getComments($noticeId, $includeReplies = true, $status = 'approved') {
    global $conn;
    
    // Get user role
    $userRole = $_SESSION['role'];
    
    // For students, only show approved comments
    if ($userRole == 'student') {
        $status = 'approved';
    }
    
    // Base query for top-level comments
    $query = "SELECT c.*, u.full_name as user_name, u.role as user_role 
              FROM comments c 
              JOIN users u ON c.user_id = u.id 
              WHERE c.notice_id = ? AND c.parent_id IS NULL";
    
    // Add status filter if not admin/hod viewing all
    if ($status !== 'all' || $userRole == 'student') {
        $query .= " AND c.status = ?";
    }
    
    $query .= " ORDER BY c.created_at DESC";
    
    // Prepare and execute the query
    if ($status !== 'all' || $userRole == 'student') {
        $stmt = $conn->prepare($query);
        $stmt->bind_param("is", $noticeId, $status);
    } else {
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $noticeId);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $comments = [];
    while ($row = $result->fetch_assoc()) {
        // If including replies, get them
        if ($includeReplies) {
            $row['replies'] = getReplies($row['id'], $status);
        }
        $comments[] = $row;
    }
    
    return $comments;
}

/**
 * Get replies for a comment
 * 
 * @param int $parentId The parent comment ID
 * @param string $status Filter by status
 * @return array Array of replies
 */
function getReplies($parentId, $status = 'approved') {
    global $conn;
    
    // Get user role
    $userRole = $_SESSION['role'];
    
    // For students, only show approved comments
    if ($userRole == 'student') {
        $status = 'approved';
    }
    
    // Query for replies
    $query = "SELECT c.*, u.full_name as user_name, u.role as user_role 
              FROM comments c 
              JOIN users u ON c.user_id = u.id 
              WHERE c.parent_id = ?";
    
    // Add status filter if not admin/hod viewing all
    if ($status !== 'all' || $userRole == 'student') {
        $query .= " AND c.status = ?";
    }
    
    $query .= " ORDER BY c.created_at ASC";
    
    // Prepare and execute the query
    if ($status !== 'all' || $userRole == 'student') {
        $stmt = $conn->prepare($query);
        $stmt->bind_param("is", $parentId, $status);
    } else {
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $parentId);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $replies = [];
    while ($row = $result->fetch_assoc()) {
        $replies[] = $row;
    }
    
    return $replies;
}

/**
 * Approve or reject a comment
 * 
 * @param int $commentId The ID of the comment
 * @param string $status The new status ('approved' or 'rejected')
 * @return bool True if status updated successfully, false otherwise
 */
function updateCommentStatus($commentId, $status) {
    global $conn;
    
    // Get the current user ID
    $userId = $_SESSION['user_id'];
    $userRole = $_SESSION['role'];
    
    // Only admin and HOD can approve/reject comments
    if ($userRole != 'admin' && $userRole != 'hod') {
        return false;
    }
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Update comment status
        $stmt = $conn->prepare("UPDATE comments SET status = ?, approved_by = ? WHERE id = ?");
        $stmt->bind_param("sii", $status, $userId, $commentId);
        $stmt->execute();
        
        // Add to audit log
        $stmt = $conn->prepare("INSERT INTO comment_approval_logs (comment_id, approved_by, action) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $commentId, $userId, $status);
        $stmt->execute();
        
        // Commit transaction
        $conn->commit();
        return true;
    } catch (Exception $e) {
        // Rollback on error
        $conn->rollback();
        return false;
    }
}

/**
 * Get pending comments count for admin/HOD
 * 
 * @param int $departmentId Optional department ID for HOD
 * @return int Number of pending comments
 */
function getPendingCommentsCount($departmentId = null) {
    global $conn;
    
    $userRole = $_SESSION['role'];
    
    // Only admin and HOD should see pending comments
    if ($userRole != 'admin' && $userRole != 'hod') {
        return 0;
    }
    
    // For HOD, only show comments on notices from their department
    if ($userRole == 'hod' && $departmentId) {
        $query = "SELECT COUNT(*) as count FROM comments c 
                  JOIN notices n ON c.notice_id = n.id 
                  WHERE c.status = 'pending' AND n.department_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $departmentId);
    } else if ($userRole == 'admin') {
        // Admin sees all pending comments
        $query = "SELECT COUNT(*) as count FROM comments WHERE status = 'pending'";
        $stmt = $conn->prepare($query);
    } else {
        return 0;
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    return $row['count'];
}

/**
 * Get all pending comments for admin/HOD
 * 
 * @param int $departmentId Optional department ID for HOD
 * @return array Array of pending comments
 */
function getPendingComments($departmentId = null) {
    global $conn;
    
    $userRole = $_SESSION['role'];
    
    // Only admin and HOD should see pending comments
    if ($userRole != 'admin' && $userRole != 'hod') {
        return [];
    }
    
    // For HOD, only show comments on notices from their department
    if ($userRole == 'hod' && $departmentId) {
        $query = "SELECT c.*, u.full_name as user_name, u.role as user_role, n.title as notice_title 
                  FROM comments c 
                  JOIN users u ON c.user_id = u.id 
                  JOIN notices n ON c.notice_id = n.id 
                  WHERE c.status = 'pending' AND n.department_id = ? 
                  ORDER BY c.created_at DESC";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $departmentId);
    } else if ($userRole == 'admin') {
        // Admin sees all pending comments
        $query = "SELECT c.*, u.full_name as user_name, u.role as user_role, n.title as notice_title 
                  FROM comments c 
                  JOIN users u ON c.user_id = u.id 
                  JOIN notices n ON c.notice_id = n.id 
                  WHERE c.status = 'pending' 
                  ORDER BY c.created_at DESC";
        $stmt = $conn->prepare($query);
    } else {
        return [];
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $comments = [];
    while ($row = $result->fetch_assoc()) {
        $comments[] = $row;
    }
    
    return $comments;
}

/**
 * Get comment approval logs (admin only)
 * 
 * @return array Array of approval logs
 */
function getCommentApprovalLogs() {
    global $conn;
    
    $userRole = $_SESSION['role'];
    
    // Only admin can see approval logs
    if ($userRole != 'admin') {
        return [];
    }
    
    $query = "SELECT l.*, c.comment, u.full_name as approver_name, u.role as approver_role, 
              su.full_name as student_name, n.title as notice_title 
              FROM comment_approval_logs l 
              JOIN comments c ON l.comment_id = c.id 
              JOIN users u ON l.approved_by = u.id 
              JOIN users su ON c.user_id = su.id 
              JOIN notices n ON c.notice_id = n.id 
              ORDER BY l.created_at DESC";
    
    $result = $conn->query($query);
    
    $logs = [];
    while ($row = $result->fetch_assoc()) {
        $logs[] = $row;
    }
    
    return $logs;
}
?>
