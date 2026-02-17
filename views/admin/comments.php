<?php
/**
 * Admin Comments Management
 * Allows admins to view and approve/reject comments and see approval logs
 */

// Include configuration and authentication
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/auth.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/functions.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/controllers/comment_controller.php';

// Require admin role
requireRole('admin');

// Get action from query string
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$commentId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Handle comment approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_action'])) {
    $commentId = isset($_POST['comment_id']) ? (int)$_POST['comment_id'] : 0;
    
    if ($_POST['comment_action'] === 'approve') {
        if (updateCommentStatus($commentId, 'approved')) {
            setMessage('Comment approved successfully', 'success');
        } else {
            setMessage('Failed to approve comment', 'danger');
        }
    } elseif ($_POST['comment_action'] === 'reject') {
        if (updateCommentStatus($commentId, 'rejected')) {
            setMessage('Comment rejected', 'success');
        } else {
            setMessage('Failed to reject comment', 'danger');
        }
    }
    
    // Redirect to avoid form resubmission
    header('Location: ' . SITE_URL . '/views/admin/comments.php');
    exit;
}

// Get pending comments and approval logs
$pendingComments = getPendingComments();
$approvalLogs = getCommentApprovalLogs();

// Include header
include $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/header.php';
?>

<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mt-4">Comment Management</h1>
    </div>
    
    <!-- Tabs for Pending Comments and Approval Logs -->
    <ul class="nav nav-tabs mb-4" id="commentTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="pending-tab" data-bs-toggle="tab" data-bs-target="#pending" type="button" role="tab" aria-controls="pending" aria-selected="true">
                <i class="fas fa-clock me-1"></i>Pending Comments
                <span class="badge bg-primary ms-2"><?php echo count($pendingComments); ?></span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="logs-tab" data-bs-toggle="tab" data-bs-target="#logs" type="button" role="tab" aria-controls="logs" aria-selected="false">
                <i class="fas fa-history me-1"></i>Approval Logs
            </button>
        </li>
    </ul>
    
    <div class="tab-content" id="commentTabsContent">
        <!-- Pending Comments Tab -->
        <div class="tab-pane fade show active" id="pending" role="tabpanel" aria-labelledby="pending-tab">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-comments me-1"></i>
                    Pending Comments
                </div>
                <div class="card-body">
                    <?php if (count($pendingComments) > 0): ?>
                        <div class="table-responsive d-none d-md-block">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>Notice</th>
                                        <th>Comment</th>
                                        <th>Student</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pendingComments as $comment): ?>
                                        <tr>
                                            <td>
                                                <a href="<?php echo SITE_URL; ?>/views/admin/notices.php?action=view&id=<?php echo $comment['notice_id']; ?>">
                                                    <?php echo htmlspecialchars($comment['notice_title']); ?>
                                                </a>
                                            </td>
                                            <td><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></td>
                                            <td><?php echo htmlspecialchars($comment['user_name']); ?></td>
                                            <td><?php echo formatDate($comment['created_at']); ?></td>
                                            <td>
                                                <div class="d-flex">
                                                    <form method="post" action="<?php echo SITE_URL; ?>/views/admin/comments.php" class="me-2">
                                                        <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                                                        <input type="hidden" name="comment_action" value="approve">
                                                        <button type="submit" class="btn btn-success btn-sm">
                                                            <i class="fas fa-check me-1"></i>Approve
                                                        </button>
                                                    </form>
                                                    <form method="post" action="<?php echo SITE_URL; ?>/views/admin/comments.php">
                                                        <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                                                        <input type="hidden" name="comment_action" value="reject">
                                                        <button type="submit" class="btn btn-danger btn-sm">
                                                            <i class="fas fa-times me-1"></i>Reject
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Mobile View for Pending Comments -->
                        <div class="d-md-none">
                            <div class="comments-list">
                                <?php foreach ($pendingComments as $comment): ?>
                                    <div class="card mb-3">
                                        <div class="card-header">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <small>
                                                    <a href="<?php echo SITE_URL; ?>/views/admin/notices.php?action=view&id=<?php echo $comment['notice_id']; ?>">
                                                        <?php echo htmlspecialchars($comment['notice_title']); ?>
                                                    </a>
                                                </small>
                                                <small><?php echo formatDate($comment['created_at']); ?></small>
                                            </div>
                                        </div>
                                        <div class="card-body">
                                            <h6 class="card-subtitle mb-2 text-muted">
                                                <i class="fas fa-user me-2"></i><?php echo htmlspecialchars($comment['user_name']); ?>
                                            </h6>
                                            <p class="card-text"><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></p>
                                            <div class="d-flex">
                                                <form method="post" action="<?php echo SITE_URL; ?>/views/admin/comments.php" class="me-2">
                                                    <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                                                    <input type="hidden" name="comment_action" value="approve">
                                                    <button type="submit" class="btn btn-success btn-sm">
                                                        <i class="fas fa-check me-1"></i>Approve
                                                    </button>
                                                </form>
                                                <form method="post" action="<?php echo SITE_URL; ?>/views/admin/comments.php">
                                                    <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                                                    <input type="hidden" name="comment_action" value="reject">
                                                    <button type="submit" class="btn btn-danger btn-sm">
                                                        <i class="fas fa-times me-1"></i>Reject
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>No pending comments to approve.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Approval Logs Tab -->
        <div class="tab-pane fade" id="logs" role="tabpanel" aria-labelledby="logs-tab">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-history me-1"></i>
                    Comment Approval Logs
                </div>
                <div class="card-body">
                    <?php if (count($approvalLogs) > 0): ?>
                        <div class="table-responsive d-none d-md-block">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>Notice</th>
                                        <th>Comment</th>
                                        <th>Student</th>
                                        <th>Action</th>
                                        <th>Approved By</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($approvalLogs as $log): ?>
                                        <tr>
                                            <td>
                                                <a href="<?php echo SITE_URL; ?>/views/admin/notices.php?action=view&id=<?php echo $log['notice_id']; ?>">
                                                    <?php echo htmlspecialchars($log['notice_title']); ?>
                                                </a>
                                            </td>
                                            <td><?php echo nl2br(htmlspecialchars($log['comment'])); ?></td>
                                            <td><?php echo htmlspecialchars($log['student_name']); ?></td>
                                            <td>
                                                <?php if ($log['action'] === 'approved'): ?>
                                                    <span class="badge bg-success">Approved</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Rejected</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($log['approver_name']); ?>
                                                <span class="badge bg-info ms-1"><?php echo ucfirst($log['approver_role']); ?></span>
                                            </td>
                                            <td><?php echo formatDate($log['created_at']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Mobile View for Approval Logs -->
                        <div class="d-md-none">
                            <div class="logs-list">
                                <?php foreach ($approvalLogs as $log): ?>
                                    <div class="card mb-3">
                                        <div class="card-header">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <small>
                                                    <a href="<?php echo SITE_URL; ?>/views/admin/notices.php?action=view&id=<?php echo $log['notice_id']; ?>">
                                                        <?php echo htmlspecialchars($log['notice_title']); ?>
                                                    </a>
                                                </small>
                                                <small><?php echo formatDate($log['created_at']); ?></small>
                                            </div>
                                        </div>
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between mb-2">
                                                <span>
                                                    <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($log['student_name']); ?>
                                                </span>
                                                <?php if ($log['action'] === 'approved'): ?>
                                                    <span class="badge bg-success">Approved</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Rejected</span>
                                                <?php endif; ?>
                                            </div>
                                            <p class="card-text"><?php echo nl2br(htmlspecialchars($log['comment'])); ?></p>
                                            <div class="mt-2 text-muted">
                                                <small>
                                                    <i class="fas fa-user-shield me-1"></i>
                                                    Approved by: <?php echo htmlspecialchars($log['approver_name']); ?>
                                                    <span class="badge bg-info ms-1"><?php echo ucfirst($log['approver_role']); ?></span>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>No approval logs found.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer
include $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/footer.php';
?>
