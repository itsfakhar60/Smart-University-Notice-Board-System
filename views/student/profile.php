<?php
/**
 * Student Profile View
 * Displays and allows editing of student profile
 */

// Include configuration and authentication
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/auth.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/functions.php';

// Require student role
requireRole('student');

// Get user details
global $conn;
$userId = $_SESSION['user_id'];
$departmentId = $_SESSION['department_id'];

$stmt = $conn->prepare("
    SELECT u.*, d.name as department_name 
    FROM users u
    LEFT JOIN departments d ON u.department_id = d.id
    WHERE u.id = ?
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Include header
include $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/header.php';
?>

<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mt-4">My Profile</h1>
        <a href="<?php echo SITE_URL; ?>/views/student/dashboard.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
        </a>
    </div>
    
    <div class="row">
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Profile Information</h5>
                </div>
                <div class="card-body text-center">
                    <div class="avatar avatar-student profile-image mb-3"><?php echo substr($user['full_name'], 0, 1); ?></div>
                    <h5 class="mb-1"><?php echo htmlspecialchars($user['full_name']); ?></h5>
                    <p class="text-muted mb-3"><?php echo htmlspecialchars($user['email']); ?></p>
                    <div class="d-flex justify-content-center flex-column align-items-center">
                        <span class="badge bg-info mb-2">Student</span>
                        <span class="badge bg-primary"><?php echo htmlspecialchars($user['department_name']); ?></span>
                    </div>
                </div>
                <div class="card-footer">
                    <div class="d-flex justify-content-between">
                        <span><strong>Username:</strong> <?php echo htmlspecialchars($user['username']); ?></span>
                        <span><strong>Member Since:</strong> <?php echo date('M Y', strtotime($user['created_at'])); ?></span>
                    </div>
                </div>
            </div>
            
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Account Actions</h5>
                </div>
                <div class="card-body">
                    <a href="<?php echo SITE_URL; ?>/views/student/change_password.php" class="btn btn-warning w-100 mb-2">
                        <i class="fas fa-key me-2"></i>Change Password
                    </a>
                </div>
            </div>
            
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Notice Summary</h5>
                </div>
                <div class="card-body">
                    <?php
                    // Get department notice count
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM notices WHERE department_id = ?");
                    $stmt->bind_param("i", $departmentId);
                    $stmt->execute();
                    $deptNoticeCount = $stmt->get_result()->fetch_assoc()['count'];
                    
                    // Get all department notice count
                    $stmt = $conn->query("SELECT COUNT(*) as count FROM notices WHERE type = 'global'");
                    $allDeptNoticeCount = $stmt->fetch_assoc()['count'];
                    ?>
                    
                    <div class="row text-center">
                        <div class="col-6">
                            <div class="card bg-primary text-white mb-2">
                                <div class="card-body py-2">
                                    <h3 class="mb-0"><?php echo $deptNoticeCount; ?></h3>
                                </div>
                            </div>
                            <p>Department Notices</p>
                        </div>
                        <div class="col-6">
                            <div class="card bg-success text-white mb-2">
                                <div class="card-body py-2">
                                    <h3 class="mb-0"><?php echo $allDeptNoticeCount; ?></h3>
                                </div>
                            </div>
                            <p>All Department Notices</p>
                        </div>
                    </div>
                    
                    <div class="mt-3 text-center">
                        <a href="<?php echo SITE_URL; ?>/views/student/notices.php" class="btn btn-primary">
                            <i class="fas fa-bullhorn me-2"></i>View All Notices
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Profile Information</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info mb-4">
                        <i class="fas fa-info-circle me-2"></i>
                        Student profiles can only be updated by administrators or HODs. Please contact your department HOD if you need to update your information.
                    </div>
                    
                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label fw-bold">Full Name:</label>
                        <div class="col-sm-9">
                            <p class="form-control-plaintext"><?php echo htmlspecialchars($user['full_name']); ?></p>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label fw-bold">Email:</label>
                        <div class="col-sm-9">
                            <p class="form-control-plaintext"><?php echo htmlspecialchars($user['email']); ?></p>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label fw-bold">Username:</label>
                        <div class="col-sm-9">
                            <p class="form-control-plaintext"><?php echo htmlspecialchars($user['username']); ?></p>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label fw-bold">Department:</label>
                        <div class="col-sm-9">
                            <p class="form-control-plaintext"><?php echo htmlspecialchars($user['department_name']); ?></p>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label fw-bold">Member Since:</label>
                        <div class="col-sm-9">
                            <p class="form-control-plaintext"><?php echo date('F j, Y', strtotime($user['created_at'])); ?></p>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <a href="<?php echo SITE_URL; ?>/views/student/change_password.php" class="btn btn-warning">
                            <i class="fas fa-key me-2"></i>Change Password
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Recent Notices</h5>
                </div>
                <div class="card-body">
                    <?php
                    // Get recent notices (both department and all department)
$stmt = $conn->prepare("
    SELECT n.*, u.full_name as posted_by
    FROM notices n
    LEFT JOIN users u ON n.created_by = u.id
    WHERE (n.department_id = ? OR n.type = 'global')
    AND n.is_active = 1
    ORDER BY n.created_at DESC
    LIMIT 5
");
                    $stmt->bind_param("i", $departmentId);
                    $stmt->execute();
                    $noticesResult = $stmt->get_result();
                    ?>
                    
                    <?php if ($noticesResult->num_rows > 0): ?>
                        <div class="list-group">
                            <?php while ($notice = $noticesResult->fetch_assoc()): ?>
                                <a href="<?php echo SITE_URL; ?>/views/student/notices.php?action=view&id=<?php echo $notice['id']; ?>" class="list-group-item list-group-item-action">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($notice['title']); ?></h6>
                                        <small>
                                            <?php if ($notice['type'] === 'global'): ?>
                                                <span class="badge bg-primary">All Department</span>
                                            <?php else: ?>
                                                <span class="badge bg-success">Department</span>
                                            <?php endif; ?>
                                        </small>
                                    </div>
                                    <p class="mb-1 text-truncate"><?php echo htmlspecialchars(substr($notice['description'], 0, 100)); ?></p>
                                    <small class="text-muted">
                                        Posted by: <?php echo htmlspecialchars($notice['posted_by']); ?> | 
                                        <?php echo formatDate($notice['created_at']); ?>
                                    </small>
                                </a>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-center">No notices found.</p>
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
