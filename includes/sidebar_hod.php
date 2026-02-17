<div class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse" id="sidebarMenu">
    <div class="position-sticky pt-3">
        <div class="text-center mb-4">
            <div class="avatar avatar-hod"><?php echo substr($_SESSION['full_name'], 0, 1); ?></div>
            <h5 class="text-white mt-2"><?php echo $_SESSION['full_name']; ?></h5>
            <span class="badge bg-success">Head of Department</span>
            <p class="text-white small mt-1"><?php echo getDepartmentName($_SESSION['department_id']); ?></p>
        </div>
        <hr class="text-light">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link text-white" href="<?php echo SITE_URL; ?>/views/hod/dashboard.php">
                    <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="<?php echo SITE_URL; ?>/views/hod/notices.php">
                    <i class="fas fa-bullhorn me-2"></i> Manage Notices
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="<?php echo SITE_URL; ?>/views/hod/students.php">
                    <i class="fas fa-user-graduate me-2"></i> Manage Students
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="<?php echo SITE_URL; ?>/views/hod/profile.php">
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
