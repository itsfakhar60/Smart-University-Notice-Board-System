<div class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse" id="sidebarMenu">
    <div class="position-sticky pt-3">
        <div class="text-center mb-4">
            <div class="avatar avatar-admin"><?php echo substr($_SESSION['full_name'], 0, 1); ?></div>
            <h5 class="text-white mt-2"><?php echo $_SESSION['full_name']; ?></h5>
            <span class="badge bg-primary">Administrator</span>
        </div>
        <hr class="text-light">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link text-white" href="<?php echo SITE_URL; ?>/views/admin/dashboard.php">
                    <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="<?php echo SITE_URL; ?>/views/admin/notices.php">
                    <i class="fas fa-bullhorn me-2"></i> Manage Notices
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="<?php echo SITE_URL; ?>/views/admin/departments.php">
                    <i class="fas fa-building me-2"></i> Departments
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="<?php echo SITE_URL; ?>/views/admin/hods.php">
                    <i class="fas fa-user-tie me-2"></i> Manage HODs
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="<?php echo SITE_URL; ?>/views/admin/students.php">
                    <i class="fas fa-user-graduate me-2"></i> Manage Students
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="<?php echo SITE_URL; ?>/views/admin/users.php">
                    <i class="fas fa-users me-2"></i> All Users
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="<?php echo SITE_URL; ?>/views/admin/audit_logs.php">
                    <i class="fas fa-history me-2"></i> Audit Logs
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="<?php echo SITE_URL; ?>/views/admin/profile.php">
                    <i class="fas fa-user-cog me-2"></i> Profile
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="<?php echo SITE_URL; ?>/controllers/auth/logout.php">
                    <i class="fas fa-sign-out-alt me-2"></i> Logout
                </a>
            </li>
        </ul>
    </div>
</div>
