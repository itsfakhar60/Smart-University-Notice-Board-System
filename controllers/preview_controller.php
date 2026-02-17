<?php
/**
 * File Preview Controller
 * Handles file previews for notice attachments
 */

// Include configuration and authentication
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/auth.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/functions.php';

// Require login
requireLogin();

// Get file path from query string
$filePath = isset($_GET['file']) ? $_GET['file'] : '';
$noticeId = isset($_GET['notice_id']) ? (int)$_GET['notice_id'] : 0;

// Validate input
if (empty($filePath) || $noticeId <= 0) {
    setMessage('Invalid file or notice ID', 'danger');
    header('Location: ' . SITE_URL . '/views/' . $_SESSION['role'] . '/notices.php');
    exit;
}

// Database connection
global $conn;
$userId = $_SESSION['user_id'];
$role = $_SESSION['role'];
$departmentId = $_SESSION['department_id'];

// Check if user has access to this notice
$hasAccess = false;

if ($role === 'admin') {
    // Admin has access to all notices
    $hasAccess = true;
} elseif ($role === 'hod') {
    // HOD has access to global notices and notices from their department
    $stmt = $conn->prepare("
        SELECT COUNT(*) as count 
        FROM notices 
        WHERE id = ? AND (department_id = ? OR type = 'global')
    ");
    $stmt->bind_param("ii", $noticeId, $departmentId);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $hasAccess = ($result['count'] > 0);
} elseif ($role === 'student') {
    // Student has access to global notices and notices from their department
    $stmt = $conn->prepare("
        SELECT COUNT(*) as count 
        FROM notices 
        WHERE id = ? AND (department_id = ? OR type = 'global')
    ");
    $stmt->bind_param("ii", $noticeId, $departmentId);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $hasAccess = ($result['count'] > 0);
}

// If user doesn't have access, redirect
if (!$hasAccess) {
    setMessage('You do not have permission to access this file', 'danger');
    header('Location: ' . SITE_URL . '/views/' . $_SESSION['role'] . '/notices.php');
    exit;
}

// Get notice attachment
$stmt = $conn->prepare("SELECT attachment FROM notices WHERE id = ?");
$stmt->bind_param("i", $noticeId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    setMessage('Notice not found', 'danger');
    header('Location: ' . SITE_URL . '/views/' . $_SESSION['role'] . '/notices.php');
    exit;
}

$notice = $result->fetch_assoc();

// Verify that the requested file matches the notice attachment
if ($notice['attachment'] !== $filePath) {
    setMessage('Invalid file path', 'danger');
    header('Location: ' . SITE_URL . '/views/' . $_SESSION['role'] . '/notices.php');
    exit;
}

// Full file path
$fullPath = UPLOAD_DIR . $filePath;

// Check if file exists
if (!file_exists($fullPath)) {
    setMessage('File not found', 'danger');
    header('Location: ' . SITE_URL . '/views/' . $_SESSION['role'] . '/notices.php');
    exit;
}

// Log file view
logAction($userId, 'Viewed attachment', 'Notice ID: ' . $noticeId);

// Get file extension
$fileExt = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));

// Include header
include $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/header.php';
?>

<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mt-4">File Preview</h1>
        <div>
            <a href="<?php echo SITE_URL; ?>/views/<?php echo $_SESSION['role']; ?>/notices.php?action=view&id=<?php echo $noticeId; ?>" class="btn btn-secondary me-2">
                <i class="fas fa-arrow-left me-2"></i>Back to Notice
            </a>
            <a href="<?php echo SITE_URL; ?>/assets/uploads/<?php echo $filePath; ?>" download class="btn btn-primary">
                <i class="fas fa-download me-2"></i>Download File
            </a>
        </div>
    </div>
    
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">
                <i class="fas fa-file me-2"></i><?php echo basename($filePath); ?>
            </h5>
        </div>
        <div class="card-body">
            <div class="file-preview-container">
                <?php if (in_array($fileExt, ['jpg', 'jpeg', 'png', 'gif'])): ?>
                    <!-- Image preview -->
                    <div class="text-center">
                        <div style="max-width: 800px; margin: 0 auto;">
                            <img src="<?php echo SITE_URL; ?>/assets/uploads/<?php echo $filePath; ?>" class="img-fluid" alt="Image Preview">
                        </div>
                    </div>
                <?php elseif ($fileExt === 'pdf'): ?>
                    <!-- PDF preview -->
                    <div class="ratio ratio-16x9" style="min-height: 600px;">
                        <iframe src="<?php echo SITE_URL; ?>/assets/uploads/<?php echo $filePath; ?>" allowfullscreen></iframe>
                    </div>
                <?php else: ?>
                    <!-- Unsupported file type -->
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        Preview not available for this file type. Please download the file to view its contents.
                    </div>
                    <div class="text-center mt-4">
                        <a href="<?php echo SITE_URL; ?>/assets/uploads/<?php echo $filePath; ?>" download class="btn btn-lg btn-primary">
                            <i class="fas fa-download me-2"></i>Download File
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.file-preview-container {
    min-height: 400px;
}
</style>

<?php
// Include footer
include $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/footer.php';
?>
