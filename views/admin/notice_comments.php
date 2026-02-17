<!-- Comments Section -->
<div class="card mt-4 mb-4">
    <div class="card-header">
        <i class="fas fa-comments me-1"></i>
        Comments
        <span class="badge bg-primary ms-2"><?php echo count($comments); ?></span>
    </div>
    <div class="card-body">
        <!-- Comment Form -->
        <form method="post" action="<?php echo SITE_URL; ?>/views/admin/notices.php?action=view&id=<?php echo $noticeId; ?>" class="mb-4">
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
        <h5 class="mt-4 mb-3">All Comments</h5>
        
        <?php if (count($comments) > 0): ?>
            <div class="comments-list">
                <?php foreach ($comments as $comment): ?>
                    <div class="comment-item card mb-3 <?php echo $comment['status'] === 'pending' ? 'border-warning' : ''; ?>">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <h6 class="card-subtitle mb-2 text-muted">
                                    <i class="fas fa-user me-2"></i><?php echo htmlspecialchars($comment['user_name']); ?>
                                    <small class="ms-2"><?php echo formatDate($comment['created_at']); ?></small>
                                    
                                    <?php if ($comment['status'] === 'pending'): ?>
                                        <span class="badge bg-warning text-dark ms-2">Pending Approval</span>
                                    <?php elseif ($comment['status'] === 'rejected'): ?>
                                        <span class="badge bg-danger ms-2">Rejected</span>
                                    <?php endif; ?>
                                </h6>
                                
                                <?php if ($comment['status'] === 'pending'): ?>
                                    <div class="approval-actions">
                                        <form method="post" action="<?php echo SITE_URL; ?>/views/admin/notices.php?action=view&id=<?php echo $noticeId; ?>" class="d-inline">
                                            <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                                            <input type="hidden" name="comment_action" value="approve">
                                            <button type="submit" class="btn btn-success btn-sm">
                                                <i class="fas fa-check me-1"></i>Approve
                                            </button>
                                        </form>
                                        <form method="post" action="<?php echo SITE_URL; ?>/views/admin/notices.php?action=view&id=<?php echo $noticeId; ?>" class="d-inline ms-1">
                                            <input type="hidden" name="comment_id" value="<?php echo $comment['id']; ?>">
                                            <input type="hidden" name="comment_action" value="reject">
                                            <button type="submit" class="btn btn-danger btn-sm">
                                                <i class="fas fa-times me-1"></i>Reject
                                            </button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <p class="card-text"><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></p>
                            
                            <!-- Reply Button -->
                            <button class="btn btn-sm btn-outline-primary reply-btn" data-comment-id="<?php echo $comment['id']; ?>">
                                <i class="fas fa-reply me-1"></i>Reply
                            </button>
                            
                            <!-- Reply Form (Hidden by default) -->
                            <div class="reply-form mt-3" id="reply-form-<?php echo $comment['id']; ?>" style="display: none;">
                                <form method="post" action="<?php echo SITE_URL; ?>/views/admin/notices.php?action=view&id=<?php echo $noticeId; ?>">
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
                                        <div class="reply-item mb-3 <?php echo $reply['status'] === 'pending' ? 'border-warning p-2 rounded' : ''; ?>">
                                            <div class="d-flex justify-content-between">
                                                <h6 class="card-subtitle mb-2 text-muted">
                                                    <i class="fas fa-user me-2"></i><?php echo htmlspecialchars($reply['user_name']); ?>
                                                    <small class="ms-2"><?php echo formatDate($reply['created_at']); ?></small>
                                                    
                                                    <?php if ($reply['status'] === 'pending'): ?>
                                                        <span class="badge bg-warning text-dark ms-2">Pending Approval</span>
                                                    <?php elseif ($reply['status'] === 'rejected'): ?>
                                                        <span class="badge bg-danger ms-2">Rejected</span>
                                                    <?php endif; ?>
                                                </h6>
                                                
                                                <?php if ($reply['status'] === 'pending'): ?>
                                                    <div class="approval-actions">
                                                        <form method="post" action="<?php echo SITE_URL; ?>/views/admin/notices.php?action=view&id=<?php echo $noticeId; ?>" class="d-inline">
                                                            <input type="hidden" name="comment_id" value="<?php echo $reply['id']; ?>">
                                                            <input type="hidden" name="comment_action" value="approve">
                                                            <button type="submit" class="btn btn-success btn-sm btn-sm">
                                                                <i class="fas fa-check me-1"></i>Approve
                                                            </button>
                                                        </form>
                                                        <form method="post" action="<?php echo SITE_URL; ?>/views/admin/notices.php?action=view&id=<?php echo $noticeId; ?>" class="d-inline ms-1">
                                                            <input type="hidden" name="comment_id" value="<?php echo $reply['id']; ?>">
                                                            <input type="hidden" name="comment_action" value="reject">
                                                            <button type="submit" class="btn btn-danger btn-sm btn-sm">
                                                                <i class="fas fa-times me-1"></i>Reject
                                                            </button>
                                                        </form>
                                                    </div>
                                                <?php endif; ?>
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
