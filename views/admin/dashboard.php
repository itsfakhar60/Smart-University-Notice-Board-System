<?php
/**
 * Admin Dashboard
 * Main admin interface showing system overview
 */

// Include configuration and authentication
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/auth.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/functions.php';

// Require admin role
requireRole('admin');

// Get dashboard statistics
global $conn;

// Count total notices
$noticeQuery = $conn->query("SELECT COUNT(*) as total FROM notices");
$noticeCount = $noticeQuery->fetch_assoc()['total'];

// Count total departments
$deptQuery = $conn->query("SELECT COUNT(*) as total FROM departments");
$deptCount = $deptQuery->fetch_assoc()['total'];

// Count users by role
$userQuery = $conn->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
$userCounts = [];
while ($row = $userQuery->fetch_assoc()) {
    $userCounts[$row['role']] = $row['count'];
}

// Get recent notices
$recentNoticesQuery = $conn->query("
    SELECT n.*, u.full_name, d.name as department_name 
    FROM notices n
    LEFT JOIN users u ON n.created_by = u.id
    LEFT JOIN departments d ON n.department_id = d.id
    ORDER BY n.created_at DESC
    LIMIT 5
");
$recentNotices = [];
while ($row = $recentNoticesQuery->fetch_assoc()) {
    $recentNotices[] = $row;
}

// Get recent audit logs
$recentLogsQuery = $conn->query("
    SELECT l.*, u.full_name 
    FROM audit_logs l
    LEFT JOIN users u ON l.user_id = u.id
    ORDER BY l.created_at DESC
    LIMIT 10
");
$recentLogs = [];
while ($row = $recentLogsQuery->fetch_assoc()) {
    $recentLogs[] = $row;
}

// Include header
include $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/header.php';
?>

<div class="container-fluid px-4">
    <h1 class="mt-4">Admin Dashboard</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item active">Dashboard</li>
    </ol>
    
    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-xl-3 col-md-6">
            <div class="card bg-primary text-white mb-4 dashboard-card">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h5 class="card-title">Total Notices</h5>
                            <h2 class="mb-0"><?php echo $noticeCount; ?></h2>
                        </div>
                        <div class="card-icon">
                            <i class="fas fa-bullhorn"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <a class="small text-white stretched-link" href="<?php echo SITE_URL; ?>/views/admin/notices.php">View Details</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card bg-success text-white mb-4 dashboard-card">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h5 class="card-title">Departments</h5>
                            <h2 class="mb-0"><?php echo $deptCount; ?></h2>
                        </div>
                        <div class="card-icon">
                            <i class="fas fa-building"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <a class="small text-white stretched-link" href="<?php echo SITE_URL; ?>/views/admin/departments.php">View Details</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card bg-warning text-white mb-4 dashboard-card">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h5 class="card-title">HOD Users</h5>
                            <h2 class="mb-0"><?php echo isset($userCounts['hod']) ? $userCounts['hod'] : 0; ?></h2>
                        </div>
                        <div class="card-icon">
                            <i class="fas fa-user-tie"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <a class="small text-white stretched-link" href="<?php echo SITE_URL; ?>/views/admin/hods.php">View Details</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card bg-info text-white mb-4 dashboard-card">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h5 class="card-title">Student Users</h5>
                            <h2 class="mb-0"><?php echo isset($userCounts['student']) ? $userCounts['student'] : 0; ?></h2>
                        </div>
                        <div class="card-icon">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <a class="small text-white stretched-link" href="<?php echo SITE_URL; ?>/views/admin/students.php">View Details</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Notices and Audit Logs -->
    <div class="row">
        <!-- Recent Notices -->
        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-bullhorn me-1"></i>
                    Recent Notices
                </div>
                <div class="card-body">
                    <?php if (count($recentNotices) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Type</th>
                                        <th>Department</th>
                                        <th>Posted By</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentNotices as $notice): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($notice['title']); ?></td>
                                            <td>
                                                <?php if ($notice['type'] === 'global'): ?>
                                                    <span class="badge bg-primary">All Department</span>
                                                <?php else: ?>
                                                    <span class="badge bg-success">Department</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php 
                                                if ($notice['type'] === 'global') {
                                                    echo 'All Departments';
                                                } else {
                                                    echo htmlspecialchars($notice['department_name']);
                                                }
                                                ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($notice['full_name']); ?></td>
                                            <td><?php echo formatDate($notice['created_at']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-center">No notices found.</p>
                    <?php endif; ?>
                </div>
                <div class="card-footer">
                    <a href="<?php echo SITE_URL; ?>/views/admin/notices.php" class="btn btn-primary btn-sm">View All Notices</a>
                </div>
            </div>
        </div>
        
        <!-- Recent Audit Logs -->
        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-history me-1"></i>
                    Recent Activity Logs
                </div>
                <div class="card-body">
                    <?php if (count($recentLogs) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Action</th>
                                        <th>Date/Time</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentLogs as $log): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($log['full_name']); ?></td>
                                            <td><?php echo htmlspecialchars($log['action']); ?></td>
                                            <td><?php echo formatDate($log['created_at']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-center">No activity logs found.</p>
                    <?php endif; ?>
                </div>
                <div class="card-footer">
                    <a href="<?php echo SITE_URL; ?>/views/admin/audit_logs.php" class="btn btn-primary btn-sm">View All Logs</a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Department Statistics -->
    <div class="row">
        <div class="col-12">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-chart-bar me-1"></i>
                    Department Statistics
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-8">
                            <canvas id="departmentChart" width="100%" height="50"></canvas>
                        </div>
                        <div class="col-lg-4">
                            <h4 class="mb-3">Notice Distribution</h4>
                            <?php
                            // Get notice counts by department
                            $deptNoticesQuery = $conn->query("
                                SELECT d.id, d.name, COUNT(n.id) as count 
                                FROM departments d
                                LEFT JOIN notices n ON d.id = n.department_id
                                GROUP BY d.id, d.name
                                ORDER BY count DESC
                            ");
                            $deptNotices = [];
                            while ($row = $deptNoticesQuery->fetch_assoc()) {
                                $deptNotices[] = $row;
                            }
                            
                            // Get count of global notices
                            $globalCountQuery = $conn->query("SELECT COUNT(*) as count FROM notices WHERE type = 'global'");
                            $globalCount = $globalCountQuery->fetch_assoc()['count'];
                            ?>
                            <div class="list-group">
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    All Department Notices
                                    <span class="badge bg-primary rounded-pill"><?php echo $globalCount; ?></span>
                                </div>
                                <?php foreach ($deptNotices as $dept): ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-center">
                                        <?php echo htmlspecialchars($dept['name']); ?>
                                        <span class="badge bg-success rounded-pill"><?php echo $dept['count']; ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Department Chart
    var ctx = document.getElementById('departmentChart').getContext('2d');
    var departmentChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: [
                <?php 
                foreach ($deptNotices as $dept) {
                    echo "'" . addslashes($dept['name']) . "', ";
                }
                echo "'All Department'";
                ?>
            ],
            datasets: [{
                label: 'Number of Notices',
                data: [
                    <?php 
                    foreach ($deptNotices as $dept) {
                        echo $dept['count'] . ", ";
                    }
                    echo $globalCount;
                    ?>
                ],
                backgroundColor: [
                    'rgba(75, 192, 192, 0.2)',
                    'rgba(54, 162, 235, 0.2)',
                    'rgba(255, 206, 86, 0.2)',
                    'rgba(255, 99, 132, 0.2)',
                    'rgba(153, 102, 255, 0.2)',
                    'rgba(255, 159, 64, 0.2)'
                ],
                borderColor: [
                    'rgba(75, 192, 192, 1)',
                    'rgba(54, 162, 235, 1)',
                    'rgba(255, 206, 86, 1)',
                    'rgba(255, 99, 132, 1)',
                    'rgba(153, 102, 255, 1)',
                    'rgba(255, 159, 64, 1)'
                ],
                borderWidth: 1
            }]
        },
        options: {
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });
});
</script>

<?php
// Include footer
include $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/footer.php';
?>
