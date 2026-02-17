<?php
/**
 * Admin Departments View
 * Displays and manages departments
 */

// Include configuration and authentication
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/auth.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/functions.php';

// Require admin role
requireRole('admin');

// Get action from query string
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$departmentId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Database connection
global $conn;

// Handle view, add, edit actions
if (($action === 'edit' || $action === 'view') && $departmentId > 0) {
    // Get department details
    $stmt = $conn->prepare("SELECT * FROM departments WHERE id = ?");
    $stmt->bind_param("i", $departmentId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        setMessage('Department not found', 'danger');
        header('Location: ' . SITE_URL . '/views/admin/departments.php');
        exit;
    }
    
    $department = $result->fetch_assoc();
    
    if ($action === 'view') {
        // Get HOD for this department
        $stmt = $conn->prepare("
            SELECT id, username, full_name, email 
            FROM users 
            WHERE department_id = ? AND role = 'hod'
        ");
        $stmt->bind_param("i", $departmentId);
        $stmt->execute();
        $hodResult = $stmt->get_result();
        $hod = $hodResult->num_rows > 0 ? $hodResult->fetch_assoc() : null;
        
        // Get student count for this department
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count 
            FROM users 
            WHERE department_id = ? AND role = 'student'
        ");
        $stmt->bind_param("i", $departmentId);
        $stmt->execute();
        $studentCountResult = $stmt->get_result();
        $studentCount = $studentCountResult->fetch_assoc()['count'];
        
        // Get notice count for this department
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count 
            FROM notices 
            WHERE department_id = ?
        ");
        $stmt->bind_param("i", $departmentId);
        $stmt->execute();
        $noticeCountResult = $stmt->get_result();
        $noticeCount = $noticeCountResult->fetch_assoc()['count'];
    }
}

// Include header
include $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/header.php';
?>

<div class="container-fluid px-4">
    <?php if ($action === 'list'): ?>
        <!-- Department List View -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mt-4">Manage Departments</h1>
            <a href="<?php echo SITE_URL; ?>/views/admin/departments.php?action=add" class="btn btn-primary">
                <i class="fas fa-plus-circle me-2"></i>Add New Department
            </a>
        </div>
        
        <!-- Departments Table -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-table me-1"></i>
                All Departments
            </div>
            <div class="card-body">
                <?php
                // Get all departments
                $result = $conn->query("SELECT * FROM departments ORDER BY name");
                ?>
                
                <?php if ($result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Description</th>
                                    <th>Created At</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($department = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $department['id']; ?></td>
                                        <td><?php echo htmlspecialchars($department['name']); ?></td>
                                        <td><?php echo htmlspecialchars($department['description']); ?></td>
                                        <td><?php echo formatDate($department['created_at']); ?></td>
                                        <td>
                                            <a href="<?php echo SITE_URL; ?>/views/admin/departments.php?action=view&id=<?php echo $department['id']; ?>" class="btn btn-sm btn-info" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="<?php echo SITE_URL; ?>/views/admin/departments.php?action=edit&id=<?php echo $department['id']; ?>" class="btn btn-sm btn-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form method="post" action="<?php echo SITE_URL; ?>/controllers/admin/department_controller.php" class="d-inline">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="department_id" value="<?php echo $department['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger btn-delete" title="Delete" onclick="return confirm('Are you sure you want to delete this department? This action cannot be undone.')">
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
                    <p class="text-center">No departments found.</p>
                <?php endif; ?>
            </div>
        </div>
        
    <?php elseif ($action === 'view'): ?>
        <!-- View Department Details -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mt-4">Department Details</h1>
            <div>
                <a href="<?php echo SITE_URL; ?>/views/admin/departments.php" class="btn btn-secondary me-2">
                    <i class="fas fa-arrow-left me-2"></i>Back to List
                </a>
                <a href="<?php echo SITE_URL; ?>/views/admin/departments.php?action=edit&id=<?php echo $department['id']; ?>" class="btn btn-primary">
                    <i class="fas fa-edit me-2"></i>Edit Department
                </a>
            </div>
        </div>
        
        <div class="row">
            <div class="col-lg-6">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Department Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <h6 class="fw-bold">Name:</h6>
                            <p><?php echo htmlspecialchars($department['name']); ?></p>
                        </div>
                        
                        <div class="mb-3">
                            <h6 class="fw-bold">Description:</h6>
                            <p><?php echo htmlspecialchars($department['description']); ?></p>
                        </div>
                        
                        <div class="mb-3">
                            <h6 class="fw-bold">Created At:</h6>
                            <p><?php echo formatDate($department['created_at']); ?></p>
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
                            <h6 class="fw-bold">Head of Department:</h6>
                            <?php if ($hod): ?>
                                <div class="card">
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo htmlspecialchars($hod['full_name']); ?></h5>
                                        <p class="card-text">
                                            <strong>Username:</strong> <?php echo htmlspecialchars($hod['username']); ?><br>
                                            <strong>Email:</strong> <?php echo htmlspecialchars($hod['email']); ?>
                                        </p>
                                        <a href="<?php echo SITE_URL; ?>/views/admin/hods.php?action=edit&id=<?php echo $hod['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-edit me-2"></i>Edit HOD
                                        </a>
                                    </div>
                                </div>
                            <?php else: ?>
                                <p>No HOD assigned to this department.</p>
                                <a href="<?php echo SITE_URL; ?>/views/admin/hods.php?action=add&department_id=<?php echo $department['id']; ?>" class="btn btn-sm btn-success">
                                    <i class="fas fa-user-plus me-2"></i>Assign HOD
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Department Students -->
        <div class="card mb-4">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Students in Department</h5>
                    <a href="<?php echo SITE_URL; ?>/views/admin/students.php?department_id=<?php echo $department['id']; ?>" class="btn btn-sm btn-primary">
                        <i class="fas fa-users me-2"></i>View All Students
                    </a>
                </div>
            </div>
            <div class="card-body">
                <?php
                // Get students in department
                $stmt = $conn->prepare("
                    SELECT id, username, full_name, email 
                    FROM users 
                    WHERE department_id = ? AND role = 'student'
                    ORDER BY full_name
                    LIMIT 10
                ");
                $stmt->bind_param("i", $departmentId);
                $stmt->execute();
                $studentsResult = $stmt->get_result();
                ?>
                
                <?php if ($studentsResult->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($student = $studentsResult->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $student['id']; ?></td>
                                        <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($student['username']); ?></td>
                                        <td><?php echo htmlspecialchars($student['email']); ?></td>
                                        <td>
                                            <a href="<?php echo SITE_URL; ?>/views/admin/students.php?action=edit&id=<?php echo $student['id']; ?>" class="btn btn-sm btn-primary">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-center">No students found in this department.</p>
                <?php endif; ?>
            </div>
        </div>
        
    <?php elseif ($action === 'add' || $action === 'edit'): ?>
        <!-- Add/Edit Department Form -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="mt-4"><?php echo $action === 'add' ? 'Add New Department' : 'Edit Department'; ?></h1>
            <a href="<?php echo SITE_URL; ?>/views/admin/departments.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to List
            </a>
        </div>
        
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-<?php echo $action === 'add' ? 'plus-circle' : 'edit'; ?> me-1"></i>
                <?php echo $action === 'add' ? 'Create New Department' : 'Update Department'; ?>
            </div>
            <div class="card-body">
                <form method="post" action="<?php echo SITE_URL; ?>/controllers/admin/department_controller.php" class="needs-validation" novalidate>
                    <input type="hidden" name="action" value="<?php echo $action === 'add' ? 'create' : 'update'; ?>">
                    <?php if ($action === 'edit'): ?>
                        <input type="hidden" name="department_id" value="<?php echo $department['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="name" class="form-label">Department Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" required
                               value="<?php echo $action === 'edit' ? htmlspecialchars($department['name']) : ''; ?>">
                        <div class="invalid-feedback">
                            Please enter a department name.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="4"><?php echo $action === 'edit' ? htmlspecialchars($department['description']) : ''; ?></textarea>
                    </div>
                    
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i><?php echo $action === 'add' ? 'Create Department' : 'Update Department'; ?>
                        </button>
                        <a href="<?php echo SITE_URL; ?>/views/admin/departments.php" class="btn btn-secondary ms-2">Cancel</a>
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
