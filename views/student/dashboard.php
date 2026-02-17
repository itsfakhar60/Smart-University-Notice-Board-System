<?php
/**
 * Student Dashboard
 * Main student interface showing notices
 */

// Include configuration and authentication
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/auth.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/functions.php';

// Require student role
requireRole('student');

// Get dashboard statistics
global $conn;
$departmentId = $_SESSION['department_id'];

// Get department info
$deptQuery = $conn->prepare("SELECT * FROM departments WHERE id = ?");
$deptQuery->bind_param("i", $departmentId);
$deptQuery->execute();
$department = $deptQuery->get_result()->fetch_assoc();

// Count department notices
$noticeQuery = $conn->prepare("SELECT COUNT(*) as total FROM notices WHERE department_id = ? AND is_active = 1");
$noticeQuery->bind_param("i", $departmentId);
$noticeQuery->execute();
$deptNoticeCount = $noticeQuery->get_result()->fetch_assoc()['total'];

// Count all department notices
$allDeptQuery = $conn->query("SELECT COUNT(*) as total FROM notices WHERE type = 'global' AND is_active = 1");
$allDeptNoticeCount = $allDeptQuery->fetch_assoc()['total'];

// Get recent department notices
$recentDeptNoticesQuery = $conn->prepare("
    SELECT n.*, u.full_name as created_by_name 
    FROM notices n
    LEFT JOIN users u ON n.created_by = u.id
    WHERE n.department_id = ? 
    AND n.is_active = 1
    ORDER BY n.created_at DESC
    LIMIT 5
");
$recentDeptNoticesQuery->bind_param("i", $departmentId);
$recentDeptNoticesQuery->execute();
$recentDeptNoticesResult = $recentDeptNoticesQuery->get_result();
$recentDeptNotices = [];
while ($row = $recentDeptNoticesResult->fetch_assoc()) {
    $recentDeptNotices[] = $row;
}

// Get recent all department notices
$recentAllDeptQuery = $conn->query("
    SELECT n.*, d.name as department_name, u.full_name as created_by_name
    FROM notices n
    LEFT JOIN departments d ON n.department_id = d.id
    LEFT JOIN users u ON n.created_by = u.id
    WHERE n.type = 'global'
    AND n.is_active = 1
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
    <h1 class="mt-4">Student Dashboard</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item active">Dashboard</li>
    </ol>
    
    <div class="alert alert-info">
        <h5><i class="fas fa-building me-2"></i>Department: <?php echo htmlspecialchars($department['name']); ?></h5>
        <p class="mb-0"><?php echo htmlspecialchars($department['description']); ?></p>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-xl-6 col-md-6">
            <div class="card bg-primary text-white mb-4 dashboard-card">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h5 class="card-title">Department Notices</h5>
                            <h2 class="mb-0"><?php echo $deptNoticeCount; ?></h2>
                        </div>
                        <div class="card-icon">
                            <i class="fas fa-bullhorn"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <a class="small text-white stretched-link" href="<?php echo SITE_URL; ?>/views/student/notices.php?type=department">View Details</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-6 col-md-6">
            <div class="card bg-success text-white mb-4 dashboard-card">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h5 class="card-title">All Department Notices</h5>
                            <h2 class="mb-0"><?php echo $allDeptNoticeCount; ?></h2>
                        </div>
                        <div class="card-icon">
                            <i class="fas fa-globe"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between">
                    <a class="small text-white stretched-link" href="<?php echo SITE_URL; ?>/views/student/notices.php?type=global">View Details</a>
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
                        <a href="<?php echo SITE_URL; ?>/views/student/notices.php" class="btn btn-primary">
                            <i class="fas fa-bullhorn me-2"></i>View All Notices
                        </a>
                        <a href="<?php echo SITE_URL; ?>/views/student/profile.php" class="btn btn-info">
                            <i class="fas fa-user-cog me-2"></i>Manage Profile
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Search Box -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title mb-3"><i class="fas fa-search me-2"></i>Search Notices</h5>
                    <form action="<?php echo SITE_URL; ?>/views/student/notices.php" method="get">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <input type="text" class="form-control" name="search" placeholder="Search by title or content">
                            </div>
                            <div class="col-md-3">
                                <select class="form-select" name="type">
                                    <option value="">All Types</option>
                                    <option value="department">Department</option>
                                    <option value="global">All Department</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-primary w-100">Search</button>
                            </div>
                        </div>
                    </form>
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
                    <?php if (count($recentDeptNotices) > 0): ?>
                        <div class="list-group">
                            <?php foreach ($recentDeptNotices as $notice): ?>
                                <a href="<?php echo SITE_URL; ?>/views/student/notices.php?action=view&id=<?php echo $notice['id']; ?>" class="list-group-item list-group-item-action">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h5 class="mb-1"><?php echo htmlspecialchars($notice['title']); ?></h5>
                                        <small><?php echo formatDate($notice['created_at']); ?></small>
                                    </div>
                                    <p class="mb-1"><?php echo substr(htmlspecialchars($notice['description']), 0, 100) . '...'; ?></p>
                                    <small>Posted by: <?php echo htmlspecialchars($notice['created_by_name'] ?? 'System'); ?></small>
                                    <?php if ($notice['attachment']): ?>
                                        <span class="badge bg-secondary"><i class="fas fa-paperclip me-1"></i>Attachment</span>
                                    <?php endif; ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-center">No department notices found.</p>
                    <?php endif; ?>
                </div>
                <div class="card-footer">
                    <a href="<?php echo SITE_URL; ?>/views/student/notices.php?type=department" class="btn btn-primary btn-sm">View All Department Notices</a>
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
                                <a href="<?php echo SITE_URL; ?>/views/student/notices.php?action=view&id=<?php echo $notice['id']; ?>" class="list-group-item list-group-item-action">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h5 class="mb-1"><?php echo htmlspecialchars($notice['title']); ?></h5>
                                        <small><?php echo formatDate($notice['created_at']); ?></small>
                                    </div>
                                    <p class="mb-1"><?php echo substr(htmlspecialchars($notice['description']), 0, 100) . '...'; ?></p>
                                    <small>Posted by: <?php echo htmlspecialchars($notice['created_by_name'] ?? 'System'); ?></small>
                                    <?php if ($notice['attachment']): ?>
                                        <span class="badge bg-secondary"><i class="fas fa-paperclip me-1"></i>Attachment</span>
                                    <?php endif; ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-center">No all department notices found.</p>
                    <?php endif; ?>
                </div>
                <div class="card-footer">
                    <a href="<?php echo SITE_URL; ?>/views/student/notices.php?type=global" class="btn btn-primary btn-sm">View All Department Notices</a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Calendar View -->
    <div class="row">
        <div class="col-12">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <i class="fas fa-calendar-alt me-1"></i>
                        Notice Calendar
                    </div>
                    <div class="calendar-view-toggle d-md-none">
                        <button class="btn btn-sm btn-outline-primary active" data-view="listWeek">List</button>
                        <button class="btn btn-sm btn-outline-primary" data-view="dayGridMonth">Month</button>
                    </div>
                </div>
                <div class="card-body">
                    <div id="calendar" class="responsive-calendar"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- FullCalendar JS -->
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.10.0/main.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.10.0/main.min.css" rel="stylesheet">

<style>
/* Responsive calendar styles */
@media (max-width: 767.98px) {
    .responsive-calendar .fc-toolbar.fc-header-toolbar {
        flex-direction: column;
        gap: 10px;
    }
    
    .responsive-calendar .fc-toolbar-chunk {
        display: flex;
        justify-content: center;
    }
    
    .responsive-calendar .fc-toolbar-title {
        font-size: 1.2rem;
    }
    
    .responsive-calendar .fc-button {
        padding: 0.2rem 0.5rem;
        font-size: 0.875rem;
    }
    
    .calendar-view-toggle {
        margin-bottom: 10px;
    }
    
    .calendar-view-toggle button {
        padding: 0.25rem 0.5rem;
        font-size: 0.75rem;
    }
    
    .responsive-calendar .fc-daygrid-day-number,
    .responsive-calendar .fc-daygrid-day-top {
        font-size: 0.75rem;
    }
    
    .responsive-calendar .fc-event {
        font-size: 0.75rem;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('calendar');
    
    // Determine initial view based on screen size
    var initialView = window.innerWidth < 768 ? 'listWeek' : 'dayGridMonth';
    
    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: initialView,
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,listWeek'
        },
        // Mobile-specific options
        height: window.innerWidth < 768 ? 'auto' : 600,
        events: [
            <?php
            // Combine department and all department notices for calendar
            $allNotices = array_merge($recentDeptNotices, $recentAllDeptNotices);
            foreach ($allNotices as $notice) {
                $color = $notice['type'] === 'global' ? '#28a745' : '#007bff';
                echo "{
                    title: '" . addslashes($notice['title']) . "',
                    start: '" . date('Y-m-d', strtotime($notice['created_at'])) . "',
                    url: '" . SITE_URL . "/views/student/notices.php?action=view&id=" . $notice['id'] . "',
                    backgroundColor: '" . $color . "',
                    borderColor: '" . $color . "'
                },";
            }
            ?>
        ],
        eventClick: function(info) {
            info.jsEvent.preventDefault();
            window.location.href = info.event.url;
        }
    });
    calendar.render();
    
    // Handle mobile view toggle buttons
    document.querySelectorAll('.calendar-view-toggle button').forEach(function(button) {
        button.addEventListener('click', function() {
            // Remove active class from all buttons
            document.querySelectorAll('.calendar-view-toggle button').forEach(function(btn) {
                btn.classList.remove('active');
            });
            
            // Add active class to clicked button
            this.classList.add('active');
            
            // Change calendar view
            calendar.changeView(this.getAttribute('data-view'));
        });
    });
    
    // Handle window resize
    window.addEventListener('resize', function() {
        if (window.innerWidth < 768) {
            // On mobile, adjust height to auto
            calendar.setOption('height', 'auto');
        } else {
            // On desktop, set fixed height
            calendar.setOption('height', 600);
        }
    });
});
</script>

<?php
// Include footer
include $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/footer.php';
?>
