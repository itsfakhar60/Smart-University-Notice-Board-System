<?php
/**
 * HOD Comments Management
 * Allows HODs to view and approve/reject comments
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
$commentId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get department ID
$departmentId = $_SESSION['department_id'];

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
    header('Location: ' . SITE_URL . '/views/hod/comments.php');
    exit;
}

// Get pending comments for this department
$pendingComments = getPendingComments($departmentId);

// Include header
include $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/header.php';
?>

<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mt-4">Comment Management</h1>
    </div>
    
    <!-- Pending Comments -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-comments me-1"></i>
            Pending Comments
            <span class="badge bg-primary ms-2"><?php echo count($pendingComments); ?></span>
        </div>
        <div class="card-body">
            <?php if (count($pendingComments) > 0): ?>
                <div class="table-responsive">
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
                                        <a href="<?php echo SITE_URL; ?>/views/hod/notices.php?action=view&id=<?php echo $comment['notice_id']; ?>">
                                            <?php echo htmlspecialchars($comment['notice_title']); ?>
                                        </a>
                                    </td>
                                    <td><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></td>
                                    <td><?php echo htmlspecialchars($comment['user_name']); ?></td>
                                    <td><?php echo formatDate($comment['created_at']); ?></td>
                                    <td>
                                        <div class="d-flex">
                                            <form method="post" action="<?php echo SITE_URL; ?>/views/hod/comments.php" class="me-2">
                                                <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                                                <input type="hidden" name="comment_action" value="approve">
                                                <button type="submit" class="btn btn-success btn-sm">
                                                    <i class="fas fa-check me-1"></i>Approve
                                                </button>
                                            </form>
                                            <form method="post" action="<?php echo SITE_URL; ?>/views/hod/comments.php">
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
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>No pending comments to approve.
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Mobile View for Pending Comments -->
    <div class="d-md-none">
        <?php if (count($pendingComments) > 0): ?>
            <div class="comments-list">
                <?php foreach ($pendingComments as $comment): ?>
                    <div class="card mb-3">
                        <div class="card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <small>
                                    <a href="<?php echo SITE_URL; ?>/views/hod/notices.php?action=view&id=<?php echo $comment['notice_id']; ?>">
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
                                <form method="post" action="<?php echo SITE_URL; ?>/views/hod/comments.php" class="me-2">
                                    <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                                    <input type="hidden" name="comment_action" value="approve">
                                    <button type="submit" class="btn btn-success btn-sm">
                                        <i class="fas fa-check me-1"></i>Approve
                                    </button>
                                </form>
                                <form method="post" action="<?php echo SITE_URL; ?>/views/hod/comments.php">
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
        <?php endif; ?>
    </div>
</div>

<?php
// Include footer
include $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/footer.php';
?>
