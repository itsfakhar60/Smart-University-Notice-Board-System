<?php
/**
 * HOD Students View
 * Displays and manages student users for HOD
 */

// Include configuration and authentication
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/auth.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/functions.php';

// Require HOD role
requireRole('hod');

// Get action from query string
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$departmentId = $_SESSION['department_id'];

// Database connection
global $conn;

// Get department information
$deptStmt = $conn->prepare("SELECT * FROM departments WHERE id = ?");
$deptStmt->bind_param("i", $departmentId);
$deptStmt->execute();
$department = $deptStmt->get_result()->fetch_assoc();

// Handle view, add, edit actions
if (($action === 'edit' || $action === 'view') && $userId > 0) {
    // Get student details
    $stmt = $conn->prepare("
        SELECT u.*, d.name as department_name 
        FROM users u
        LEFT JOIN departments d ON u.department_id = d.id
        WHERE u.id = ? AND u.role = 'student' AND u.department_id = ?
    ");
    $stmt->bind_param("ii", $userId, $departmentId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        setMessage('Student not found or you do not have permission to view this student', 'danger');
        header('Location: ' . SITE_URL . '/views/hod/students.php');
        exit;
    }
    
    $student = $result->fetch_assoc();
}

// Include header
include $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/header.php';
?>

<div class="container-fluid px-4">
    <?php if ($action === 'list'): ?>
        <!-- Student List View -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
            <h1 class="mt-4">Manage Department Students</h1>
            <a href="<?php echo SITE_URL; ?>/views/hod/students.php?action=add" class="btn btn-primary mt-3 mt-md-0">
                <i class="fas fa-plus-circle me-2"></i>Add New Student
            </a>
        </div>
        
        <!-- Department Info -->
        <?php
        $stmt = $conn->prepare("SELECT * FROM departments WHERE id = ?");
        $stmt->bind_param("i", $departmentId);
        $stmt->execute();
        $deptResult = $stmt->get_result();
        $department = $deptResult->fetch_assoc();
        ?>
        
        <div class="alert alert-info mb-4">
            <h5><i class="fas fa-building me-2"></i>Department: <?php echo htmlspecialchars($department['name']); ?></h5>
            <p class="mb-0"><?php echo htmlspecialchars($department['description']); ?></p>
        </div>
        
        <!-- Filter Options -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-filter me-1"></i>
                Search Students
            </div>
            <div class="card-body">
                <form method="get" action="<?php echo SITE_URL; ?>/views/hod/students.php" class="row g-3">
                    <input type="hidden" name="action" value="list">
                    
                    <div class="col-md-8">
                        <label for="search" class="form-label">Search</label>
                        <input type="text" class="form-control" id="search" name="search" placeholder="Search by name, username, or email" 
                               value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                    </div>
                    
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search me-2"></i>Search
                        </button>
                    </div>
                    
                    <div class="col-md-2 d-flex align-items-end">
                        <a href="<?php echo SITE_URL; ?>/views/hod/students.php" class="btn btn-secondary w-100">
                            <i class="fas fa-redo me-2"></i>Reset
                        </a>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Students Table -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-table me-1"></i>
                Department Students
            </div>
            <div class="card-body">
                <?php
                // Build query based on filters
                $sql = "
                    SELECT u.* 
                    FROM users u
                    WHERE u.role = 'student' AND u.department_id = ?
                ";
                $params = [$departmentId];
                
                // Apply search filter
                if (isset($_GET['search']) && !empty($_GET['search'])) {
                    $search = '%' . $_GET['search'] . '%';
                    $sql .= " AND (u.full_name LIKE ? OR u.username LIKE ? OR u.email LIKE ?)";
                    $params[] = $search;
                    $params[] = $search;
                    $params[] = $search;
                }
                
                // Order by name
                $sql .= " ORDER BY u.full_name";
                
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
                        <?php while ($student = $result->fetch_assoc()): ?>
                            <div class="card mb-3 student-card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0"><?php echo htmlspecialchars($student['full_name']); ?></h5>
                                    <span class="badge bg-info">Department Student</span>
                                </div>
                                <div class="card-body">
                                    <div class="row mb-2">
                                        <div class="col-5 fw-bold">ID:</div>
                                        <div class="col-7"><?php echo $student['id']; ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-5 fw-bold">Username:</div>
                                        <div class="col-7"><?php echo htmlspecialchars($student['username']); ?></div>
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-5 fw-bold">Email:</div>
                                        <div class="col-7 text-break"><?php echo htmlspecialchars($student['email']); ?></div>
                                    </div>
                                    <div class="row mb-3">
                                        <div class="col-5 fw-bold">Created:</div>
                                        <div class="col-7"><?php echo formatDate($student['created_at']); ?></div>
                                    </div>
                                    <div class="d-flex flex-wrap justify-content-end">
                                        <a href="<?php echo SITE_URL; ?>/views/hod/students.php?action=view&id=<?php echo $student['id']; ?>" class="btn btn-sm btn-info me-2 mb-2" title="View">
                                            <i class="fas fa-eye me-1"></i> View
                                        </a>
                                        <a href="<?php echo SITE_URL; ?>/views/hod/students.php?action=edit&id=<?php echo $student['id']; ?>" class="btn btn-sm btn-primary me-2 mb-2" title="Edit">
                                            <i class="fas fa-edit me-1"></i> Edit
                                        </a>
                                        <form method="post" action="<?php echo SITE_URL; ?>/controllers/hod/student_controller.php" class="d-inline me-2 mb-2">
                                            <input type="hidden" name="action" value="reset_password">
                                            <input type="hidden" name="user_id" value="<?php echo $student['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-warning" title="Reset Password" onclick="return confirm('Are you sure you want to reset the password for this student?')">
                                                <i class="fas fa-key me-1"></i> Reset
                                            </button>
                                        </form>
                                        <form method="post" action="<?php echo SITE_URL; ?>/controllers/hod/student_controller.php" class="d-inline mb-2">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="user_id" value="<?php echo $student['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger btn-delete" title="Delete" onclick="return confirm('Are you sure you want to delete this student? This action cannot be undone.')">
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
                                    <th>Name</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Created At</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($student = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $student['id']; ?></td>
                                        <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($student['username']); ?></td>
                                        <td><?php echo htmlspecialchars($student['email']); ?></td>
                                        <td><?php echo formatDate($student['created_at']); ?></td>
                                        <td>
                                            <a href="<?php echo SITE_URL; ?>/views/hod/students.php?action=view&id=<?php echo $student['id']; ?>" class="btn btn-sm btn-info" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="<?php echo SITE_URL; ?>/views/hod/students.php?action=edit&id=<?php echo $student['id']; ?>" class="btn btn-sm btn-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form method="post" action="<?php echo SITE_URL; ?>/controllers/hod/student_controller.php" class="d-inline">
                                                <input type="hidden" name="action" value="reset_password">
                                                <input type="hidden" name="user_id" value="<?php echo $student['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-warning" title="Reset Password" onclick="return confirm('Are you sure you want to reset the password for this student?')">
                                                    <i class="fas fa-key"></i>
                                                </button>
                                            </form>
                                            <form method="post" action="<?php echo SITE_URL; ?>/controllers/hod/student_controller.php" class="d-inline">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="user_id" value="<?php echo $student['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger btn-delete" title="Delete" onclick="return confirm('Are you sure you want to delete this student? This action cannot be undone.')">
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
                    <p class="text-center">No students found in your department.</p>
                <?php endif; ?>
            </div>
        </div>
        
    <?php elseif ($action === 'view'): ?>
        <!-- View Student Details -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
            <h1 class="mt-4">Student Details</h1>
            <div class="mt-3 mt-md-0 d-flex flex-wrap">
                <a href="<?php echo SITE_URL; ?>/views/hod/students.php" class="btn btn-secondary me-2 mb-2 mb-md-0">
                    <i class="fas fa-arrow-left me-2"></i>Back to List
                </a>
                <a href="<?php echo SITE_URL; ?>/views/hod/students.php?action=edit&id=<?php echo $student['id']; ?>" class="btn btn-primary">
                    <i class="fas fa-edit me-2"></i>Edit Student
                </a>
            </div>
        </div>
        
        <div class="row">
            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Student Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <h6 class="fw-bold">Name:</h6>
                            <p><?php echo htmlspecialchars($student['full_name']); ?></p>
                        </div>
                        
                        <div class="mb-3">
                            <h6 class="fw-bold">Username:</h6>
                            <p><?php echo htmlspecialchars($student['username']); ?></p>
                        </div>
                        
                        <div class="mb-3">
                            <h6 class="fw-bold">Email:</h6>
                            <p><?php echo htmlspecialchars($student['email']); ?></p>
                        </div>
                        
                        <div class="mb-3">
                            <h6 class="fw-bold">Department:</h6>
                            <p><?php echo htmlspecialchars($student['department_name']); ?></p>
                        </div>
                        
                        <div class="mb-3">
                            <h6 class="fw-bold">Created At:</h6>
                            <p><?php echo formatDate($student['created_at']); ?></p>
                        </div>
                        
                        <div class="mb-3">
                            <h6 class="fw-bold">Last Updated:</h6>
                            <p><?php echo formatDate($student['updated_at']); ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Actions</h5>
                    </div>
                    <div class="card-body">
                        <form method="post" action="<?php echo SITE_URL; ?>/controllers/hod/student_controller.php" class="mb-3">
                            <input type="hidden" name="action" value="reset_password">
                            <input type="hidden" name="user_id" value="<?php echo $student['id']; ?>">
                            <button type="submit" class="btn btn-warning w-100" onclick="return confirm('Are you sure you want to reset the password for this student?')">
                                <i class="fas fa-key me-2"></i>Reset Password
                            </button>
                        </form>
                        
                        <form method="post" action="<?php echo SITE_URL; ?>/controllers/hod/student_controller.php">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="user_id" value="<?php echo $student['id']; ?>">
                            <button type="submit" class="btn btn-danger btn-delete w-100" onclick="return confirm('Are you sure you want to delete this student? This action cannot be undone.')">
                                <i class="fas fa-trash me-2"></i>Delete Student
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        
    <?php elseif ($action === 'add' || $action === 'edit'): ?>
        <!-- Add/Edit Student Form -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
            <h1 class="mt-4"><?php echo $action === 'add' ? 'Add New Student' : 'Edit Student'; ?></h1>
            <a href="<?php echo SITE_URL; ?>/views/hod/students.php" class="btn btn-secondary mt-3 mt-md-0">
                <i class="fas fa-arrow-left me-2"></i>Back to List
            </a>
        </div>
        
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-<?php echo $action === 'add' ? 'plus-circle' : 'edit'; ?> me-1"></i>
                <?php echo $action === 'add' ? 'Create New Student' : 'Update Student'; ?>
            </div>
            <div class="card-body">
                <form method="post" action="<?php echo SITE_URL; ?>/controllers/hod/student_controller.php" class="needs-validation" novalidate>
                    <input type="hidden" name="action" value="<?php echo $action === 'add' ? 'create' : 'update'; ?>">
                    <?php if ($action === 'edit'): ?>
                        <input type="hidden" name="user_id" value="<?php echo $student['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="username" name="username" required
                               value="<?php echo $action === 'edit' ? htmlspecialchars($student['username']) : ''; ?>">
                        <div class="invalid-feedback">
                            Please enter a username.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="full_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="full_name" name="full_name" required
                               value="<?php echo $action === 'edit' ? htmlspecialchars($student['full_name']) : ''; ?>">
                        <div class="invalid-feedback">
                            Please enter the full name.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="email" name="email" required
                               value="<?php echo $action === 'edit' ? htmlspecialchars($student['email']) : ''; ?>">
                        <div class="invalid-feedback">
                            Please enter a valid email address.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="department" class="form-label">Department</label>
                        <input type="text" class="form-control" id="department" value="<?php echo htmlspecialchars($department['name']); ?>" readonly>
                        <div class="form-text">
                            Students can only be added to your department.
                        </div>
                    </div>
                    
                    <?php if ($action === 'add'): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            The default password will be "password123". The student should change it after first login.
                        </div>
                    <?php endif; ?>
                    
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i><?php echo $action === 'add' ? 'Create Student' : 'Update Student'; ?>
                        </button>
                        <a href="<?php echo SITE_URL; ?>/views/hod/students.php" class="btn btn-secondary ms-2">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
/* Mobile responsiveness enhancements */
@media (max-width: 767.98px) {
    .student-card .card-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .student-card .card-header h5 {
        margin-bottom: 0.5rem;
    }
    
    .container-fluid {
        padding-left: 10px;
        padding-right: 10px;
    }
    
    .form-group {
        margin-bottom: 1rem;
    }
}
</style>

<?php
// Include footer
include $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/footer.php';
?>
