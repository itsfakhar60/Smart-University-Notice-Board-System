<?php
/**
 * Common Functions
 * Contains utility functions used throughout the application
 */

// Include configuration
if (php_sapi_name() === 'cli') {
    require_once __DIR__ . '/../config/config.php';
} else {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/config/config.php';
}

/**
 * Display flash message
 * @return string HTML for flash message
 */
function displayMessage() {
    if (isset($_SESSION['message']) && isset($_SESSION['message_type'])) {
        $message = $_SESSION['message'];
        $type = $_SESSION['message_type'];
        
        // Clear the message
        unset($_SESSION['message']);
        unset($_SESSION['message_type']);
        
        return '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">
                    ' . $message . '
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>';
    }
    
    return '';
}

/**
 * Set flash message
 * @param string $message Message to display
 * @param string $type Message type (success, danger, warning, info)
 */
function setMessage($message, $type = 'info') {
    $_SESSION['message'] = $message;
    $_SESSION['message_type'] = $type;
}

/**
 * Get department name by ID
 * @param int $departmentId Department ID
 * @return string Department name
 */
function getDepartmentName($departmentId) {
    global $conn;
    
    if (!$departmentId) {
        return 'N/A';
    }
    
    $stmt = $conn->prepare("SELECT name FROM departments WHERE id = ?");
    $stmt->bind_param("i", $departmentId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        return $row['name'];
    }
    
    return 'Unknown';
}

/**
 * Get all departments
 * @return array List of departments
 */
function getAllDepartments() {
    global $conn;
    
    $departments = [];
    $result = $conn->query("SELECT id, name FROM departments ORDER BY name");
    
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $departments[] = $row;
        }
    }
    
    return $departments;
}

/**
 * Format date for display
 * @param string $date Date in MySQL format
 * @return string Formatted date
 */
function formatDate($date) {
    return date('F j, Y, g:i a', strtotime($date));
}

/**
 * Upload file
 * @param array $file $_FILES array element
 * @param string $directory Directory to upload to (inside UPLOAD_DIR)
 * @return string|bool Filename if successful, false otherwise
 */
function uploadFile($file, $directory = '') {
    // Check if file was uploaded without errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    
    // Check file size
    if ($file['size'] > MAX_FILE_SIZE) {
        setMessage('File is too large. Maximum size is ' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB', 'danger');
        return false;
    }
    
    // Get file extension
    $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    // Check if extension is allowed
    if (!in_array($fileExt, ALLOWED_EXTENSIONS)) {
        setMessage('File type not allowed', 'danger');
        return false;
    }
    
    // Create upload directory if it doesn't exist
    $uploadPath = UPLOAD_DIR . $directory;
    if (!file_exists($uploadPath)) {
        mkdir($uploadPath, 0777, true);
    }
    
    // Generate unique filename
    $newFilename = uniqid() . '.' . $fileExt;
    $destination = $uploadPath . '/' . $newFilename;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return $directory . '/' . $newFilename;
    }
    
    return false;
}

/**
 * Get user info by ID
 * @param int $userId User ID
 * @return array|bool User data if found, false otherwise
 */
function getUserById($userId) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT id, username, full_name, email, role, department_id FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        return $result->fetch_assoc();
    }
    
    return false;
}

/**
 * Count notices by department
 * @return array Department notice counts
 */
function getNoticeCountsByDepartment() {
    global $conn;
    
    $counts = [];
    $result = $conn->query("
        SELECT d.name, COUNT(n.id) as count 
        FROM departments d
        LEFT JOIN notices n ON d.id = n.department_id
        GROUP BY d.id
        ORDER BY count DESC
    ");
    
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $counts[] = $row;
        }
    }
    
    return $counts;
}

/**
 * Count global notices
 * @return int Number of global notices
 */
function getAllDeptNoticeCount() {
    global $conn;
    
    $result = $conn->query("SELECT COUNT(*) as count FROM notices WHERE type = 'global'");
    $row = $result->fetch_assoc();
    
    return $row['count'];
}

/**
 * Sanitize input data
 * @param string $data Data to sanitize
 * @return string Sanitized data
 */
function sanitize($data) {
    global $conn;
    
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    $data = $conn->real_escape_string($data);
    
    return $data;
}

/**
 * Check if a username is already taken
 * @param string $username Username to check
 * @param int $excludeId User ID to exclude (for updates)
 * @return bool True if username is taken, false otherwise
 */
function isUsernameTaken($username, $excludeId = 0) {
    global $conn;
    
    $sql = "SELECT id FROM users WHERE username = ?";
    $params = ["s", $username];
    
    if ($excludeId > 0) {
        $sql .= " AND id != ?";
        $params = ["si", $username, $excludeId];
    }
    
    $stmt = $conn->prepare($sql);
    call_user_func_array([$stmt, 'bind_param'], $params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->num_rows > 0;
}

/**
 * Check if an email is already taken
 * @param string $email Email to check
 * @param int $excludeId User ID to exclude (for updates)
 * @return bool True if email is taken, false otherwise
 */
function isEmailTaken($email, $excludeId = 0) {
    global $conn;
    
    $sql = "SELECT id FROM users WHERE email = ?";
    $params = ["s", $email];
    
    if ($excludeId > 0) {
        $sql .= " AND id != ?";
        $params = ["si", $email, $excludeId];
    }
    
    $stmt = $conn->prepare($sql);
    call_user_func_array([$stmt, 'bind_param'], $params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    return $result->num_rows > 0;
}
?>
