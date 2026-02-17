<?php
/**
 * Authentication Functions
 * Handles user authentication, session management, and authorization
 */

// Include configuration
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/config/config.php';

/**
 * Authenticate user
 * @param string $username
 * @param string $password
 * @return array|bool User data if authenticated, false otherwise
 */
function authenticateUser($username, $password) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT id, username, password, full_name, email, role, department_id FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // Verify password
        if (password_verify($password, $user['password'])) {
            // Check if user is using default password
            if (password_verify('password123', $user['password'])) {
                // Flag that user is using default password
                $user['default_password'] = true;
            } else {
                $user['default_password'] = false;
            }
            
            // Remove password from user array before returning
            unset($user['password']);
            return $user;
        }
    }
    
    return false;
}

/**
 * Create a new user session
 * @param array $user User data
 */
function createUserSession($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['department_id'] = $user['department_id'];
    $_SESSION['logged_in'] = true;
    
    // Set password change flag if using default password
    if (isset($user['default_password']) && $user['default_password']) {
        $_SESSION['password_change_required'] = true;
    }
    
    // Log this action
    logAction($user['id'], 'User logged in');
    
    // Redirect based on role
    redirectBasedOnRole($user['role']);
}

/**
 * Redirect user based on role
 * @param string $role User role
 */
function redirectBasedOnRole($role) {
    switch ($role) {
        case 'admin':
            header('Location: ' . SITE_URL . '/views/admin/dashboard.php');
            break;
        case 'hod':
            header('Location: ' . SITE_URL . '/views/hod/dashboard.php');
            break;
        case 'student':
            header('Location: ' . SITE_URL . '/views/student/dashboard.php');
            break;
        default:
            header('Location: ' . SITE_URL . '/index.php');
    }
    exit;
}

/**
 * Check if user is logged in
 * @return bool True if logged in, false otherwise
 */
function isLoggedIn() {
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

/**
 * Check if user has specific role
 * @param string $role Role to check
 * @return bool True if user has role, false otherwise
 */
function hasRole($role) {
    return isLoggedIn() && $_SESSION['role'] === $role;
}

/**
 * Require user to be logged in
 * Redirects to login page if not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['message'] = 'Please log in to access this page';
        $_SESSION['message_type'] = 'warning';
        header('Location: ' . SITE_URL . '/views/auth/login.php');
        exit;
    }
}

/**
 * Require specific role
 * Redirects to appropriate page if user doesn't have required role
 * @param string $role Required role
 */
function requireRole($role) {
    requireLogin();
    
    if (!hasRole($role)) {
        $_SESSION['message'] = 'You do not have permission to access this page';
        $_SESSION['message_type'] = 'danger';
        redirectBasedOnRole($_SESSION['role']);
        exit;
    }
}

/**
 * Log user action for audit purposes
 * @param int $userId User ID
 * @param string $action Action performed
 * @param string $details Additional details (optional)
 */
function logAction($userId, $action, $details = '') {
    global $conn;
    
    $stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action, details) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $userId, $action, $details);
    $stmt->execute();
}

/**
 * Logout user
 */
function logoutUser() {
    if (isLoggedIn()) {
        // Log this action
        logAction($_SESSION['user_id'], 'User logged out');
        
        // Unset all session variables
        $_SESSION = array();
        
        // Destroy the session
        session_destroy();
    }
    
    // Redirect to login page
    header('Location: ' . SITE_URL . '/views/auth/login.php');
    exit;
}

/**
 * Check if user has access to a department
 * @param int $departmentId Department ID
 * @return bool True if user has access, false otherwise
 */
function hasAccessToDepartment($departmentId) {
    if (!isLoggedIn()) {
        return false;
    }
    
    // Admin has access to all departments
    if ($_SESSION['role'] === 'admin') {
        return true;
    }
    
    // HOD and students only have access to their own department
    return $_SESSION['department_id'] == $departmentId;
}
?>
