<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : (getSystemSetting('system_name', 'Event Attendance System')); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="<?php echo BASE_URL; ?>assets/css/style.css" rel="stylesheet">
    <link href="<?php echo BASE_URL; ?>assets/css/profile.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/app.js"></script>
</head>
<body>
    <?php if (!isset($hide_navbar)): ?>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="<?php echo BASE_URL; ?>">
                <?php 
                $system_logo = getSystemSetting('system_logo', '');
                $enable_logo = getSystemSetting('enable_logo', '1');
                $system_name = getSystemSetting('system_name', 'Event Attendance System');
                
                if ($enable_logo == '1' && $system_logo && file_exists(ABS_SYSTEM_LOGOS_PATH . $system_logo)): ?>
                    <img src="<?php echo BASE_URL . SYSTEM_LOGOS_PATH . htmlspecialchars($system_logo); ?>" 
                         alt="<?php echo htmlspecialchars($system_name); ?>" 
                         class="me-2" 
                         style="height: 30px;">
                    <?php echo htmlspecialchars($system_name); ?>
                <?php else: ?>
                    <i class="fas fa-calendar-check"></i> <?php echo htmlspecialchars($system_name); ?>
                <?php endif; ?>
            </a>
            
            <?php if (isLoggedIn()): ?>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo BASE_URL; ?>admin/dashboard.php">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo BASE_URL; ?>admin/events.php">
                            <i class="fas fa-calendar"></i> Events
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo BASE_URL; ?>admin/visitors.php">
                            <i class="fas fa-users"></i> Visitors
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo BASE_URL; ?>admin/reports.php">
                            <i class="fas fa-chart-bar"></i> Reports
                        </a>
                    </li>
                    <?php if (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'super_admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo BASE_URL; ?>admin/users.php">
                            <i class="fas fa-users-cog"></i> User Management
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <?php
                            // Get current user photo
                            if (isset($_SESSION['admin_id'])) {
                                $stmt = $pdo->prepare("SELECT profile_photo, first_name, last_name, full_name FROM admin_users WHERE id = ?");
                                $stmt->execute([$_SESSION['admin_id']]);
                                $nav_user = $stmt->fetch();
                                
                                if ($nav_user && $nav_user['profile_photo'] && file_exists(ABS_PROFILE_PHOTOS_PATH . $nav_user['profile_photo'])): ?>
                                    <img src="<?php echo BASE_URL . PROFILE_PHOTOS_PATH . htmlspecialchars($nav_user['profile_photo']); ?>" 
                                         alt="Profile" 
                                         class="rounded-circle me-2"
                                         style="width: 28px; height: 28px; object-fit: cover;">
                                <?php else: 
                                    $initials = getUserInitials($nav_user['first_name'] ?? '', $nav_user['last_name'] ?? '', $nav_user['full_name'] ?? '');
                                    ?>
                                    <div class="default-avatar rounded-circle me-2" style="width: 28px; height: 28px; font-size: 0.7rem;">
                                        <span class="avatar-initials"><?php echo $initials; ?></span>
                                    </div>
                                <?php endif;
                            } else { ?>
                                <i class="fas fa-user me-2"></i>
                            <?php } ?>
                            <?php echo $_SESSION['admin_name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li class="dropdown-header">
                                <small class="text-muted d-flex align-items-center">
                                    <i class="fas fa-user-circle me-1"></i>
                                    <?php echo ucfirst($_SESSION['admin_role']); ?> Account
                                </small>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>admin/profile.php">
                                <i class="fas fa-user-edit me-2"></i>Profile Settings
                            </a></li>
                            <li><a class="dropdown-item" href="<?php echo BASE_URL; ?>admin/dashboard.php">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?php echo BASE_URL; ?>logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a></li>
                        </ul>
                    </li>
                </ul>
            </div>
            <?php endif; ?>
        </div>
    </nav>
    <?php endif; ?>

    <main class="<?php echo isset($container_class) ? $container_class : 'container mt-4'; ?>">
        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-<?php echo $_SESSION['message_type']; ?> alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php 
            unset($_SESSION['message']);
            unset($_SESSION['message_type']);
            ?>
        <?php endif; ?>
