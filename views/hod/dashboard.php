<?php
/**
 * HOD Dashboard
 * Main HOD interface showing department overview
 */

// Include configuration and authentication
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/auth.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/functions.php';

// Require HOD role
requireRole('hod');

// Get dashboard statistics
global $conn;
$departmentId = $_SESSION['department_id'];

// Get department info
$deptQuery = $conn->prepare("SELECT * FROM departments WHERE id = ?");
$deptQuery->bind_param("i", $departmentId);
$deptQuery->execute();
$department = $deptQuery->get_result()->fetch_assoc();

// Count department notices
$noticeQuery = $conn->prepare("SELECT COUNT(*) as total FROM notices WHERE department_id = ?");
$noticeQuery->bind_param("i", $departmentId);
$noticeQuery->execute();
$noticeCount = $noticeQuery->get_result()->fetch_assoc()['total'];

// Count global notices
$globalQuery = $conn->query("SELECT COUNT(*) as total FROM notices WHERE type = 'global'");
$globalCount = $globalQuery->fetch_assoc()['total'];

// Count students in department
$studentQuery = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE department_id = ? AND role = 'student'");
$studentQuery->bind_param("i", $departmentId);
$studentQuery->execute();
$studentCount = $studentQuery->get_result()->fetch_assoc()['total'];

// Get recent department notices
$recentNoticesQuery = $conn->prepare("
    SELECT n.*, u.full_name 
    FROM notices n
    LEFT JOIN users u ON n.created_by = u.id
    WHERE n.department_id = ?
    ORDER BY n.created_at DESC
    LIMIT 5
");
$recentNoticesQuery->bind_param("i", $departmentId);
$recentNoticesQuery->execute();
$recentNoticesResult = $recentNoticesQuery->get_result();
$recentNotices = [];
while ($row = $recentNoticesResult->fetch_assoc()) {
    $recentNotices[] = $row;
}

// Get recent global notices
$recentAllDeptQuery = $conn->query("
    SELECT n.*, u.full_name 
    FROM notices n
    LEFT JOIN users u ON n.created_by = u.id
    WHERE n.type = 'global'
    ORDER BY n.created_at DESC
    LIMIT 5
");
$recentAllDeptNotices = [];
while ($row = $recentAllDeptQuery->fetch_assoc()) {
    $recentAllDeptNotices[] = $row;
}

// Include header
include $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/header.php';
?>

<div class="container-fluid px-4">
    <h1 class="mt-4">HOD Dashboard</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item active">Dashboard</li>
    </ol>
    
    <div class="alert alert-info">
        <h5><i class="fas fa-building me-2"></i>Department: <?php echo htmlspecialchars($department['name']); ?></h5>
        <p class="mb-0"><?php echo htmlspecialchars($department['description']); ?></p>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-xl-4 col-md-6">
            <div class="card bg-primary text-white mb-4 dashboard-card">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h5 class="card-title">Department Notices</h5>
                            <h2 class="mb-0"><?php echo $noticeCount; ?></h2>
                        </div>
                        <div class="card-icon">
                            <i class="fas fa-bullhorn"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <a class="small text-white stretched-link" href="<?php echo SITE_URL; ?>/views/hod/notices.php">View Details</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-6">
            <div class="card bg-success text-white mb-4 dashboard-card">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h5 class="card-title">All Department Notices</h5>
                            <h2 class="mb-0"><?php echo $globalCount; ?></h2>
                        </div>
                        <div class="card-icon">
                            <i class="fas fa-globe"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <a class="small text-white stretched-link" href="<?php echo SITE_URL; ?>/views/hod/notices.php?type=global">View Details</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-4 col-md-6">
            <div class="card bg-info text-white mb-4 dashboard-card">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h5 class="card-title">Department Students</h5>
                            <h2 class="mb-0"><?php echo $studentCount; ?></h2>
                        </div>
                        <div class="card-icon">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <a class="small text-white stretched-link" href="<?php echo SITE_URL; ?>/views/hod/students.php">View Details</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Action Buttons -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-around">
                        <a href="<?php echo SITE_URL; ?>/views/hod/notices.php?action=add" class="btn btn-primary">
                            <i class="fas fa-plus-circle me-2"></i>Post New Notice
                        </a>
                        <a href="<?php echo SITE_URL; ?>/views/hod/students.php?action=add" class="btn btn-success">
                            <i class="fas fa-user-plus me-2"></i>Add New Student
                        </a>
                        <a href="<?php echo SITE_URL; ?>/views/hod/profile.php" class="btn btn-info">
                            <i class="fas fa-user-cog me-2"></i>Manage Profile
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Notices -->
    <div class="row">
        <!-- Department Notices -->
        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-bullhorn me-1"></i>
                    Recent Department Notices
                </div>
                <div class="card-body">
                    <?php if (count($recentNotices) > 0): ?>
                        <div class="list-group">
                            <?php foreach ($recentNotices as $notice): ?>
                                <a href="<?php echo SITE_URL; ?>/views/hod/notices.php?action=view&id=<?php echo $notice['id']; ?>" class="list-group-item list-group-item-action">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h5 class="mb-1"><?php echo htmlspecialchars($notice['title']); ?></h5>
                                        <small><?php echo formatDate($notice['created_at']); ?></small>
                                    </div>
                                    <p class="mb-1"><?php echo substr(htmlspecialchars($notice['description']), 0, 100) . '...'; ?></p>
                                    <small>Posted by: <?php echo htmlspecialchars($notice['full_name']); ?></small>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-center">No department notices found.</p>
                    <?php endif; ?>
                </div>
                <div class="card-footer">
                    <a href="<?php echo SITE_URL; ?>/views/hod/notices.php" class="btn btn-primary btn-sm">View All Department Notices</a>
                </div>
            </div>
        </div>
        
        <!-- All Department Notices -->
        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-globe me-1"></i>
                    Recent All Department Notices
                </div>
                <div class="card-body">
                    <?php if (count($recentAllDeptNotices) > 0): ?>
                        <div class="list-group">
                            <?php foreach ($recentAllDeptNotices as $notice): ?>
                                <a href="<?php echo SITE_URL; ?>/views/hod/notices.php?action=view&id=<?php echo $notice['id']; ?>" class="list-group-item list-group-item-action">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h5 class="mb-1"><?php echo htmlspecialchars($notice['title']); ?></h5>
                                        <small><?php echo formatDate($notice['created_at']); ?></small>
                                    </div>
                                    <p class="mb-1"><?php echo substr(htmlspecialchars($notice['description']), 0, 100) . '...'; ?></p>
                                    <small>Posted by: <?php echo htmlspecialchars($notice['full_name']); ?></small>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-center">No global notices found.</p>
                    <?php endif; ?>
                </div>
                <div class="card-footer">
                    <a href="<?php echo SITE_URL; ?>/views/hod/notices.php?type=global" class="btn btn-primary btn-sm">View All Department Notices</a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Student List Preview -->
    <div class="row">
        <div class="col-12">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-user-graduate me-1"></i>
                    Department Students
                </div>
                <div class="card-body">
                    <?php
                    // Get students in department
                    $studentsQuery = $conn->prepare("
                        SELECT id, username, full_name, email 
                        FROM users 
                        WHERE department_id = ? AND role = 'student'
                        ORDER BY full_name
                        LIMIT 10
                    ");
                    $studentsQuery->bind_param("i", $departmentId);
                    $studentsQuery->execute();
                    $studentsResult = $studentsQuery->get_result();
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
                                                <a href="<?php echo SITE_URL; ?>/views/hod/students.php?action=edit&id=<?php echo $student['id']; ?>" class="btn btn-sm btn-primary">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="<?php echo SITE_URL; ?>/views/hod/students.php?action=delete&id=<?php echo $student['id']; ?>" class="btn btn-sm btn-danger btn-delete">
                                                    <i class="fas fa-trash"></i>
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
                <div class="card-footer">
                    <a href="<?php echo SITE_URL; ?>/views/hod/students.php" class="btn btn-primary btn-sm">View All Students</a>
                    <a href="<?php echo SITE_URL; ?>/views/hod/students.php?action=add" class="btn btn-success btn-sm">Add New Student</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer
include $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/footer.php';
?>
