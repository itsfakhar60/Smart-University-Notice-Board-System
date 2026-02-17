<?php
/**
 * Admin HODs View
 * Displays and manages HOD users
 */

// Include configuration and authentication
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/auth.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/functions.php';

// Require admin role
requireRole('admin');

// Get action from query string
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$departmentId = isset($_GET['department_id']) ? (int)$_GET['department_id'] : 0;

// Database connection
global $conn;

// Handle view, add, edit actions
if (($action === 'edit' || $action === 'view') && $userId > 0) {
    // Get HOD details
    $stmt = $conn->prepare("
        SELECT u.*, d.name as department_name 
        FROM users u
        LEFT JOIN departments d ON u.department_id = d.id
        WHERE u.id = ? AND u.role = 'hod'
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        setMessage('HOD not found', 'danger');
        header('Location: ' . SITE_URL . '/views/admin/hods.php');
        exit;
    }
    
    $hod = $result->fetch_assoc();
    
    if ($action === 'view') {
        // Get notice count for this HOD
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count 
            FROM notices 
            WHERE created_by = ?
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $noticeCountResult = $stmt->get_result();
        $noticeCount = $noticeCountResult->fetch_assoc()['count'];
        
        // Get student count for this HOD's department
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count 
            FROM users 
            WHERE department_id = ? AND role = 'student'
        ");
        $stmt->bind_param("i", $hod['department_id']);
        $stmt->execute();
        $studentCountResult = $stmt->get_result();
        $studentCount = $studentCountResult->fetch_assoc()['count'];
    }
}

// Include header
include $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/header.php';
?>

<div class="container-fluid px-4">
    <?php if ($action === 'list'): ?>
        <!-- HOD List View -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mt-4">Manage HODs</h1>
            <a href="<?php echo SITE_URL; ?>/views/admin/hods.php?action=add" class="btn btn-primary">
                <i class="fas fa-plus-circle me-2"></i>Add New HOD
            </a>
        </div>
        
        <!-- HODs Table -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-table me-1"></i>
                All Heads of Departments
            </div>
            <div class="card-body">
                <?php
                // Get all HODs
                $result = $conn->query("
                    SELECT u.*, d.name as department_name 
                    FROM users u
                    LEFT JOIN departments d ON u.department_id = d.id
                    WHERE u.role = 'hod'
                    ORDER BY d.name
                ");
                ?>
                
                <?php if ($result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Department</th>
                                    <th>Created At</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($hod = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $hod['id']; ?></td>
                                        <td><?php echo htmlspecialchars($hod['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($hod['username']); ?></td>
                                        <td><?php echo htmlspecialchars($hod['email']); ?></td>
                                        <td><?php echo htmlspecialchars($hod['department_name']); ?></td>
                                        <td><?php echo formatDate($hod['created_at']); ?></td>
                                        <td>
                                            <a href="<?php echo SITE_URL; ?>/views/admin/hods.php?action=view&id=<?php echo $hod['id']; ?>" class="btn btn-sm btn-info" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="<?php echo SITE_URL; ?>/views/admin/hods.php?action=edit&id=<?php echo $hod['id']; ?>" class="btn btn-sm btn-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form method="post" action="<?php echo SITE_URL; ?>/controllers/admin/user_controller.php" class="d-inline">
                                                <input type="hidden" name="action" value="reset_password">
                                                <input type="hidden" name="user_id" value="<?php echo $hod['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-warning" title="Reset Password" onclick="return confirm('Are you sure you want to reset the password for this HOD?')">
                                                    <i class="fas fa-key"></i>
                                                </button>
                                            </form>
                                            <form method="post" action="<?php echo SITE_URL; ?>/controllers/admin/user_controller.php" class="d-inline">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="user_id" value="<?php echo $hod['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger btn-delete" title="Delete" onclick="return confirm('Are you sure you want to delete this HOD? This action cannot be undone.')">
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
                    <p class="text-center">No HODs found.</p>
                <?php endif; ?>
            </div>
        </div>
        
    <?php elseif ($action === 'view'): ?>
        <!-- View HOD Details -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mt-4">HOD Details</h1>
            <div>
                <a href="<?php echo SITE_URL; ?>/views/admin/hods.php" class="btn btn-secondary me-2">
                    <i class="fas fa-arrow-left me-2"></i>Back to List
                </a>
                <a href="<?php echo SITE_URL; ?>/views/admin/hods.php?action=edit&id=<?php echo $hod['id']; ?>" class="btn btn-primary">
                    <i class="fas fa-edit me-2"></i>Edit HOD
                </a>
            </div>
        </div>
        
        <div class="row">
            <div class="col-lg-6">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">HOD Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <h6 class="fw-bold">Name:</h6>
                            <p><?php echo htmlspecialchars($hod['full_name']); ?></p>
                        </div>
                        
                        <div class="mb-3">
                            <h6 class="fw-bold">Username:</h6>
                            <p><?php echo htmlspecialchars($hod['username']); ?></p>
                        </div>
                        
                        <div class="mb-3">
                            <h6 class="fw-bold">Email:</h6>
                            <p><?php echo htmlspecialchars($hod['email']); ?></p>
                        </div>
                        
                        <div class="mb-3">
                            <h6 class="fw-bold">Department:</h6>
                            <p><?php echo htmlspecialchars($hod['department_name']); ?></p>
                        </div>
                        
                        <div class="mb-3">
                            <h6 class="fw-bold">Created At:</h6>
                            <p><?php echo formatDate($hod['created_at']); ?></p>
                        </div>
                        
                        <div class="mb-3">
                            <h6 class="fw-bold">Last Updated:</h6>
                            <p><?php echo formatDate($hod['updated_at']); ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-6">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Department Statistics</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="card bg-primary text-white">
                                    <div class="card-body text-center">
                                        <h5>Students</h5>
                                        <h2><?php echo $studentCount; ?></h2>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <div class="card bg-success text-white">
                                    <div class="card-body text-center">
                                        <h5>Notices</h5>
                                        <h2><?php echo $noticeCount; ?></h2>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-3">
                            <a href="<?php echo SITE_URL; ?>/views/admin/departments.php?action=view&id=<?php echo $hod['department_id']; ?>" class="btn btn-primary">
                                <i class="fas fa-building me-2"></i>View Department
                            </a>
                            <a href="<?php echo SITE_URL; ?>/views/admin/students.php?department_id=<?php echo $hod['department_id']; ?>" class="btn btn-info">
                                <i class="fas fa-user-graduate me-2"></i>View Students
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Actions</h5>
                    </div>
                    <div class="card-body">
                        <form method="post" action="<?php echo SITE_URL; ?>/controllers/admin/user_controller.php" class="d-inline">
                            <input type="hidden" name="action" value="reset_password">
                            <input type="hidden" name="user_id" value="<?php echo $hod['id']; ?>">
                            <button type="submit" class="btn btn-warning" onclick="return confirm('Are you sure you want to reset the password for this HOD?')">
                                <i class="fas fa-key me-2"></i>Reset Password
                            </button>
                        </form>
                        
                        <form method="post" action="<?php echo SITE_URL; ?>/controllers/admin/user_controller.php" class="d-inline mt-2">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="user_id" value="<?php echo $hod['id']; ?>">
                            <button type="submit" class="btn btn-danger btn-delete" onclick="return confirm('Are you sure you want to delete this HOD? This action cannot be undone.')">
                                <i class="fas fa-trash me-2"></i>Delete HOD
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        
    <?php elseif ($action === 'add' || $action === 'edit'): ?>
        <!-- Add/Edit HOD Form -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mt-4"><?php echo $action === 'add' ? 'Add New HOD' : 'Edit HOD'; ?></h1>
            <a href="<?php echo SITE_URL; ?>/views/admin/hods.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to List
            </a>
        </div>
        
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-<?php echo $action === 'add' ? 'plus-circle' : 'edit'; ?> me-1"></i>
                <?php echo $action === 'add' ? 'Create New HOD' : 'Update HOD'; ?>
            </div>
            <div class="card-body">
                <form method="post" action="<?php echo SITE_URL; ?>/controllers/admin/user_controller.php" class="needs-validation" novalidate>
                    <input type="hidden" name="action" value="<?php echo $action === 'add' ? 'create' : 'update'; ?>">
                    <input type="hidden" name="role" value="hod">
                    <?php if ($action === 'edit'): ?>
                        <input type="hidden" name="user_id" value="<?php echo $hod['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="username" name="username" required
                               value="<?php echo $action === 'edit' ? htmlspecialchars($hod['username']) : ''; ?>">
                        <div class="invalid-feedback">
                            Please enter a username.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="full_name" name="full_name" required
                               value="<?php echo $action === 'edit' ? htmlspecialchars($hod['full_name']) : ''; ?>">
                        <div class="invalid-feedback">
                            Please enter the full name.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="email" name="email" required
                               value="<?php echo $action === 'edit' ? htmlspecialchars($hod['email']) : ''; ?>">
                        <div class="invalid-feedback">
                            Please enter a valid email address.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="department_id" class="form-label">Department <span class="text-danger">*</span></label>
                        <select class="form-select" id="department_id" name="department_id" required>
                            <option value="">Select Department</option>
                            <?php
                            // Get departments that don't have an HOD (for new HOD)
                            if ($action === 'add') {
                                $sql = "
                                    SELECT d.id, d.name
                                    FROM departments d
                                    LEFT JOIN users u ON d.id = u.department_id AND u.role = 'hod'
                                    WHERE u.id IS NULL OR d.id = ?
                                    ORDER BY d.name
                                ";
                                $stmt = $conn->prepare($sql);
                                $stmt->bind_param("i", $departmentId);
                                $stmt->execute();
                                $departments = $stmt->get_result();
                            } else {
                                // For editing, show all departments
                                $departments = $conn->query("SELECT id, name FROM departments ORDER BY name");
                            }
                            
                            while ($dept = $departments->fetch_assoc()) {
                                $selected = '';
                                if ($action === 'edit' && $hod['department_id'] == $dept['id']) {
                                    $selected = 'selected';
                                } elseif ($action === 'add' && $departmentId == $dept['id']) {
                                    $selected = 'selected';
                                }
                                echo '<option value="' . $dept['id'] . '" ' . $selected . '>' . htmlspecialchars($dept['name']) . '</option>';
                            }
                            ?>
                        </select>
                        <div class="invalid-feedback">
                            Please select a department.
                        </div>
                        <?php if ($action === 'add'): ?>
                            <div class="form-text">
                                Only departments without an assigned HOD are shown.
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($action === 'add'): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            The default password will be "password123". The HOD should change it after first login.
                        </div>
                    <?php endif; ?>
                    
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i><?php echo $action === 'add' ? 'Create HOD' : 'Update HOD'; ?>
                        </button>
                        <a href="<?php echo SITE_URL; ?>/views/admin/hods.php" class="btn btn-secondary ms-2">Cancel</a>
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
