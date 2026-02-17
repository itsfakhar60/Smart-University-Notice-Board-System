<?php
// Include configuration
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/functions.php';

// Include comment controller for navigation badge
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true && ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'hod')) {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/notice/controllers/comment_controller.php';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?></title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/profile.css">
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/avatars.css">
    <!-- Custom JS -->
    <script src="<?php echo SITE_URL; ?>/assets/js/profile.js" defer></script>
    <script>
        // Global variables for JavaScript
        const SITE_URL = '<?php echo SITE_URL; ?>';
        const USER_ROLE = '<?php echo isset($_SESSION["role"]) ? $_SESSION["role"] : ""; ?>';
    </script>
    <script src="<?php echo SITE_URL; ?>/assets/js/password_change_popup.js" defer></script>
    <script src="<?php echo SITE_URL; ?>/assets/js/email-validation.js" defer></script>
</head>
<body data-password-change-required="<?php echo isset($_SESSION['password_change_required']) ? 'true' : 'false'; ?>">
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar will be included based on user role -->
            <?php 
            if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
                $role = $_SESSION['role'];
                include $_SERVER['DOCUMENT_ROOT'] . "/notice/includes/sidebar_$role.php";
            }
            ?>
            
            <!-- Main Content -->
            <main class="<?php echo (isset($_SESSION['logged_in']) && $_SESSION['logged_in']) ? 'col-md-9 ms-sm-auto col-lg-10 px-md-4' : 'col-12'; ?>">
                <!-- Navbar -->
                <?php include $_SERVER['DOCUMENT_ROOT'] . '/notice/includes/navbar.php'; ?>
                
                <!-- Flash Messages -->
                <div class="mt-3">
                    <?php echo displayMessage(); ?>
                </div>
                
                <!-- Content starts here -->
                <div class="content-wrapper my-3">
