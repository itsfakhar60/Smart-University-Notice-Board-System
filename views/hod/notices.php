<?php
/**
 * HOD Notices View
 * Allows HODs to manage notices
 */

// Include configuration and authentication
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/auth.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/functions.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/controllers/comment_controller.php';

// Require HOD role
requireRole('hod');

// Get action from query string
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$noticeId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$type = isset($_GET['type']) ? $_GET['type'] : '';

// Database connection
global $conn;
$departmentId = $_SESSION['department_id'];

// Handle view action
if ($action === 'view' && $noticeId > 0) {
    // Get notice details
    $stmt = $conn->prepare("
        SELECT n.*, u.full_name, d.name as department_name 
        FROM notices n
        LEFT JOIN users u ON n.created_by = u.id
        LEFT JOIN departments d ON n.department_id = d.id
        WHERE n.id = ?
    ");
    $stmt->bind_param("i", $noticeId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        setMessage('Notice not found', 'danger');
        header('Location: ' . SITE_URL . '/views/hod/notices.php');
        exit;
    }
    
    $notice = $result->fetch_assoc();
    
    // Get comments for this notice (including pending for HOD)
    $comments = getComments($noticeId, true, 'all');
    
    // Handle comment submission and approval
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_action'])) {
        if ($_POST['comment_action'] === 'add') {
            $commentText = trim($_POST['comment_text']);
            $parentId = isset($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
            
            if (!empty($commentText)) {
                if (addComment($noticeId, $commentText, $parentId)) {
                    setMessage('Your comment has been added', 'success');
                    header('Location: ' . SITE_URL . '/views/hod/notices.php?action=view&id=' . $noticeId);
                    exit;
                } else {
                    setMessage('Failed to add comment', 'danger');
                }
            } else {
                setMessage('Comment cannot be empty', 'warning');
            }
        } elseif ($_POST['comment_action'] === 'approve' || $_POST['comment_action'] === 'reject') {
            $commentId = isset($_POST['comment_id']) ? (int)$_POST['comment_id'] : 0;
            $status = $_POST['comment_action'] === 'approve' ? 'approved' : 'rejected';
            
            if (updateCommentStatus($commentId, $status)) {
                setMessage('Comment ' . $status . ' successfully', 'success');
                header('Location: ' . SITE_URL . '/views/hod/notices.php?action=view&id=' . $noticeId);
                exit;
            } else {
                setMessage('Failed to update comment status', 'danger');
            }
        }
    }
}
elseif ($action === 'edit' && $noticeId > 0) {
    // Get notice details for editing
    $stmt = $conn->prepare("SELECT * FROM notices WHERE id = ? AND department_id = ?");
    $stmt->bind_param("ii", $noticeId, $departmentId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        setMessage('Notice not found or you do not have permission to edit it', 'danger');
        header('Location: ' . SITE_URL . '/views/hod/notices.php');
        exit;
    }
    
    $notice = $result->fetch_assoc();
}

// Include header
include $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/header.php';
?>

<div class="container-fluid px-4">
    <?php if ($action === 'list'): ?>
        <!-- Notice List View -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mt-4">Manage Notices</h1>
            <a href="<?php echo SITE_URL; ?>/views/hod/notices.php?action=add" class="btn btn-primary">
                <i class="fas fa-plus-circle me-2"></i>Add New Notice
            </a>
        </div>
        
        <!-- Filter Options -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-filter me-1"></i>
                Filter Notices
            </div>
            <div class="card-body">
                <form method="get" action="<?php echo SITE_URL; ?>/views/hod/notices.php" class="row g-3">
                    <input type="hidden" name="action" value="list">
                    
                    <div class="col-md-6">
                        <label for="search" class="form-label">Search</label>
                        <input type="text" class="form-control" id="search" name="search" placeholder="Search by title or content" 
                               value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                    </div>
                    
                    <div class="col-md-4">
                        <label for="type" class="form-label">Type</label>
                        <select class="form-select" id="type" name="type">
                            <option value="">All Types</option>
                            <option value="global" <?php echo (isset($_GET['type']) && $_GET['type'] === 'global') ? 'selected' : ''; ?>>All Department</option>
                            <option value="department" <?php echo (isset($_GET['type']) && $_GET['type'] === 'department') ? 'selected' : ''; ?>>Department</option>
                        </select>
                    </div>
                    
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search me-2"></i>Filter
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Department Notices Tab -->
        <div class="card mb-4">
            <div class="card-header">
                <ul class="nav nav-tabs card-header-tabs">
                    <li class="nav-item">
                        <a class="nav-link <?php echo empty($type) || $type === 'department' ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>/views/hod/notices.php?type=department">
                            <i class="fas fa-bullhorn me-1"></i>Department Notices
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $type === 'global' ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>/views/hod/notices.php?type=global">
                            <i class="fas fa-globe me-1"></i>All Department Notices
                        </a>
                    </li>
                </ul>
            </div>
            <div class="card-body">
                <?php
                // Build query based on filters
                if ($type === 'global') {
                    // Show global notices
                    $sql = "
                        SELECT n.*, u.full_name 
                        FROM notices n
                        LEFT JOIN users u ON n.created_by = u.id
                        WHERE n.type = 'global'
                    ";
                    $params = [];
                } else {
                    // Show department notices
                    $sql = "
                        SELECT n.*, u.full_name 
                        FROM notices n
                        LEFT JOIN users u ON n.created_by = u.id
                        WHERE n.department_id = ?
                    ";
                    $params = [$departmentId];
                }
                
                // Apply search filter
                if (isset($_GET['search']) && !empty($_GET['search'])) {
                    $search = '%' . $_GET['search'] . '%';
                    $sql .= " AND (n.title LIKE ? OR n.description LIKE ?)";
                    $params[] = $search;
                    $params[] = $search;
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
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Title</th>
                                    <th>Posted By</th>
                                    <th>Date</th>
                                    <th>Scheduling</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($notice = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $notice['id']; ?></td>
                                        <td><?php echo htmlspecialchars($notice['title']); ?></td>
                                        <td><?php echo htmlspecialchars($notice['full_name']); ?></td>
                                        <td><?php echo formatDate($notice['created_at']); ?></td>
                                        <td>
                                            <?php 
                                            $schedulingStatus = 'Manual';
                                            $badgeClass = 'secondary';
                                            if (!empty($notice['is_scheduled'])) {
                                                $now = new DateTime();
                                                $start = $notice['scheduled_start'] ? new DateTime($notice['scheduled_start']) : null;
                                                $end = $notice['scheduled_end'] ? new DateTime($notice['scheduled_end']) : null;
                                                if ($start && $start > $now) {
                                                    $schedulingStatus = 'Pending';
                                                    $badgeClass = 'warning';
                                                } elseif ($end && $end < $now) {
                                                    $schedulingStatus = 'Expired';
                                                    $badgeClass = 'danger';
                                                } else {
                                                    $schedulingStatus = $notice['is_active'] ? 'Active' : 'Scheduled';
                                                    $badgeClass = $notice['is_active'] ? 'success' : 'info';
                                                }
                                            }
                                            ?>
                                            <span class="badge bg-<?php echo $badgeClass; ?>">
                                                <?php echo $schedulingStatus; ?>
                                            </span>
                                            <br>
                                            <small class="text-muted">
                                                <?php if (!empty($notice['scheduled_start'])): ?>
                                                    Start: <?php echo date('M j, Y H:i', strtotime($notice['scheduled_start'])); ?><br>
                                                <?php endif; ?>
                                                <?php if (!empty($notice['scheduled_end'])): ?>
                                                    End: <?php echo date('M j, Y H:i', strtotime($notice['scheduled_end'])); ?>
                                                <?php endif; ?>
                                            </small>
                                        </td>
                                        <td>
                                            <a href="<?php echo SITE_URL; ?>/views/hod/notices.php?action=view&id=<?php echo $notice['id']; ?>" class="btn btn-sm btn-info" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            
                                            <?php if ($notice['department_id'] == $departmentId): ?>
                                                <a href="<?php echo SITE_URL; ?>/views/hod/notices.php?action=edit&id=<?php echo $notice['id']; ?>" class="btn btn-sm btn-primary" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <form method="post" action="<?php echo SITE_URL; ?>/controllers/hod/notice_controller.php" class="d-inline">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="notice_id" value="<?php echo $notice['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger btn-delete" title="Delete" onclick="return confirm('Are you sure you want to delete this notice?')">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-center">No notices found.</p>
                <?php endif; ?>
            </div>
        </div>
        
    <?php elseif ($action === 'view'): ?>
        <!-- View Notice Details -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mt-4">View Notice</h1>
            <div>
                <a href="<?php echo SITE_URL; ?>/views/hod/notices.php" class="btn btn-secondary me-2">
                    <i class="fas fa-arrow-left me-2"></i>Back to List
                </a>
                <?php if ($notice['department_id'] == $departmentId): ?>
                    <a href="<?php echo SITE_URL; ?>/views/hod/notices.php?action=edit&id=<?php echo $notice['id']; ?>" class="btn btn-primary">
                        <i class="fas fa-edit me-2"></i>Edit Notice
                    </a>
                <?php endif; ?>
            </div>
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
        </div>

        <!-- Comments Section -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-comments me-2"></i>Comments</h5>
            </div>
            <div class="card-body">
                <!-- Add Comment Form -->
                <form method="post" action="" class="mb-4">
                    <input type="hidden" name="comment_action" value="add">
                    <div class="mb-3">
                        <label for="comment_text" class="form-label">Add a Comment</label>
                        <textarea class="form-control" id="comment_text" name="comment_text" rows="3" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane me-2"></i>Submit Comment
                    </button>
                </form>

                <!-- Display Comments -->
                <?php if (!empty($comments)): ?>
                    <div class="comments-section">
                        <?php foreach ($comments as $comment): ?>
                            <div class="comment mb-3 p-3 border rounded <?php echo $comment['status'] === 'pending' ? 'bg-light' : ''; ?>">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($comment['user_name']); ?>
                                            <small class="text-muted">(<?php echo ucfirst($comment['user_role']); ?>)</small>
                                        </h6>
                                        <p class="mb-1"><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></p>
                                        <small class="text-muted"><?php echo formatDate($comment['created_at']); ?></small>
                                    </div>
                                    <div>
                                        <?php if ($comment['status'] === 'pending'): ?>
                                            <form method="post" action="" class="d-inline">
                                                <input type="hidden" name="comment_action" value="approve">
                                                <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                                                <button type="submit" class="btn btn-success btn-sm">
                                                    <i class="fas fa-check me-1"></i>Approve
                                                </button>
                                            </form>
                                            <form method="post" action="" class="d-inline">
                                                <input type="hidden" name="comment_action" value="reject">
                                                <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">
                                                    <i class="fas fa-times me-1"></i>Reject
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="badge bg-<?php echo $comment['status'] === 'approved' ? 'success' : 'danger'; ?>">
                                                <?php echo ucfirst($comment['status']); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <!-- Reply Form Toggle -->
                                <div class="mt-2">
                                    <button class="btn btn-link btn-sm p-0" type="button" data-bs-toggle="collapse" 
                                            data-bs-target="#replyForm<?php echo $comment['id']; ?>">
                                        <i class="fas fa-reply me-1"></i>Reply
                                    </button>
                                </div>
                                
                                <!-- Reply Form -->
                                <div class="collapse mt-2" id="replyForm<?php echo $comment['id']; ?>">
                                    <form method="post" action="">
                                        <input type="hidden" name="comment_action" value="add">
                                        <input type="hidden" name="parent_id" value="<?php echo $comment['id']; ?>">
                                        <div class="mb-2">
                                            <textarea class="form-control form-control-sm" name="comment_text" rows="2" required></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-sm">
                                            <i class="fas fa-paper-plane me-1"></i>Submit Reply
                                        </button>
                                    </form>
                                </div>
                                
                                <!-- Display Replies -->
                                <?php if (!empty($comment['replies'])): ?>
                                    <div class="replies ms-4 mt-3">
                                        <?php foreach ($comment['replies'] as $reply): ?>
                                            <div class="reply mb-2 p-2 border-start border-3 <?php echo $reply['status'] === 'pending' ? 'bg-light' : ''; ?>">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div>
                                                        <h6 class="mb-1"><?php echo htmlspecialchars($reply['user_name']); ?>
                                                            <small class="text-muted">(<?php echo ucfirst($reply['user_role']); ?>)</small>
                                                        </h6>
                                                        <p class="mb-1"><?php echo nl2br(htmlspecialchars($reply['comment'])); ?></p>
                                                        <small class="text-muted"><?php echo formatDate($reply['created_at']); ?></small>
                                                    </div>
                                                    <div>
                                                        <?php if ($reply['status'] === 'pending'): ?>
                                                            <form method="post" action="" class="d-inline">
                                                                <input type="hidden" name="comment_action" value="approve">
                                                                <input type="hidden" name="comment_id" value="<?php echo $reply['id']; ?>">
                                                                <button type="submit" class="btn btn-success btn-sm">
                                                                    <i class="fas fa-check me-1"></i>Approve
                                                                </button>
                                                            </form>
                                                            <form method="post" action="" class="d-inline">
                                                                <input type="hidden" name="comment_action" value="reject">
                                                                <input type="hidden" name="comment_id" value="<?php echo $reply['id']; ?>">
                                                                <button type="submit" class="btn btn-danger btn-sm">
                                                                    <i class="fas fa-times me-1"></i>Reject
                                                                </button>
                                                            </form>
                                                        <?php else: ?>
                                                            <span class="badge bg-<?php echo $reply['status'] === 'approved' ? 'success' : 'danger'; ?>">
                                                                <?php echo ucfirst($reply['status']); ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-center text-muted">No comments yet.</p>
                <?php endif; ?>
            </div>
        </div>
        
    <?php elseif ($action === 'add' || $action === 'edit'): ?>
        <!-- Add/Edit Notice Form -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mt-4"><?php echo $action === 'add' ? 'Add New Notice' : 'Edit Notice'; ?></h1>
            <a href="<?php echo SITE_URL; ?>/views/hod/notices.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to List
            </a>
        </div>
        
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-<?php echo $action === 'add' ? 'plus-circle' : 'edit'; ?> me-1"></i>
                <?php echo $action === 'add' ? 'Create New Department Notice' : 'Update Notice'; ?>
            </div>
            <div class="card-body">
                <form method="post" action="<?php echo SITE_URL; ?>/controllers/hod/notice_controller.php" enctype="multipart/form-data" class="needs-validation" novalidate>
                    <input type="hidden" name="action" value="<?php echo $action === 'add' ? 'create' : 'update'; ?>">
                    <?php if ($action === 'edit'): ?>
                        <input type="hidden" name="notice_id" value="<?php echo $notice['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="title" name="title" required
                               value="<?php echo $action === 'edit' ? htmlspecialchars($notice['title']) : ''; ?>">
                        <div class="invalid-feedback">
                            Please enter a title.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="description" name="description" rows="6" required><?php echo $action === 'edit' ? htmlspecialchars($notice['description']) : ''; ?></textarea>
                        <div class="invalid-feedback">
                            Please enter a description.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="attachment" class="form-label">Attachment</label>
                        <input type="file" class="form-control" id="attachment" name="attachment">
                        <div class="form-text">
                            Allowed file types: PDF, Images, DOC, DOCX. Max size: 5MB.
                        </div>
                        <?php if ($action === 'edit' && $notice['attachment']): ?>
                            <div class="mt-2">
                                <p>Current attachment: 
                                    <a href="<?php echo SITE_URL; ?>/assets/uploads/<?php echo $notice['attachment']; ?>" target="_blank">
                                        <?php echo $notice['attachment']; ?>
                                    </a>
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Scheduling Options -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6 class="mb-0">
                                <i class="fas fa-clock me-2"></i>Scheduling Options
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="is_scheduled" name="is_scheduled" value="1" 
                                           <?php echo ($action === 'edit' && !empty($notice['is_scheduled'])) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_scheduled">
                                        Enable automatic scheduling for this notice
                                    </label>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <label for="scheduled_start" class="form-label">Start Date & Time</label>
                                    <input type="datetime-local" class="form-control" id="scheduled_start" name="scheduled_start"
                                           value="<?php echo ($action === 'edit' && !empty($notice['scheduled_start'])) ? date('Y-m-d\\TH:i', strtotime($notice['scheduled_start'])) : ''; ?>">
                                    <div class="form-text">
                                        Leave empty for immediate publication
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label for="scheduled_end" class="form-label">End Date & Time</label>
                                    <input type="datetime-local" class="form-control" id="scheduled_end" name="scheduled_end"
                                           value="<?php echo ($action === 'edit' && !empty($notice['scheduled_end'])) ? date('Y-m-d\\TH:i', strtotime($notice['scheduled_end'])) : ''; ?>">
                                    <div class="form-text">
                                        Leave empty for indefinite duration
                                    </div>
                                </div>
                            </div>

                            <div class="alert alert-info mt-3 mb-0">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>Note:</strong> When scheduling is enabled, this notice will automatically be activated at the start time and deactivated at the end time (if provided).
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i><?php echo $action === 'add' ? 'Create Notice' : 'Update Notice'; ?>
                        </button>
                        <a href="<?php echo SITE_URL; ?>/views/hod/notices.php" class="btn btn-secondary ms-2">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
// Include footer
include $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/footer.php';
?>

<?php if ($action === 'view'): ?>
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
<?php endif; ?>
