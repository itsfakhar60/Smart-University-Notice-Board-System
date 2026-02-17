<?php
/**
 * Admin Notices View
 * Displays and manages notices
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
$noticeId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Database connection
global $conn;

// Handle view, add, edit actions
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
        header('Location: ' . SITE_URL . '/views/admin/notices.php');
        exit;
    }
    
    $notice = $result->fetch_assoc();
    
    // Get comments for this notice (including pending for admin)
    $comments = getComments($noticeId, true, 'all');
    
    // Handle comment submission and approval
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_action'])) {
        if ($_POST['comment_action'] === 'add') {
            $commentText = trim($_POST['comment_text']);
            $parentId = isset($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
            
            if (!empty($commentText)) {
                if (addComment($noticeId, $commentText, $parentId)) {
                    setMessage('Your comment has been added', 'success');
                    header('Location: ' . SITE_URL . '/views/admin/notices.php?action=view&id=' . $noticeId);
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
                header('Location: ' . SITE_URL . '/views/admin/notices.php?action=view&id=' . $noticeId);
                exit;
            } else {
                setMessage('Failed to update comment status', 'danger');
            }
        }
    }
}
elseif ($action === 'edit' && $noticeId > 0) {
    // Get notice details for editing
    $stmt = $conn->prepare("SELECT * FROM notices WHERE id = ?");
    $stmt->bind_param("i", $noticeId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        setMessage('Notice not found', 'danger');
        header('Location: ' . SITE_URL . '/views/admin/notices.php');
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
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
            <h1 class="mt-4">Manage Notices</h1>
            <a href="<?php echo SITE_URL; ?>/views/admin/notices.php?action=add" class="btn btn-primary mt-3 mt-md-0">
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
                <form method="get" action="<?php echo SITE_URL; ?>/views/admin/notices.php" class="row g-3">
                    <input type="hidden" name="action" value="list">
                    
                    <div class="col-md-4">
                        <label for="search" class="form-label">Search</label>
                        <input type="text" class="form-control" id="search" name="search" placeholder="Search by title or content" 
                               value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                    </div>
                    
                    <div class="col-md-3">
                        <label for="type" class="form-label">Type</label>
                        <select class="form-select" id="type" name="type">
                            <option value="">All Types</option>
                            <option value="global" <?php echo (isset($_GET['type']) && $_GET['type'] === 'global') ? 'selected' : ''; ?>>All Department</option>
                            <option value="department" <?php echo (isset($_GET['type']) && $_GET['type'] === 'department') ? 'selected' : ''; ?>>Department</option>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label for="department_id" class="form-label">Department</label>
                        <select class="form-select" id="department_id" name="department_id">
                            <option value="">All Departments</option>
                            <?php
                            $departments = getAllDepartments();
                            foreach ($departments as $dept) {
                                $selected = (isset($_GET['department_id']) && $_GET['department_id'] == $dept['id']) ? 'selected' : '';
                                echo '<option value="' . $dept['id'] . '" ' . $selected . '>' . htmlspecialchars($dept['name']) . '</option>';
                            }
                            ?>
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
        
        <!-- Notices Table -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-table me-1"></i>
                All Notices
            </div>
            <div class="card-body">
                <?php
                // Build query based on filters
                $sql = "
                    SELECT n.*, u.full_name, d.name as department_name 
                    FROM notices n
                    LEFT JOIN users u ON n.created_by = u.id
                    LEFT JOIN departments d ON n.department_id = d.id
                    WHERE 1=1
                ";
                $params = [];
                
                // Apply search filter
                if (isset($_GET['search']) && !empty($_GET['search'])) {
                    $search = '%' . $_GET['search'] . '%';
                    $sql .= " AND (n.title LIKE ? OR n.description LIKE ?)";
                    $params[] = $search;
                    $params[] = $search;
                }
                
                // Apply type filter
                if (isset($_GET['type']) && !empty($_GET['type'])) {
                    $sql .= " AND n.type = ?";
                    $params[] = $_GET['type'];
                }
                
                // Apply department filter
                if (isset($_GET['department_id']) && !empty($_GET['department_id'])) {
                    $sql .= " AND n.department_id = ?";
                    $params[] = (int)$_GET['department_id'];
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
                    <!-- Mobile View (Card Layout) -->
                    <div class="d-md-none">
                        <?php while ($notice = $result->fetch_assoc()): ?>
                            <div class="card mb-3 notice-card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0"><?php echo htmlspecialchars($notice['title']); ?></h5>
                                    <div>
                                        <?php if ($notice['type'] === 'global'): ?>
                                            <span class="badge bg-primary">All Department</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Department</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-5 fw-bold">ID:</div>
                                        <div class="col-7"><?php echo $notice['id']; ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-5 fw-bold">Department:</div>
                                        <div class="col-7">
                                            <?php 
                                            if ($notice['type'] === 'global') {
                                                echo 'All Departments';
                                            } else {
                                                echo htmlspecialchars($notice['department_name']);
                                            }
                                            ?>
                                        </div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-5 fw-bold">Posted By:</div>
                                        <div class="col-7"><?php echo htmlspecialchars($notice['full_name']); ?></div>
                                    </div>
                                    <div class="row mb-3">
                                        <div class="col-5 fw-bold">Date:</div>
                                        <div class="col-7"><?php echo formatDate($notice['created_at']); ?></div>
                                    </div>
                                    <div class="d-flex justify-content-end">
                                        <a href="<?php echo SITE_URL; ?>/views/admin/notices.php?action=view&id=<?php echo $notice['id']; ?>" class="btn btn-sm btn-info me-2" title="View">
                                            <i class="fas fa-eye me-1"></i> View
                                        </a>
                                        <a href="<?php echo SITE_URL; ?>/views/admin/notices.php?action=edit&id=<?php echo $notice['id']; ?>" class="btn btn-sm btn-primary me-2" title="Edit">
                                            <i class="fas fa-edit me-1"></i> Edit
                                        </a>
                                        <form method="post" action="<?php echo SITE_URL; ?>/controllers/admin/notice_controller.php" class="d-inline">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="notice_id" value="<?php echo $notice['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger btn-delete" title="Delete" onclick="return confirm('Are you sure you want to delete this notice?')">
                                                <i class="fas fa-trash me-1"></i> Delete
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                        <?php mysqli_data_seek($result, 0); ?>
                    </div>
                    
                    <!-- Desktop View (Table Layout) -->
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Title</th>
                                    <th>Type</th>
                                    <th>Attachment</th>
                                    <th>Scheduling</th>
                                    <th>Posted By</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($notice = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $notice['id']; ?></td>
                                        <td><?php echo htmlspecialchars($notice['title']); ?></td>
                                        <td>
                                            <?php if ($notice['type'] === 'global'): ?>
                                                <span class="badge bg-primary">All Department</span>
                                            <?php else: ?>
                                                <span class="badge bg-success">Department</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($notice['attachment']): ?>
                                                <a href="<?php echo SITE_URL; ?>/controllers/preview_controller.php?file=<?php echo $notice['attachment']; ?>&notice_id=<?php echo $notice['id']; ?>" class="btn btn-sm btn-info" title="View Attachment">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">No attachment</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php 
                                            $schedulingStatus = 'Manual';
                                            $badgeClass = 'secondary';
                                            
                                            if ($notice['is_scheduled']) {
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
                                                    $schedulingStatus = 'Scheduled';
                                                    $badgeClass = 'success';
                                                }
                                            }
                                            ?>
                                            <span class="badge bg-<?php echo $badgeClass; ?>">
                                                <?php echo $schedulingStatus; ?>
                                            </span>
                                            <br>
                                            <small class="text-muted">
                                                <?php if ($notice['scheduled_start']): ?>
                                                    Start: <?php echo date('M j, Y H:i', strtotime($notice['scheduled_start'])); ?><br>
                                                <?php endif; ?>
                                                <?php if ($notice['scheduled_end']): ?>
                                                    End: <?php echo date('M j, Y H:i', strtotime($notice['scheduled_end'])); ?>
                                                <?php endif; ?>
                                            </small>
                                        </td>
                                        <td><?php echo htmlspecialchars($notice['full_name']); ?></td>
                                        <td><?php echo formatDate($notice['created_at']); ?></td>
                                        <td>
                                            <a href="<?php echo SITE_URL; ?>/views/admin/notices.php?action=view&id=<?php echo $notice['id']; ?>" class="btn btn-sm btn-info" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="<?php echo SITE_URL; ?>/views/admin/notices.php?action=edit&id=<?php echo $notice['id']; ?>" class="btn btn-sm btn-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form method="post" action="<?php echo SITE_URL; ?>/controllers/admin/notice_controller.php" class="d-inline">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="notice_id" value="<?php echo $notice['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger btn-delete" title="Delete" onclick="return confirm('Are you sure you want to delete this notice?')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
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
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
            <h1 class="mt-4">View Notice</h1>
            <div class="mt-3 mt-md-0 d-flex flex-wrap">
                <a href="<?php echo SITE_URL; ?>/views/admin/notices.php" class="btn btn-secondary me-2 mb-2 mb-md-0">
                    <i class="fas fa-arrow-left me-2"></i>Back to List
                </a>
                <a href="<?php echo SITE_URL; ?>/views/admin/notices.php?action=edit&id=<?php echo $notice['id']; ?>" class="btn btn-primary">
                    <i class="fas fa-edit me-2"></i>Edit Notice
                </a>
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
                
                <div class="mt-2">
                    <h6 class="fw-bold">Scheduling Status:</h6>
                    <?php 
                    function getSchedulingStatus($notice) {
                        if (!$notice['is_scheduled']) {
                            return ['status' => 'Manual', 'class' => 'badge-secondary'];
                        }
                        
                        $now = new DateTime();
                        $start = new DateTime($notice['scheduled_start']);
                        $end = new DateTime($notice['scheduled_end']);
                        
                        // Check actual activation state
                        if ($notice['is_active'] == 1) {
                            return ['status' => 'Active', 'class' => 'badge-success'];
                        } elseif ($now > $end) {
                            return ['status' => 'Expired', 'class' => 'badge-danger'];
                        } elseif ($now < $start) {
                            return ['status' => 'Scheduled', 'class' => 'badge-warning'];
                        } else {
                            return ['status' => 'Scheduled', 'class' => 'badge-info'];
                        }
                    }
                    $schedulingStatus = getSchedulingStatus($notice);
                    ?>
                    <span class="badge bg-<?php echo $schedulingStatus['class']; ?>">
                        <?php echo $schedulingStatus['status']; ?>
                    </span>
                    <br>
                    <small class="text-muted">
                        <?php if ($notice['scheduled_start']): ?>
                            Start: <?php echo date('M j, Y H:i', strtotime($notice['scheduled_start'])); ?><br>
                        <?php endif; ?>
                        <?php if ($notice['scheduled_end']): ?>
                            End: <?php echo date('M j, Y H:i', strtotime($notice['scheduled_end'])); ?>
                        <?php endif; ?>
                    </small>
                </div>
            </div>
        </div>
        
        <?php 
        // Include comments section
        if ($action === 'view') {
            include $_SERVER['DOCUMENT_ROOT'] . '/notice/views/admin/notice_comments.php';
        }
        ?>
        
    <?php elseif ($action === 'add' || $action === 'edit'): ?>
        <!-- Add/Edit Notice Form -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
            <h1 class="mt-4"><?php echo $action === 'add' ? 'Add New Notice' : 'Edit Notice'; ?></h1>
            <a href="<?php echo SITE_URL; ?>/views/admin/notices.php" class="btn btn-secondary mt-3 mt-md-0">
                <i class="fas fa-arrow-left me-2"></i>Back to List
            </a>
        </div>
        
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-<?php echo $action === 'add' ? 'plus-circle' : 'edit'; ?> me-1"></i>
                <?php echo $action === 'add' ? 'Create New Notice' : 'Update Notice'; ?>
            </div>
            <div class="card-body">
                <form method="post" action="<?php echo SITE_URL; ?>/controllers/admin/notice_controller.php" enctype="multipart/form-data" class="needs-validation" novalidate>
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
                        <label for="type" class="form-label">Notice Type <span class="text-danger">*</span></label>
                        <select class="form-select" id="type" name="type" required onchange="toggleDepartmentField()">
                            <option value="">Select Type</option>
                            <option value="global" <?php echo ($action === 'edit' && $notice['type'] === 'global') ? 'selected' : ''; ?>>All Department</option>
                            <option value="department" <?php echo ($action === 'edit' && $notice['type'] === 'department') ? 'selected' : ''; ?>>Department Specific</option>
                        </select>
                        <div class="invalid-feedback">
                            Please select a notice type.
                        </div>
                    </div>
                    
                    <div class="mb-3" id="departmentField" style="display: <?php echo ($action === 'edit' && $notice['type'] === 'department') ? 'block' : 'none'; ?>;">
                        <label for="department_id" class="form-label">Department <span class="text-danger">*</span></label>
                        <select class="form-select" id="department_id" name="department_id">
                            <option value="">Select Department</option>
                            <?php
                            $departments = getAllDepartments();
                            foreach ($departments as $dept) {
                                $selected = ($action === 'edit' && $notice['department_id'] == $dept['id']) ? 'selected' : '';
                                echo '<option value="' . $dept['id'] . '" ' . $selected . '>' . htmlspecialchars($dept['name']) . '</option>';
                            }
                            ?>
                        </select>
                        <div class="invalid-feedback">
                            Please select a department.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="attachment" class="form-label">Attachment (Optional)</label>
                        <input type="file" class="form-control" id="attachment" name="attachment"
                               accept=".jpg,.jpeg,.png,.gif,.pdf">
                        <div class="form-text">
                            Allowed file types: JPG, JPEG, PNG, GIF, PDF. Maximum size: 5MB.
                        </div>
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
                                           <?php echo ($action === 'edit' && $notice['is_scheduled']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_scheduled">
                                        Enable automatic scheduling for this notice
                                    </label>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <label for="scheduled_start" class="form-label">Start Date & Time</label>
                                    <input type="datetime-local" class="form-control" id="scheduled_start" name="scheduled_start"
                                           value="<?php echo ($action === 'edit' && $notice['scheduled_start']) ? date('Y-m-d\TH:i', strtotime($notice['scheduled_start'])) : ''; ?>">
                                    <div class="form-text">
                                        Leave empty for immediate publication
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label for="scheduled_end" class="form-label">End Date & Time</label>
                                    <input type="datetime-local" class="form-control" id="scheduled_end" name="scheduled_end"
                                           value="<?php echo ($action === 'edit' && $notice['scheduled_end']) ? date('Y-m-d\TH:i', strtotime($notice['scheduled_end'])) : ''; ?>">
                                    <div class="form-text">
                                        Leave empty for indefinite duration
                                    </div>
                                </div>
                            </div>

                            <div class="alert alert-info mt-3 mb-0">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>Note:</strong> When scheduling is enabled, this notice will automatically be published at the specified start time and unpublished at the end time (if provided).
                            </div>
                        </div>
                    </div>    <?php if ($action === 'edit' && $notice['attachment']): ?>
                            <div class="mt-2">
                                <p class="mb-1">Current attachment:</p>
                                <div class="d-flex align-items-center flex-wrap">
                                    <a href="<?php echo SITE_URL; ?>/assets/uploads/<?php echo $notice['attachment']; ?>" target="_blank" class="btn btn-sm btn-outline-primary me-2 mb-2">
                                        <i class="fas fa-download me-2"></i>Download
                                    </a>
                                    <a href="<?php echo SITE_URL; ?>/controllers/preview_controller.php?file=<?php echo $notice['attachment']; ?>&notice_id=<?php echo $notice['id']; ?>" class="btn btn-sm btn-outline-info mb-2">
                                        <i class="fas fa-eye me-2"></i>Preview
                                    </a>
                                </div>
                                <div class="text-truncate small text-muted mt-1">
                                    <?php echo basename($notice['attachment']); ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mt-4 d-flex flex-wrap">
                        <button type="submit" class="btn btn-success me-2 mb-2">
                            <i class="fas fa-save me-2"></i><?php echo $action === 'add' ? 'Create Notice' : 'Update Notice'; ?>
                        </button>
                        <a href="<?php echo SITE_URL; ?>/views/admin/notices.php" class="btn btn-secondary mb-2">
                            <i class="fas fa-times me-2"></i>Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
/* Mobile responsiveness enhancements */
@media (max-width: 767.98px) {
    .notice-card .card-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .notice-card .card-header h5 {
        margin-bottom: 0.5rem;
    }
    
    .file-preview-container img {
        max-width: 100%;
        height: auto;
    }
    
    .container-fluid {
        padding-left: 10px;
        padding-right: 10px;
    }
}
</style>

<script>
function toggleDepartmentField() {
    var noticeType = document.getElementById('type').value;
    var departmentField = document.getElementById('departmentField');
    
    if (noticeType === 'department') {
        departmentField.style.display = 'block';
        document.getElementById('department_id').setAttribute('required', 'required');
    } else {
        departmentField.style.display = 'none';
        document.getElementById('department_id').removeAttribute('required');
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    toggleDepartmentField();
});
</script>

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
