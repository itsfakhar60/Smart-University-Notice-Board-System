<?php
/**
 * Admin Audit Logs View
 * Displays system audit logs for tracking user actions
 */

// Include configuration and authentication
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/auth.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/functions.php';

// Require admin role
requireRole('admin');

// Get audit logs with pagination
global $conn;

// Set up pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$recordsPerPage = 20;
$offset = ($page - 1) * $recordsPerPage;

// Handle search and filters
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$startDate = isset($_GET['start_date']) ? sanitize($_GET['start_date']) : '';
$endDate = isset($_GET['end_date']) ? sanitize($_GET['end_date']) : '';

// Build query
$sql = "SELECT al.*, u.username, u.full_name, u.role 
        FROM audit_logs al 
        LEFT JOIN users u ON al.user_id = u.id 
        WHERE 1=1";

$countSql = "SELECT COUNT(*) as total FROM audit_logs al LEFT JOIN users u ON al.user_id = u.id WHERE 1=1";

$params = [];
$types = "";

if (!empty($search)) {
    $sql .= " AND (al.action LIKE ? OR al.details LIKE ? OR u.username LIKE ? OR u.full_name LIKE ?)";
    $countSql .= " AND (al.action LIKE ? OR al.details LIKE ? OR u.username LIKE ? OR u.full_name LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= "ssss";
}

if ($userId > 0) {
    $sql .= " AND al.user_id = ?";
    $countSql .= " AND al.user_id = ?";
    $params[] = $userId;
    $types .= "i";
}

if (!empty($startDate)) {
    $sql .= " AND DATE(al.created_at) >= ?";
    $countSql .= " AND DATE(al.created_at) >= ?";
    $params[] = $startDate;
    $types .= "s";
}

if (!empty($endDate)) {
    $sql .= " AND DATE(al.created_at) <= ?";
    $countSql .= " AND DATE(al.created_at) <= ?";
    $params[] = $endDate;
    $types .= "s";
}

$sql .= " ORDER BY al.created_at DESC LIMIT ?, ?";
$params[] = $offset;
$params[] = $recordsPerPage;
$types .= "ii";

// Get total records for pagination
$countStmt = $conn->prepare($countSql);
if (!empty($params)) {
    // Remove the last two parameters (offset and limit) for the count query
    $countParams = array_slice($params, 0, -2);
    $countTypes = substr($types, 0, -2);
    
    if (!empty($countParams)) {
        $countStmt->bind_param($countTypes, ...$countParams);
    }
}
$countStmt->execute();
$totalRecords = $countStmt->get_result()->fetch_assoc()['total'];
$totalPages = ceil($totalRecords / $recordsPerPage);

// Get logs for current page
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$logs = [];

while ($row = $result->fetch_assoc()) {
    $logs[] = $row;
}

// Get all users for filter
$usersResult = $conn->query("SELECT id, username, full_name, role FROM users ORDER BY role, full_name");
$users = [];
while ($row = $usersResult->fetch_assoc()) {
    $users[] = $row;
}

// Include header
include $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/header.php';
?>

<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mt-4">Audit Logs</h1>
        <div>
            <a href="<?php echo SITE_URL; ?>/views/admin/dashboard.php" class="btn btn-secondary me-2">
                <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
            </a>
            <button type="button" class="btn btn-primary" onclick="exportLogs()">
                <i class="fas fa-download me-2"></i>Export Logs
            </button>
        </div>
    </div>
    
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-history me-1"></i>
            System Activity Logs
        </div>
        <div class="card-body">
            <!-- Search and Filters -->
            <div class="row mb-4">
                <div class="col-md-12">
                    <form method="get" class="row g-3">
                        <div class="col-md-3">
                            <div class="input-group">
                                <input type="text" class="form-control" placeholder="Search logs..." name="search" value="<?php echo htmlspecialchars($search); ?>">
                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <select class="form-select" name="user_id" onchange="this.form.submit()">
                                <option value="0">All Users</option>
                                <?php foreach ($users as $user): ?>
                                    <option value="<?php echo $user['id']; ?>" <?php echo $userId == $user['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($user['full_name']); ?> (<?php echo $user['role']; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <input type="date" class="form-control" name="start_date" placeholder="Start Date" value="<?php echo $startDate; ?>">
                        </div>
                        <div class="col-md-2">
                            <input type="date" class="form-control" name="end_date" placeholder="End Date" value="<?php echo $endDate; ?>">
                        </div>
                        <div class="col-md-3">
                            <div class="d-flex">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-filter me-1"></i> Apply Filters
                                </button>
                                <a href="<?php echo SITE_URL; ?>/views/admin/audit_logs.php" class="btn btn-secondary">
                                    <i class="fas fa-redo me-1"></i> Reset
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Logs Table -->
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover">
                    <thead class="table-white">
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Details</th>
                            <th>Timestamp</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($logs) > 0): ?>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td><?php echo $log['id']; ?></td>
                                    <td>
                                        <?php if ($log['user_id']): ?>
                                            <span class="fw-bold"><?php echo htmlspecialchars($log['full_name']); ?></span><br>
                                            <small>
                                                <?php echo htmlspecialchars($log['username']); ?>
                                                <?php if ($log['role'] === 'admin'): ?>
                                                    <span class="badge bg-danger">Admin</span>
                                                <?php elseif ($log['role'] === 'hod'): ?>
                                                    <span class="badge bg-success">HOD</span>
                                                <?php elseif ($log['role'] === 'student'): ?>
                                                    <span class="badge bg-info">Student</span>
                                                <?php endif; ?>
                                            </small>
                                        <?php else: ?>
                                            <span class="text-muted">System</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($log['action']); ?></td>
                                    <td><?php echo htmlspecialchars($log['details'] ?? 'N/A'); ?></td>
                                    <td><?php echo formatDate($log['created_at']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center">No logs found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <nav aria-label="Page navigation">
                    <ul class="pagination justify-content-center mt-4">
                        <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="<?php echo SITE_URL; ?>/views/admin/audit_logs.php?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>&user_id=<?php echo $userId; ?>&start_date=<?php echo urlencode($startDate); ?>&end_date=<?php echo urlencode($endDate); ?>">
                                Previous
                            </a>
                        </li>
                        
                        <?php
                        $startPage = max(1, $page - 2);
                        $endPage = min($totalPages, $page + 2);
                        
                        if ($startPage > 1) {
                            echo '<li class="page-item"><a class="page-link" href="' . SITE_URL . '/views/admin/audit_logs.php?page=1&search=' . urlencode($search) . '&user_id=' . $userId . '&start_date=' . urlencode($startDate) . '&end_date=' . urlencode($endDate) . '">1</a></li>';
                            if ($startPage > 2) {
                                echo '<li class="page-item disabled"><a class="page-link" href="#">...</a></li>';
                            }
                        }
                        
                        for ($i = $startPage; $i <= $endPage; $i++) {
                            echo '<li class="page-item ' . (($i == $page) ? 'active' : '') . '">
                                <a class="page-link" href="' . SITE_URL . '/views/admin/audit_logs.php?page=' . $i . '&search=' . urlencode($search) . '&user_id=' . $userId . '&start_date=' . urlencode($startDate) . '&end_date=' . urlencode($endDate) . '">' . $i . '</a>
                            </li>';
                        }
                        
                        if ($endPage < $totalPages) {
                            if ($endPage < $totalPages - 1) {
                                echo '<li class="page-item disabled"><a class="page-link" href="#">...</a></li>';
                            }
                            echo '<li class="page-item"><a class="page-link" href="' . SITE_URL . '/views/admin/audit_logs.php?page=' . $totalPages . '&search=' . urlencode($search) . '&user_id=' . $userId . '&start_date=' . urlencode($startDate) . '&end_date=' . urlencode($endDate) . '">' . $totalPages . '</a></li>';
                        }
                        ?>
                        
                        <li class="page-item <?php echo ($page >= $totalPages) ? 'disabled' : ''; ?>">
                            <a class="page-link" href="<?php echo SITE_URL; ?>/views/admin/audit_logs.php?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>&user_id=<?php echo $userId; ?>&start_date=<?php echo urlencode($startDate); ?>&end_date=<?php echo urlencode($endDate); ?>">
                                Next
                            </a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
            
            <div class="mt-3 text-center">
                <p class="text-muted">
                    Showing <?php echo count($logs); ?> of <?php echo $totalRecords; ?> logs
                    <?php if (!empty($search) || $userId > 0 || !empty($startDate) || !empty($endDate)): ?>
                        (filtered)
                    <?php endif; ?>
                </p>
            </div>
        </div>
    </div>
</div>

<script>
function exportLogs() {
    // Create export URL with current filters
    let exportUrl = '<?php echo SITE_URL; ?>/controllers/admin/export_logs.php?';
    
    // Add current filters to export URL
    const searchParam = '<?php echo urlencode($search); ?>';
    const userIdParam = '<?php echo $userId; ?>';
    const startDateParam = '<?php echo urlencode($startDate); ?>';
    const endDateParam = '<?php echo urlencode($endDate); ?>';
    
    if (searchParam) {
        exportUrl += 'search=' + searchParam + '&';
    }
    
    if (userIdParam > 0) {
        exportUrl += 'user_id=' + userIdParam + '&';
    }
    
    if (startDateParam) {
        exportUrl += 'start_date=' + startDateParam + '&';
    }
    
    if (endDateParam) {
        exportUrl += 'end_date=' + endDateParam + '&';
    }
    
    // Open export URL in new tab
    window.open(exportUrl, '_blank');
}
</script>

<?php
// Include footer
include $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/footer.php';
?>
