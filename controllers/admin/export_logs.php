<?php
/**
 * Export Audit Logs Controller
 * Exports audit logs to CSV format
 */

// Include configuration and authentication
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/auth.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/functions.php';

// Require admin role
requireRole('admin');

// Get filters from URL
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$startDate = isset($_GET['start_date']) ? sanitize($_GET['start_date']) : '';
$endDate = isset($_GET['end_date']) ? sanitize($_GET['end_date']) : '';

global $conn;

// Build query
$sql = "SELECT al.id, al.user_id, u.username, u.full_name, u.role, al.action, al.details, al.created_at 
        FROM audit_logs al 
        LEFT JOIN users u ON al.user_id = u.id 
        WHERE 1=1";

$params = [];
$types = "";

if (!empty($search)) {
    $sql .= " AND (al.action LIKE ? OR al.details LIKE ? OR u.username LIKE ? OR u.full_name LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= "ssss";
}

if ($userId > 0) {
    $sql .= " AND al.user_id = ?";
    $params[] = $userId;
    $types .= "i";
}

if (!empty($startDate)) {
    $sql .= " AND DATE(al.created_at) >= ?";
    $params[] = $startDate;
    $types .= "s";
}

if (!empty($endDate)) {
    $sql .= " AND DATE(al.created_at) <= ?";
    $params[] = $endDate;
    $types .= "s";
}

$sql .= " ORDER BY al.created_at DESC";

// Get logs
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=audit_logs_export_' . date('Y-m-d') . '.csv');

// Create a file pointer connected to the output stream
$output = fopen('php://output', 'w');

// Add BOM to fix UTF-8 in Excel
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Set column headers
fputcsv($output, [
    'ID', 
    'User ID', 
    'Username', 
    'Full Name', 
    'Role', 
    'Action', 
    'Details', 
    'Timestamp'
]);

// Loop through the data and write to CSV
while ($row = $result->fetch_assoc()) {
    // Format data for CSV
    $csvRow = [
        $row['id'],
        $row['user_id'] ?? 'System',
        $row['username'] ?? 'N/A',
        $row['full_name'] ?? 'N/A',
        $row['role'] ?? 'N/A',
        $row['action'],
        $row['details'] ?? '',
        $row['created_at']
    ];
    
    fputcsv($output, $csvRow);
}

// Close the file pointer
fclose($output);
exit;
?>
