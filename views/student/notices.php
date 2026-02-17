<?php
/**
 * Student Notices View
 * Displays notices for students
 */

// Include configuration and authentication
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/auth.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/functions.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/controllers/comment_controller.php';

// Require student role
requireRole('student');

// Get action from query string
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$noticeId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$type = isset($_GET['type']) ? $_GET['type'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Database connection
global $conn;
$departmentId = $_SESSION['department_id'];

// Handle view action
if ($action === 'view' && $noticeId > 0) {
    // Get notice details
    $sql = "SELECT n.*, d.name as department_name, u.full_name as created_by_name
            FROM notices n
            LEFT JOIN departments d ON n.department_id = d.id
            LEFT JOIN users u ON n.created_by = u.id
            WHERE n.id = ? AND n.is_active = 1 AND (n.department_id = ? OR n.type = 'global')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $noticeId, $departmentId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        setMessage('Notice not found or you do not have permission to view it', 'danger');
        header('Location: ' . SITE_URL . '/views/student/notices.php');
        exit;
    }
    
    $notice = $result->fetch_assoc();
    
    // Get comments for this notice
    $comments = getComments($noticeId);
    
    // Handle comment submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_action'])) {
        if ($_POST['comment_action'] === 'add') {
            $commentText = trim($_POST['comment_text']);
            $parentId = isset($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
            
            if (!empty($commentText)) {
                if (addComment($noticeId, $commentText, $parentId)) {
                    setMessage('Your comment has been submitted and is pending approval', 'success');
                    header('Location: ' . SITE_URL . '/views/student/notices.php?action=view&id=' . $noticeId);
                    exit;
                } else {
                    setMessage('Failed to submit comment', 'danger');
                }
            } else {
                setMessage('Comment cannot be empty', 'warning');
            }
        }
    }
}

// Include header
include $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/header.php';
?>

<div class="container-fluid px-4">
    <?php if ($action === 'list'): ?>
        <!-- Notice List View -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mt-4">Notices</h1>
        </div>
        
        <!-- Search and Filter Options -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-search me-1"></i>
                Search Notices
            </div>
            <div class="card-body">
                <form method="get" action="<?php echo SITE_URL; ?>/views/student/notices.php" class="row g-3">
                    <input type="hidden" name="action" value="list">
                    
                    <div class="col-md-6">
                        <label for="search" class="form-label">Search</label>
                        <input type="text" class="form-control" id="search" name="search" placeholder="Search by title or content" 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="col-md-4">
                        <label for="type" class="form-label">Type</label>
                        <select class="form-select" id="type" name="type">
                            <option value="">All Types</option>
                            <option value="global" <?php echo $type === 'global' ? 'selected' : ''; ?>>All Department</option>
                            <option value="department" <?php echo $type === 'department' ? 'selected' : ''; ?>>Department</option>
                        </select>
                    </div>
                    
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search me-2"></i>Search
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Notices Tabs -->
        <div class="card mb-4">
            <div class="card-header">
                <ul class="nav nav-tabs card-header-tabs">
                    <li class="nav-item">
                        <a class="nav-link <?php echo empty($type) ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>/views/student/notices.php">
                            <i class="fas fa-list me-1"></i>All Notices
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $type === 'department' ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>/views/student/notices.php?type=department">
                            <i class="fas fa-building me-1"></i>Department Notices
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $type === 'global' ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>/views/student/notices.php?type=global">
                            <i class="fas fa-globe me-1"></i>All Department Notices
                        </a>
                    </li>
                </ul>
            </div>
            <div class="card-body">
                <?php
                // Build query based on filters
                $sql = "
                    SELECT n.*, u.full_name, d.name as department_name 
                    FROM notices n
                    LEFT JOIN users u ON n.created_by = u.id
                    LEFT JOIN departments d ON n.department_id = d.id
                    WHERE (n.department_id = ? OR n.type = 'global')
                ";
                $params = [$departmentId];
                
                // Apply type filter
                if ($type === 'global') {
                    $sql = "
                        SELECT n.*, u.full_name, d.name as department_name 
                        FROM notices n
                        LEFT JOIN users u ON n.created_by = u.id
                        LEFT JOIN departments d ON n.department_id = d.id
                        WHERE n.type = 'global'
                    ";
                    $params = [];
                } elseif ($type === 'department') {
                    $sql = "
                        SELECT n.*, u.full_name, d.name as department_name 
                        FROM notices n
                        LEFT JOIN users u ON n.created_by = u.id
                        LEFT JOIN departments d ON n.department_id = d.id
                        WHERE n.department_id = ?
                    ";
                    $params = [$departmentId];
                }
                
                // Apply search filter
                if (!empty($search)) {
                    $searchTerm = '%' . $search . '%';
                    $sql .= " AND (n.title LIKE ? OR n.description LIKE ?)";
                    $params[] = $searchTerm;
                    $params[] = $searchTerm;
                }
                
                // Order by creation date (newest first)
                $sql .= " ORDER BY n.created_at DESC";
                
                // Prepare and execute the query
                $stmt = $conn->prepare($sql);
                
                if (!empty($params)) {
                    $types = str_repeat('s', count($params));
                    $stmt->bind_param($types, ...$params);
                }
                
                $stmt->execute();
                $result = $stmt->get_result();
                ?>
                
                <?php if ($result->num_rows > 0): ?>
                    <div class="row">
                        <?php while ($notice = $result->fetch_assoc()): ?>
                            <div class="col-lg-6 mb-4">
                                <div class="card notice-card h-100">
                                    <div class="card-header">
                                        <h5 class="card-title mb-0"><?php echo htmlspecialchars($notice['title']); ?></h5>
                                    </div>
                                    <div class="card-body">
                                        <p class="card-text">
                                            <?php echo substr(htmlspecialchars($notice['description']), 0, 150) . (strlen($notice['description']) > 150 ? '...' : ''); ?>
                                        </p>
                                        <?php if ($notice['attachment']): ?>
                                            <p><i class="fas fa-paperclip me-2"></i>Attachment available</p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="card-footer d-flex justify-content-between align-items-center">
                                        <div>
                                            <small class="text-muted">
                                                Posted by: <?php echo htmlspecialchars($notice['full_name']); ?>
                                            </small><br>
                                            <small class="text-muted">
                                                <?php echo formatDate($notice['created_at']); ?>
                                            </small>
                                        </div>
                                        <div>
                                            <?php if ($notice['type'] === 'global'): ?>
                                                <span class="badge bg-primary">All Department</span>
                                            <?php else: ?>
                                                <span class="badge bg-success">Department</span>
                                            <?php endif; ?>
                                            <a href="<?php echo SITE_URL; ?>/views/student/notices.php?action=view&id=<?php echo $notice['id']; ?>" class="btn btn-sm btn-primary ms-2">
                                                Read More
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>No notices found.
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
    <?php elseif ($action === 'view'): ?>
        <!-- View Notice Details -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mt-4">Notice Details</h1>
            <a href="<?php echo SITE_URL; ?>/views/student/notices.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to Notices
            </a>
        </div>
        
        <div class="card mb-4">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><?php echo htmlspecialchars($notice['title']); ?></h5>
                    <div>
                        <?php if ($notice['type'] === 'global'): ?>
                            <span class="badge bg-primary">All Department</span>
                        <?php else: ?>
                            <span class="badge bg-success">Department: <?php echo htmlspecialchars($notice['department_name']); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="mb-4">
                    <h6 class="fw-bold">Description:</h6>
                    <div class="p-3 bg-light rounded">
                        <?php echo nl2br(htmlspecialchars($notice['description'])); ?>
                    </div>
                </div>
                
                <?php if ($notice['attachment']): ?>
                    <div class="mb-4">
                        <h6 class="fw-bold">Attachment:</h6>
                        <div class="p-3 bg-light rounded">
                            <?php 
                            $fileExt = strtolower(pathinfo($notice['attachment'], PATHINFO_EXTENSION));
                            $fileIcon = 'file';
                            $fileType = 'File';
                            
                            if (in_array($fileExt, ['jpg', 'jpeg', 'png', 'gif'])) {
                                $fileIcon = 'image';
                                $fileType = 'Image';
                            } elseif ($fileExt === 'pdf') {
                                $fileIcon = 'file-pdf';
                                $fileType = 'PDF';
                            }
                            ?>
                            <div class="d-flex align-items-center">
                                <div class="attachment-icon me-3">
                                    <i class="fas fa-<?php echo $fileIcon; ?> fa-3x text-primary"></i>
                                </div>
                                <div class="attachment-info">
                                    <h6 class="mb-1"><?php echo basename($notice['attachment']); ?></h6>
                                    <p class="text-muted mb-2"><?php echo $fileType; ?> (<?php echo strtoupper($fileExt); ?>)</p>
                                    <div class="btn-group">
                                        <a href="<?php echo SITE_URL; ?>/controllers/preview_controller.php?file=<?php echo $notice['attachment']; ?>&notice_id=<?php echo $notice['id']; ?>" class="btn btn-primary btn-sm">
                                            <i class="fas fa-eye me-1"></i> Preview
                                        </a>
                                        <a href="<?php echo SITE_URL; ?>/assets/uploads/<?php echo $notice['attachment']; ?>" download class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-download me-1"></i> Download
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="fw-bold">Posted By:</h6>
                        <p><?php echo htmlspecialchars($notice['full_name']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <h6 class="fw-bold">Posted On:</h6>
                        <p><?php echo formatDate($notice['created_at']); ?></p>
                    </div>
                </div>
                
                <?php if ($notice['updated_at'] !== $notice['created_at']): ?>
                    <div class="mt-2">
                        <h6 class="fw-bold">Last Updated:</h6>
                        <p><?php echo formatDate($notice['updated_at']); ?></p>
                    </div>
                <?php endif; ?>
            </div>
            <div class="card-footer">
                <a href="<?php echo SITE_URL; ?>/views/student/notices.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Notices
                </a>
            </div>
        </div>
        
        <!-- Comments Section -->
        <div class="card mt-4 mb-4">
            <div class="card-header">
                <i class="fas fa-comments me-1"></i>
                Comments
            </div>
            <div class="card-body">
                <!-- Comment Form -->
                <form method="post" action="<?php echo SITE_URL; ?>/views/student/notices.php?action=view&id=<?php echo $noticeId; ?>" class="mb-4">
                    <input type="hidden" name="comment_action" value="add">
                    <div class="mb-3">
                        <label for="comment_text" class="form-label">Add a Comment</label>
                        <textarea class="form-control" id="comment_text" name="comment_text" rows="3" required></textarea>
                        <div class="form-text">Your comment will be visible after approval by an administrator or HOD.</div>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane me-2"></i>Submit Comment
                    </button>
                </form>
                
                <!-- Display Comments -->
                <h5 class="mt-4 mb-3">All Comments (<?php echo count($comments); ?>)</h5>
                
                <?php if (count($comments) > 0): ?>
                    <div class="comments-list">
                        <?php foreach ($comments as $comment): ?>
                            <div class="comment-item card mb-3">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <h6 class="card-subtitle mb-2 text-muted">
                                            <i class="fas fa-user me-2"></i><?php echo htmlspecialchars($comment['user_name']); ?>
                                            <small class="ms-2"><?php echo formatDate($comment['created_at']); ?></small>
                                        </h6>
                                    </div>
                                    <p class="card-text"><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></p>
                                    
                                    <!-- Reply Button -->
                                    <button class="btn btn-sm btn-outline-primary reply-btn" data-comment-id="<?php echo $comment['id']; ?>">
                                        <i class="fas fa-reply me-1"></i>Reply
                                    </button>
                                    
                                    <!-- Reply Form (Hidden by default) -->
                                    <div class="reply-form mt-3" id="reply-form-<?php echo $comment['id']; ?>" style="display: none;">
                                        <form method="post" action="<?php echo SITE_URL; ?>/views/student/notices.php?action=view&id=<?php echo $noticeId; ?>">
                                            <input type="hidden" name="comment_action" value="add">
                                            <input type="hidden" name="parent_id" value="<?php echo $comment['id']; ?>">
                                            <div class="mb-3">
                                                <textarea class="form-control" name="comment_text" rows="2" required placeholder="Write your reply..."></textarea>
                                            </div>
                                            <button type="submit" class="btn btn-sm btn-primary">
                                                <i class="fas fa-paper-plane me-1"></i>Submit Reply
                                            </button>
                                            <button type="button" class="btn btn-sm btn-secondary cancel-reply" data-comment-id="<?php echo $comment['id']; ?>">
                                                Cancel
                                            </button>
                                        </form>
                                    </div>
                                    
                                    <!-- Replies -->
                                    <?php if (!empty($comment['replies'])): ?>
                                        <div class="replies-list mt-3 ms-4 border-start ps-3">
                                            <?php foreach ($comment['replies'] as $reply): ?>
                                                <div class="reply-item mb-3">
                                                    <div class="d-flex justify-content-between">
                                                        <h6 class="card-subtitle mb-2 text-muted">
                                                            <i class="fas fa-user me-2"></i><?php echo htmlspecialchars($reply['user_name']); ?>
                                                            <small class="ms-2"><?php echo formatDate($reply['created_at']); ?></small>
                                                        </h6>
                                                    </div>
                                                    <p class="card-text"><?php echo nl2br(htmlspecialchars($reply['comment'])); ?></p>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>No comments yet. Be the first to comment!
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
// Include footer
include $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/footer.php';
?>

<!-- JavaScript for Comment Reply Functionality -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Reply button click handler
    document.querySelectorAll('.reply-btn').forEach(function(button) {
        button.addEventListener('click', function() {
            const commentId = this.getAttribute('data-comment-id');
            document.getElementById('reply-form-' + commentId).style.display = 'block';
            this.style.display = 'none';
        });
    });
    
    // Cancel reply button click handler
    document.querySelectorAll('.cancel-reply').forEach(function(button) {
        button.addEventListener('click', function() {
            const commentId = this.getAttribute('data-comment-id');
            document.getElementById('reply-form-' + commentId).style.display = 'none';
            document.querySelector('.reply-btn[data-comment-id="' + commentId + '"]').style.display = 'inline-block';
        });
    });
});
</script>
