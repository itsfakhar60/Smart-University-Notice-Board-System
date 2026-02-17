<?php
/**
 * HOD Profile View
 * Displays and allows editing of HOD profile
 */

// Include configuration and authentication
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/auth.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/functions.php';

// Require HOD role
requireRole('hod');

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
        <a href="<?php echo SITE_URL; ?>/views/hod/dashboard.php" class="btn btn-secondary">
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
                    <div class="avatar avatar-hod profile-image mb-3"><?php echo substr($user['full_name'], 0, 1); ?></div>
                    <h5 class="mb-1"><?php echo htmlspecialchars($user['full_name']); ?></h5>
                    <p class="text-muted mb-3"><?php echo htmlspecialchars($user['email']); ?></p>
                    <div class="d-flex justify-content-center flex-column align-items-center">
                        <span class="badge bg-success mb-2">Head of Department</span>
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
                    <a href="<?php echo SITE_URL; ?>/views/hod/change_password.php" class="btn btn-warning w-100 mb-2">
                        <i class="fas fa-key me-2"></i>Change Password
                    </a>
                </div>
            </div>
            
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Department Statistics</h5>
                </div>
                <div class="card-body">
                    <?php
                    // Get student count
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM users WHERE department_id = ? AND role = 'student'");
                    $stmt->bind_param("i", $departmentId);
                    $stmt->execute();
                    $studentCount = $stmt->get_result()->fetch_assoc()['count'];
                    
                    // Get notice count
                    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM notices WHERE department_id = ?");
                    $stmt->bind_param("i", $departmentId);
                    $stmt->execute();
                    $noticeCount = $stmt->get_result()->fetch_assoc()['count'];
                    ?>
                    
                    <div class="row text-center">
                        <div class="col-6">
                            <div class="card bg-primary text-white mb-2">
                                <div class="card-body py-2">
                                    <h3 class="mb-0"><?php echo $studentCount; ?></h3>
                                </div>
                            </div>
                            <p>Students</p>
                        </div>
                        <div class="col-6">
                            <div class="card bg-success text-white mb-2">
                                <div class="card-body py-2">
                                    <h3 class="mb-0"><?php echo $noticeCount; ?></h3>
                                </div>
                            </div>
                            <p>Notices</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Edit Profile</h5>
                </div>
                <div class="card-body">
                    <form method="post" action="<?php echo SITE_URL; ?>/controllers/profile_controller.php" class="needs-validation" novalidate>
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="mb-3">
                            <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="full_name" name="full_name" required
                                   value="<?php echo htmlspecialchars($user['full_name']); ?>">
                            <div class="invalid-feedback">
                                Please enter your full name.
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" required
                                   value="<?php echo htmlspecialchars($user['email']); ?>">
                            <div class="invalid-feedback">
                                Please enter a valid email address.
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" value="<?php echo htmlspecialchars($user['username']); ?>" readonly>
                            <div class="form-text">
                                Username cannot be changed.
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="department" class="form-label">Department</label>
                            <input type="text" class="form-control" id="department" value="<?php echo htmlspecialchars($user['department_name']); ?>" readonly>
                            <div class="form-text">
                                Department assignment can only be changed by an administrator.
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Update Profile
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Recent Activity</h5>
                </div>
                <div class="card-body">
                    <?php
                    // Get recent activity logs for this user
                    $stmt = $conn->prepare("
                        SELECT * FROM audit_logs 
                        WHERE user_id = ? 
                        ORDER BY created_at DESC 
                        LIMIT 5
                    ");
                    $stmt->bind_param("i", $userId);
                    $stmt->execute();
                    $logsResult = $stmt->get_result();
                    ?>
                    
                    <?php if ($logsResult->num_rows > 0): ?>
                        <div class="list-group">
                            <?php while ($log = $logsResult->fetch_assoc()): ?>
                                <div class="list-group-item list-group-item-action">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($log['action']); ?></h6>
                                        <small><?php echo formatDate($log['created_at']); ?></small>
                                    </div>
                                    <?php if (!empty($log['details'])): ?>
                                        <small class="text-muted"><?php echo htmlspecialchars($log['details']); ?></small>
                                    <?php endif; ?>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-center">No recent activity found.</p>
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
