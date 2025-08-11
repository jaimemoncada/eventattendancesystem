<?php
require_once '../config/config.php';
requireLogin();

$page_title = 'Profile Settings - Event Attendance System';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_profile':
                $first_name = sanitize($_POST['first_name']);
                $last_name = sanitize($_POST['last_name']);
                $email = sanitize($_POST['email']);
                $phone = sanitize($_POST['phone']);
                
                // Check if email is already taken by another user
                $stmt = $pdo->prepare("SELECT id FROM admin_users WHERE email = ? AND id != ?");
                $stmt->execute([$email, $_SESSION['admin_id']]);
                $existing_user = $stmt->fetch();
                
                if ($existing_user) {
                    $_SESSION['message'] = 'Email address is already in use by another account!';
                    $_SESSION['message_type'] = 'danger';
                } else {
                    $stmt = $pdo->prepare("UPDATE admin_users SET first_name = ?, last_name = ?, email = ?, phone = ?, updated_at = NOW() WHERE id = ?");
                    if ($stmt->execute([$first_name, $last_name, $email, $phone, $_SESSION['admin_id']])) {
                        // Update session data
                        $_SESSION['admin_name'] = $first_name . ' ' . $last_name;
                        $_SESSION['admin_email'] = $email;
                        
                        // Log activity
                        logUserActivity($_SESSION['admin_id'], 'profile_update');
                        
                        $_SESSION['message'] = 'Profile updated successfully!';
                        $_SESSION['message_type'] = 'success';
                    } else {
                        $_SESSION['message'] = 'Error updating profile!';
                        $_SESSION['message_type'] = 'danger';
                    }
                }
                break;
                
            case 'change_password':
                $current_password = $_POST['current_password'];
                $new_password = $_POST['new_password'];
                $confirm_password = $_POST['confirm_password'];
                
                // Verify current password
                $stmt = $pdo->prepare("SELECT password FROM admin_users WHERE id = ?");
                $stmt->execute([$_SESSION['admin_id']]);
                $user = $stmt->fetch();
                
                if (!password_verify($current_password, $user['password'])) {
                    $_SESSION['message'] = 'Current password is incorrect!';
                    $_SESSION['message_type'] = 'danger';
                } elseif ($new_password !== $confirm_password) {
                    $_SESSION['message'] = 'New passwords do not match!';
                    $_SESSION['message_type'] = 'danger';
                } elseif (strlen($new_password) < 6) {
                    $_SESSION['message'] = 'New password must be at least 6 characters long!';
                    $_SESSION['message_type'] = 'danger';
                } else {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE admin_users SET password = ?, updated_at = NOW() WHERE id = ?");
                    if ($stmt->execute([$hashed_password, $_SESSION['admin_id']])) {
                        // Log activity
                        logUserActivity($_SESSION['admin_id'], 'password_change');
                        
                        $_SESSION['message'] = 'Password changed successfully!';
                        $_SESSION['message_type'] = 'success';
                    } else {
                        $_SESSION['message'] = 'Error changing password!';
                        $_SESSION['message_type'] = 'danger';
                    }
                }
                break;
                
            case 'update_preferences':
                $timezone = $_POST['timezone'] ?? 'UTC';
                $date_format = $_POST['date_format'] ?? 'Y-m-d';
                $notifications_enabled = isset($_POST['notifications_enabled']) ? 1 : 0;
                
                // Create or update user preferences
                $stmt = $pdo->prepare("
                    INSERT INTO user_preferences (user_id, timezone, date_format, notifications_enabled, updated_at) 
                    VALUES (?, ?, ?, ?, NOW()) 
                    ON DUPLICATE KEY UPDATE 
                    timezone = VALUES(timezone), 
                    date_format = VALUES(date_format), 
                    notifications_enabled = VALUES(notifications_enabled),
                    updated_at = NOW()
                ");
                
                if ($stmt->execute([$_SESSION['admin_id'], $timezone, $date_format, $notifications_enabled])) {
                    // Log activity
                    logUserActivity($_SESSION['admin_id'], 'preferences_update');
                    
                    $_SESSION['message'] = 'Preferences updated successfully!';
                    $_SESSION['message_type'] = 'success';
                } else {
                    $_SESSION['message'] = 'Error updating preferences!';
                    $_SESSION['message_type'] = 'danger';
                }
                break;
                
            case 'upload_photo':
                if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] == 0) {
                    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                    $max_size = 5 * 1024 * 1024; // 5MB
                    
                    $file_type = $_FILES['profile_photo']['type'];
                    $file_size = $_FILES['profile_photo']['size'];
                    
                    if (!in_array($file_type, $allowed_types)) {
                        $_SESSION['message'] = 'Invalid file type. Please upload JPG, PNG, or GIF images only.';
                        $_SESSION['message_type'] = 'danger';
                    } elseif ($file_size > $max_size) {
                        $_SESSION['message'] = 'File size too large. Maximum size is 5MB.';
                        $_SESSION['message_type'] = 'danger';
                    } else {
                        // Generate unique filename
                        $extension = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
                        $filename = 'profile_' . $_SESSION['admin_id'] . '_' . time() . '.' . $extension;
                        $upload_path = ABS_PROFILE_PHOTOS_PATH . $filename;
                        
                        if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $upload_path)) {
                            // Delete old profile photo if exists
                            $stmt = $pdo->prepare("SELECT profile_photo FROM admin_users WHERE id = ?");
                            $stmt->execute([$_SESSION['admin_id']]);
                            $old_photo = $stmt->fetchColumn();
                            
                            if ($old_photo && file_exists(ABS_PROFILE_PHOTOS_PATH . $old_photo)) {
                                unlink(ABS_PROFILE_PHOTOS_PATH . $old_photo);
                            }
                            
                            // Update database
                            $stmt = $pdo->prepare("UPDATE admin_users SET profile_photo = ?, updated_at = NOW() WHERE id = ?");
                            if ($stmt->execute([$filename, $_SESSION['admin_id']])) {
                                // Log activity
                                logUserActivity($_SESSION['admin_id'], 'photo_upload');
                                
                                $_SESSION['message'] = 'Profile photo updated successfully!';
                                $_SESSION['message_type'] = 'success';
                            } else {
                                $_SESSION['message'] = 'Error updating profile photo in database!';
                                $_SESSION['message_type'] = 'danger';
                            }
                        } else {
                            $_SESSION['message'] = 'Error uploading file!';
                            $_SESSION['message_type'] = 'danger';
                        }
                    }
                } else {
                    $_SESSION['message'] = 'No file selected or upload error!';
                    $_SESSION['message_type'] = 'danger';
                }
                break;
                
            case 'remove_photo':
                // Get current photo
                $stmt = $pdo->prepare("SELECT profile_photo FROM admin_users WHERE id = ?");
                $stmt->execute([$_SESSION['admin_id']]);
                $current_photo = $stmt->fetchColumn();
                
                if ($current_photo) {
                    // Delete file
                    if (file_exists(ABS_PROFILE_PHOTOS_PATH . $current_photo)) {
                        unlink(ABS_PROFILE_PHOTOS_PATH . $current_photo);
                    }
                    
                    // Update database
                    $stmt = $pdo->prepare("UPDATE admin_users SET profile_photo = NULL, updated_at = NOW() WHERE id = ?");
                    if ($stmt->execute([$_SESSION['admin_id']])) {
                        // Log activity
                        logUserActivity($_SESSION['admin_id'], 'photo_remove');
                        
                        $_SESSION['message'] = 'Profile photo removed successfully!';
                        $_SESSION['message_type'] = 'success';
                    } else {
                        $_SESSION['message'] = 'Error removing profile photo!';
                        $_SESSION['message_type'] = 'danger';
                    }
                } else {
                    $_SESSION['message'] = 'No profile photo to remove!';
                    $_SESSION['message_type'] = 'warning';
                }
                break;
                
            case 'update_system_settings':
                // Only allow super admin to update system settings
                if ($_SESSION['admin_role'] !== 'super_admin') {
                    $_SESSION['message'] = 'Access denied!';
                    $_SESSION['message_type'] = 'danger';
                    break;
                }
                
                $system_name = sanitize($_POST['system_name']);
                $system_tagline = sanitize($_POST['system_tagline']);
                $system_description = sanitize($_POST['system_description']);
                $login_background_color = sanitize($_POST['login_background_color']);
                $enable_logo = isset($_POST['enable_logo']) ? '1' : '0';
                
                // Update text settings
                updateSystemSetting('system_name', $system_name);
                updateSystemSetting('system_tagline', $system_tagline);
                updateSystemSetting('system_description', $system_description);
                updateSystemSetting('login_background_color', $login_background_color);
                updateSystemSetting('enable_logo', $enable_logo);
                
                // Handle logo upload
                if (isset($_FILES['system_logo']) && $_FILES['system_logo']['error'] == 0) {
                    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/svg+xml'];
                    $file_type = $_FILES['system_logo']['type'];
                    $file_size = $_FILES['system_logo']['size'];
                    
                    if (!in_array($file_type, $allowed_types)) {
                        $_SESSION['message'] = 'Invalid file type. Please upload JPG, PNG, GIF, or SVG files only.';
                        $_SESSION['message_type'] = 'danger';
                        break;
                    }
                    
                    if ($file_size > 5 * 1024 * 1024) { // 5MB limit
                        $_SESSION['message'] = 'File size too large. Maximum size is 5MB.';
                        $_SESSION['message_type'] = 'danger';
                        break;
                    }
                    
                    $file_extension = pathinfo($_FILES['system_logo']['name'], PATHINFO_EXTENSION);
                    $new_filename = 'system_logo_' . time() . '.' . $file_extension;
                    $upload_path = ABS_SYSTEM_LOGOS_PATH . $new_filename;
                    
                    if (move_uploaded_file($_FILES['system_logo']['tmp_name'], $upload_path)) {
                        // Remove old logo if exists
                        $old_logo = getSystemSetting('system_logo');
                        if ($old_logo && file_exists(ABS_SYSTEM_LOGOS_PATH . $old_logo)) {
                            unlink(ABS_SYSTEM_LOGOS_PATH . $old_logo);
                        }
                        
                        updateSystemSetting('system_logo', $new_filename);
                    }
                }
                
                // Log activity
                logUserActivity($_SESSION['admin_id'], 'system_settings_update', 'Updated system settings');
                
                $_SESSION['message'] = 'System settings updated successfully!';
                $_SESSION['message_type'] = 'success';
                break;
        }
        redirect('admin/profile.php');
    }
}

// Get current user data
$stmt = $pdo->prepare("SELECT * FROM admin_users WHERE id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$user = $stmt->fetch();

// Get user preferences
$stmt = $pdo->prepare("SELECT * FROM user_preferences WHERE user_id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$preferences = $stmt->fetch();

// Default preferences if none exist
if (!$preferences) {
    $preferences = [
        'timezone' => 'UTC',
        'date_format' => 'Y-m-d',
        'notifications_enabled' => 1
    ];
}

// Get system settings (for super admin)
$system_settings = [];
if ($_SESSION['admin_role'] === 'super_admin') {
    $system_settings = getAllSystemSettings();
}

// Get user activity stats
$stmt = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT DATE(created_at)) as active_days,
        COUNT(*) as total_logins
    FROM user_activity_log 
    WHERE user_id = ? AND action = 'login'
    AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
");
$stmt->execute([$_SESSION['admin_id']]);
$activity_stats = $stmt->fetch();

// Get recent activity
$stmt = $pdo->prepare("
    SELECT action, ip_address, user_agent, created_at 
    FROM user_activity_log 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 10
");
$stmt->execute([$_SESSION['admin_id']]);
$recent_activities = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h2">
        <i class="fas fa-user-circle"></i> Profile Settings
    </h1>
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item active">Profile</li>
        </ol>
    </nav>
</div>

<div class="row">
    <!-- Profile Information -->
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-user"></i> Profile Overview
                </h5>
            </div>
            <div class="card-body text-center">
                <div class="profile-avatar mb-3">
                    <?php echo getUserAvatar($user, '120px', 'border-primary'); ?>
                </div>
                <h4><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h4>
                <p class="text-muted"><?php echo htmlspecialchars($user['email']); ?></p>
                <p class="text-muted">
                    <i class="fas fa-shield-alt"></i> 
                    <?php echo ucfirst($user['role']); ?>
                </p>
                
                <hr>
                
                <div class="row text-center">
                    <div class="col-6">
                        <div class="stats-mini">
                            <div class="stats-number"><?php echo $activity_stats['active_days'] ?? 0; ?></div>
                            <div class="stats-label">Active Days (30d)</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="stats-mini">
                            <div class="stats-number"><?php echo $activity_stats['total_logins'] ?? 0; ?></div>
                            <div class="stats-label">Total Logins (30d)</div>
                        </div>
                    </div>
                </div>
                
                <hr>
                
                <small class="text-muted">
                    <i class="fas fa-calendar"></i> 
                    Member since <?php echo date('M Y', strtotime($user['created_at'])); ?>
                </small>
            </div>
        </div>
        
        <!-- Account Status -->
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-info-circle"></i> Account Status
                </h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span>Account Status:</span>
                    <span class="badge bg-<?php echo $user['status'] == 'active' ? 'success' : 'warning'; ?>">
                        <?php echo ucfirst($user['status']); ?>
                    </span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span>Last Login:</span>
                    <small class="text-muted">
                        <?php echo $user['last_login'] ? formatDateTime($user['last_login']) : 'Never'; ?>
                    </small>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span>Profile Updated:</span>
                    <small class="text-muted">
                        <?php echo formatDateTime($user['updated_at']); ?>
                    </small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Settings Tabs -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <ul class="nav nav-tabs card-header-tabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="profile-tab" data-bs-toggle="tab" href="#profile" role="tab">
                            <i class="fas fa-user"></i> Personal Info
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="security-tab" data-bs-toggle="tab" href="#security" role="tab">
                            <i class="fas fa-lock"></i> Security
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="preferences-tab" data-bs-toggle="tab" href="#preferences" role="tab">
                            <i class="fas fa-cog"></i> Preferences
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="activity-tab" data-bs-toggle="tab" href="#activity" role="tab">
                            <i class="fas fa-history"></i> Activity
                        </a>
                    </li>
                    <?php if ($_SESSION['admin_role'] === 'super_admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link" id="system-settings-tab" data-bs-toggle="tab" href="#system-settings" role="tab">
                            <i class="fas fa-cogs"></i> System Settings
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
            <div class="card-body">
                <div class="tab-content">
                    <!-- Personal Information Tab -->
                    <div class="tab-pane fade show active" id="profile" role="tabpanel">
                        <!-- Profile Photo Section -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h6 class="card-title mb-0">
                                    <i class="fas fa-camera"></i> Profile Photo
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-md-3 text-center">
                                        <?php echo getUserAvatar($user, '80px'); ?>
                                    </div>
                                    <div class="col-md-9">
                                        <form method="POST" enctype="multipart/form-data" class="d-inline">
                                            <input type="hidden" name="action" value="upload_photo">
                                            <div class="mb-3">
                                                <label for="profile_photo" class="form-label">Choose new photo</label>
                                                <input type="file" class="form-control" id="profile_photo" name="profile_photo" 
                                                       accept="image/jpeg,image/jpg,image/png,image/gif" required>
                                                <small class="form-text text-muted">Maximum file size: 5MB. Supported formats: JPG, PNG, GIF</small>
                                            </div>
                                            <button type="submit" class="btn btn-primary btn-sm">
                                                <i class="fas fa-upload"></i> Upload Photo
                                            </button>
                                        </form>
                                        
                                        <?php if ($user['profile_photo']): ?>
                                        <form method="POST" class="d-inline ms-2">
                                            <input type="hidden" name="action" value="remove_photo">
                                            <button type="submit" class="btn btn-outline-danger btn-sm" 
                                                    onclick="return confirm('Are you sure you want to remove your profile photo?')">
                                                <i class="fas fa-trash"></i> Remove Photo
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Personal Information Form -->
                        <form method="POST">
                            <input type="hidden" name="action" value="update_profile">
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="first_name" class="form-label">First Name *</label>
                                        <input type="text" class="form-control" id="first_name" name="first_name" 
                                               value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="last_name" class="form-label">Last Name *</label>
                                        <input type="text" class="form-control" id="last_name" name="last_name" 
                                               value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address *</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                <small class="form-text text-muted">This will be your login email</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                                       placeholder="+1 (555) 123-4567">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Role</label>
                                <input type="text" class="form-control" value="<?php echo ucfirst($user['role']); ?>" readonly>
                                <small class="form-text text-muted">Contact system administrator to change your role</small>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Profile
                            </button>
                        </form>
                    </div>
                    
                    <!-- Security Tab -->
                    <div class="tab-pane fade" id="security" role="tabpanel">
                        <form method="POST" onsubmit="return validatePasswordForm()">
                            <input type="hidden" name="action" value="change_password">
                            
                            <div class="mb-3">
                                <label for="current_password" class="form-label">Current Password *</label>
                                <input type="password" class="form-control" id="current_password" name="current_password" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="new_password" class="form-label">New Password *</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" 
                                       minlength="6" required>
                                <div class="password-strength" id="password-strength"></div>
                                <small class="form-text text-muted">Password must be at least 6 characters long</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm New Password *</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                       minlength="6" required>
                                <div class="password-match" id="password-match"></div>
                            </div>
                            
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-key"></i> Change Password
                            </button>
                        </form>
                        
                        <hr>
                        
                        <h6><i class="fas fa-shield-alt"></i> Security Tips</h6>
                        <ul class="list-unstyled">
                            <li><i class="fas fa-check text-success"></i> Use a strong, unique password</li>
                            <li><i class="fas fa-check text-success"></i> Include uppercase, lowercase, numbers, and symbols</li>
                            <li><i class="fas fa-check text-success"></i> Don't share your password with others</li>
                            <li><i class="fas fa-check text-success"></i> Log out from shared computers</li>
                        </ul>
                    </div>
                    
                    <!-- Preferences Tab -->
                    <div class="tab-pane fade" id="preferences" role="tabpanel">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_preferences">
                            
                            <div class="mb-3">
                                <label for="timezone" class="form-label">Timezone</label>
                                <select class="form-select" id="timezone" name="timezone">
                                    <option value="UTC" <?php echo $preferences['timezone'] == 'UTC' ? 'selected' : ''; ?>>UTC (Coordinated Universal Time)</option>
                                    <option value="America/New_York" <?php echo $preferences['timezone'] == 'America/New_York' ? 'selected' : ''; ?>>Eastern Time (ET)</option>
                                    <option value="America/Chicago" <?php echo $preferences['timezone'] == 'America/Chicago' ? 'selected' : ''; ?>>Central Time (CT)</option>
                                    <option value="America/Denver" <?php echo $preferences['timezone'] == 'America/Denver' ? 'selected' : ''; ?>>Mountain Time (MT)</option>
                                    <option value="America/Los_Angeles" <?php echo $preferences['timezone'] == 'America/Los_Angeles' ? 'selected' : ''; ?>>Pacific Time (PT)</option>
                                    <option value="Europe/London" <?php echo $preferences['timezone'] == 'Europe/London' ? 'selected' : ''; ?>>London (GMT/BST)</option>
                                    <option value="Europe/Paris" <?php echo $preferences['timezone'] == 'Europe/Paris' ? 'selected' : ''; ?>>Paris (CET/CEST)</option>
                                    <option value="Asia/Tokyo" <?php echo $preferences['timezone'] == 'Asia/Tokyo' ? 'selected' : ''; ?>>Tokyo (JST)</option>
                                    <option value="Asia/Shanghai" <?php echo $preferences['timezone'] == 'Asia/Shanghai' ? 'selected' : ''; ?>>Shanghai (CST)</option>
                                    <option value="Australia/Sydney" <?php echo $preferences['timezone'] == 'Australia/Sydney' ? 'selected' : ''; ?>>Sydney (AEST/AEDT)</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="date_format" class="form-label">Date Format</label>
                                <select class="form-select" id="date_format" name="date_format">
                                    <option value="Y-m-d" <?php echo $preferences['date_format'] == 'Y-m-d' ? 'selected' : ''; ?>>YYYY-MM-DD (2024-12-31)</option>
                                    <option value="m/d/Y" <?php echo $preferences['date_format'] == 'm/d/Y' ? 'selected' : ''; ?>>MM/DD/YYYY (12/31/2024)</option>
                                    <option value="d/m/Y" <?php echo $preferences['date_format'] == 'd/m/Y' ? 'selected' : ''; ?>>DD/MM/YYYY (31/12/2024)</option>
                                    <option value="M j, Y" <?php echo $preferences['date_format'] == 'M j, Y' ? 'selected' : ''; ?>>Month DD, YYYY (Dec 31, 2024)</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="notifications_enabled" name="notifications_enabled" value="1" 
                                           <?php echo $preferences['notifications_enabled'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="notifications_enabled">
                                        Enable Email Notifications
                                    </label>
                                    <small class="form-text text-muted d-block">Receive email notifications for important system events</small>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Preferences
                            </button>
                        </form>
                    </div>
                    
                    <!-- Activity Tab -->
                    <div class="tab-pane fade" id="activity" role="tabpanel">
                        <h6><i class="fas fa-chart-line"></i> Activity Summary (Last 30 Days)</h6>
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="stats-mini-card">
                                    <div class="stats-number"><?php echo $activity_stats['active_days'] ?? 0; ?></div>
                                    <div class="stats-label">Active Days</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="stats-mini-card">
                                    <div class="stats-number"><?php echo $activity_stats['total_logins'] ?? 0; ?></div>
                                    <div class="stats-label">Total Logins</div>
                                </div>
                            </div>
                        </div>
                        
                        <h6><i class="fas fa-history"></i> Recent Activity</h6>
                        <?php if (!empty($recent_activities)): ?>
                        <div class="activity-log">
                            <?php foreach ($recent_activities as $activity): ?>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-<?php echo $activity['action'] == 'login' ? 'sign-in-alt' : 'user-edit'; ?>"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-text">
                                        <?php echo ucfirst($activity['action']); ?> action
                                    </div>
                                    <div class="activity-meta">
                                        <?php echo formatDateTime($activity['created_at']); ?> • 
                                        IP: <?php echo htmlspecialchars($activity['ip_address']); ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-3">
                            <i class="fas fa-history fa-2x text-muted mb-2"></i>
                            <p class="text-muted">No recent activity found</p>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($_SESSION['admin_role'] === 'super_admin'): ?>
                    <!-- System Settings Tab -->
                    <div class="tab-pane fade" id="system-settings" role="tabpanel">
                        <h6><i class="fas fa-cogs"></i> System Branding & Configuration</h6>
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="update_system_settings">
                            
                            <!-- System Identity -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h6 class="card-title mb-0">
                                        <i class="fas fa-tag"></i> System Identity
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="system_name" class="form-label">System Name</label>
                                                <input type="text" class="form-control" id="system_name" name="system_name" 
                                                       value="<?php echo htmlspecialchars($system_settings['system_name']['value'] ?? 'Event Attendance System'); ?>" required>
                                                <small class="form-text text-muted">Main system name displayed throughout the application</small>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="system_tagline" class="form-label">System Tagline</label>
                                                <input type="text" class="form-control" id="system_tagline" name="system_tagline" 
                                                       value="<?php echo htmlspecialchars($system_settings['system_tagline']['value'] ?? 'Foundation Day Event Management'); ?>">
                                                <small class="form-text text-muted">Short tagline for the login page</small>
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <div class="mb-3">
                                                <label for="system_description" class="form-label">System Description</label>
                                                <textarea class="form-control" id="system_description" name="system_description" rows="2"><?php echo htmlspecialchars($system_settings['system_description']['value'] ?? 'Manage events, track attendance, and generate comprehensive reports'); ?></textarea>
                                                <small class="form-text text-muted">Description displayed on the login page</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- System Logo -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h6 class="card-title mb-0">
                                        <i class="fas fa-image"></i> System Logo
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="system_logo" class="form-label">Upload New Logo</label>
                                                <input type="file" class="form-control" id="system_logo" name="system_logo" accept="image/*">
                                                <small class="form-text text-muted">Supported: JPG, PNG, GIF, SVG (Max: 5MB)</small>
                                            </div>
                                            <div class="form-check mb-3">
                                                <input type="checkbox" class="form-check-input" id="enable_logo" name="enable_logo" 
                                                       <?php echo ($system_settings['enable_logo']['value'] ?? '1') == '1' ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="enable_logo">
                                                    Enable Logo Display
                                                </label>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="text-center">
                                                <label class="form-label">Current Logo Preview</label>
                                                <div class="logo-preview p-3 border rounded">
                                                    <?php 
                                                    $current_logo = $system_settings['system_logo']['value'] ?? '';
                                                    if ($current_logo && file_exists(ABS_SYSTEM_LOGOS_PATH . $current_logo)): 
                                                    ?>
                                                        <img src="<?php echo BASE_URL . SYSTEM_LOGOS_PATH . htmlspecialchars($current_logo); ?>" 
                                                             alt="System Logo" class="img-fluid" style="max-height: 100px;">
                                                    <?php else: ?>
                                                        <div class="text-muted">
                                                            <i class="fas fa-image fa-3x mb-2"></i>
                                                            <p>No logo uploaded</p>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Appearance Settings -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h6 class="card-title mb-0">
                                        <i class="fas fa-palette"></i> Appearance Settings
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="login_background_color" class="form-label">Login Background Color</label>
                                                <div class="input-group">
                                                    <input type="color" class="form-control form-control-color" id="login_background_color" 
                                                           name="login_background_color" value="<?php echo htmlspecialchars($system_settings['login_background_color']['value'] ?? '#007bff'); ?>">
                                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($system_settings['login_background_color']['value'] ?? '#007bff'); ?>" readonly>
                                                </div>
                                                <small class="form-text text-muted">Background color for the login page</small>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="preview-card">
                                                <label class="form-label">Preview</label>
                                                <div class="login-preview" style="background-color: <?php echo htmlspecialchars($system_settings['login_background_color']['value'] ?? '#007bff'); ?>;">
                                                    <div class="preview-content text-white text-center p-3">
                                                        <i class="fas fa-calendar-check fa-2x mb-2"></i>
                                                        <h6><?php echo htmlspecialchars($system_settings['system_name']['value'] ?? 'Event Attendance System'); ?></h6>
                                                        <small><?php echo htmlspecialchars($system_settings['system_tagline']['value'] ?? 'Foundation Day Event Management'); ?></small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update System Settings
                            </button>
                        </form>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.profile-avatar {
    margin-bottom: 1rem;
}

.stats-mini {
    padding: 0.5rem;
}

.stats-mini .stats-number {
    font-size: 1.5rem;
    font-weight: bold;
    color: #007bff;
}

.stats-mini .stats-label {
    font-size: 0.8rem;
    color: #6c757d;
}

.stats-mini-card {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 1rem;
    text-align: center;
    margin-bottom: 1rem;
}

.stats-mini-card .stats-number {
    font-size: 2rem;
    font-weight: bold;
    color: #007bff;
    display: block;
}

.stats-mini-card .stats-label {
    color: #6c757d;
    font-size: 0.9rem;
}

.password-strength {
    height: 5px;
    border-radius: 3px;
    margin-top: 5px;
    transition: all 0.3s;
}

.password-strength.weak {
    background-color: #dc3545;
    width: 33%;
}

.password-strength.medium {
    background-color: #ffc107;
    width: 66%;
}

.password-strength.strong {
    background-color: #28a745;
    width: 100%;
}

.password-match.match {
    color: #28a745;
    font-size: 0.875rem;
    margin-top: 5px;
}

.password-match.no-match {
    color: #dc3545;
    font-size: 0.875rem;
    margin-top: 5px;
}

.activity-log {
    max-height: 400px;
    overflow-y: auto;
}

.activity-item {
    display: flex;
    align-items: center;
    padding: 0.75rem 0;
    border-bottom: 1px solid #e9ecef;
}

.activity-item:last-child {
    border-bottom: none;
}

.activity-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #f8f9fa;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 1rem;
    color: #007bff;
}

.activity-content {
    flex: 1;
}

.activity-text {
    font-weight: 500;
    margin-bottom: 0.25rem;
}

.activity-meta {
    font-size: 0.875rem;
    color: #6c757d;
}

.profile-photo, .profile-photo-large {
    transition: all 0.3s ease;
}

.profile-photo:hover, .profile-photo-large:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
}

.profile-avatar {
    position: relative;
}

.profile-photo-upload {
    border: 2px dashed #dee2e6;
    border-radius: 10px;
    padding: 20px;
    text-align: center;
    transition: all 0.3s ease;
}

.profile-photo-upload:hover {
    border-color: #007bff;
    background-color: #f8f9fa;
}

.profile-photo-upload input[type="file"] {
    opacity: 0;
    position: absolute;
    width: 100%;
    height: 100%;
    cursor: pointer;
}

.logo-preview {
    min-height: 120px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.login-preview {
    border-radius: 8px;
    min-height: 100px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.preview-card {
    background: #f8f9fa;
    padding: 1rem;
    border-radius: 8px;
}
</style>

<script>
// Password strength checker
document.getElementById('new_password').addEventListener('input', function() {
    const password = this.value;
    const strengthDiv = document.getElementById('password-strength');
    
    let strength = 0;
    if (password.length >= 6) strength++;
    if (password.match(/[a-z]/)) strength++;
    if (password.match(/[A-Z]/)) strength++;
    if (password.match(/[0-9]/)) strength++;
    if (password.match(/[^a-zA-Z0-9]/)) strength++;
    
    strengthDiv.className = 'password-strength';
    if (strength <= 2) {
        strengthDiv.classList.add('weak');
    } else if (strength <= 3) {
        strengthDiv.classList.add('medium');
    } else {
        strengthDiv.classList.add('strong');
    }
});

// Password match checker
document.getElementById('confirm_password').addEventListener('input', function() {
    const password = document.getElementById('new_password').value;
    const confirmPassword = this.value;
    const matchDiv = document.getElementById('password-match');
    
    if (confirmPassword.length > 0) {
        if (password === confirmPassword) {
            matchDiv.textContent = 'Passwords match ✓';
            matchDiv.className = 'password-match match';
        } else {
            matchDiv.textContent = 'Passwords do not match ✗';
            matchDiv.className = 'password-match no-match';
        }
    } else {
        matchDiv.textContent = '';
        matchDiv.className = 'password-match';
    }
});

// Form validation
function validatePasswordForm() {
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    
    if (newPassword !== confirmPassword) {
        alert('New passwords do not match!');
        return false;
    }
    
    if (newPassword.length < 6) {
        alert('New password must be at least 6 characters long!');
        return false;
    }
    
    return true;
}

// Auto-focus on tab content
document.querySelectorAll('a[data-bs-toggle="tab"]').forEach(function(tab) {
    tab.addEventListener('shown.bs.tab', function(e) {
        const target = e.target.getAttribute('href');
        const firstInput = document.querySelector(target + ' input[type="text"], ' + target + ' input[type="email"]');
        if (firstInput) {
            firstInput.focus();
        }
    });
});

// Profile photo preview
document.getElementById('profile_photo').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        // Validate file size (5MB)
        if (file.size > 5 * 1024 * 1024) {
            alert('File size too large. Maximum size is 5MB.');
            this.value = '';
            return;
        }
        
        // Validate file type
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        if (!allowedTypes.includes(file.type)) {
            alert('Invalid file type. Please upload JPG, PNG, or GIF images only.');
            this.value = '';
            return;
        }
        
        // Show preview (optional)
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.querySelector('.profile-photo-large');
            if (preview && preview.tagName === 'IMG') {
                preview.src = e.target.result;
            }
        };
        reader.readAsDataURL(file);
    }
});

// Color picker preview update
document.getElementById('login_background_color').addEventListener('change', function() {
    const color = this.value;
    const preview = document.querySelector('.login-preview');
    const textInput = this.parentElement.querySelector('input[type="text"]');
    
    if (preview) {
        preview.style.backgroundColor = color;
    }
    if (textInput) {
        textInput.value = color;
    }
});

// Logo preview
document.getElementById('system_logo').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        // Validate file size (5MB)
        if (file.size > 5 * 1024 * 1024) {
            alert('File size too large. Maximum size is 5MB.');
            this.value = '';
            return;
        }
        
        // Validate file type
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/svg+xml'];
        if (!allowedTypes.includes(file.type)) {
            alert('Invalid file type. Please upload JPG, PNG, GIF, or SVG files only.');
            this.value = '';
            return;
        }
        
        // Show preview
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.querySelector('.logo-preview');
            if (preview) {
                preview.innerHTML = '<img src="' + e.target.result + '" alt="Logo Preview" class="img-fluid" style="max-height: 100px;">';
            }
        };
        reader.readAsDataURL(file);
    }
});
</script>

<?php include '../includes/footer.php'; ?>
