<?php
require_once 'config/config.php';

$page_title = 'Login - Event Attendance System';
$hide_navbar = true;

// Get system settings for branding
$system_name = getSystemSetting('system_name', 'Event Attendance System');
$system_tagline = getSystemSetting('system_tagline', 'Foundation Day Event Management');
$system_description = getSystemSetting('system_description', 'Manage events, track attendance, and generate comprehensive reports');
$system_logo = getSystemSetting('system_logo', '');
$enable_logo = getSystemSetting('enable_logo', '1');
$login_background_color = getSystemSetting('login_background_color', '#007bff');

// Update page title with system name
$page_title = 'Login - ' . $system_name;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    
    $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE username = ? AND status = 'active'");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['admin_id'] = $user['id'];
        $_SESSION['admin_username'] = $user['username'];
        $_SESSION['admin_name'] = ($user['first_name'] && $user['last_name']) 
            ? $user['first_name'] . ' ' . $user['last_name'] 
            : $user['full_name'];
        $_SESSION['admin_role'] = $user['role'];
        $_SESSION['admin_email'] = $user['email'];
        
        // Update last login time
        $update_stmt = $pdo->prepare("UPDATE admin_users SET last_login = NOW() WHERE id = ?");
        $update_stmt->execute([$user['id']]);
        
        // Log login activity
        logUserActivity($user['id'], 'login');
        
        redirect('admin/dashboard.php');
    } else {
        $_SESSION['message'] = 'Invalid username or password';
        $_SESSION['message_type'] = 'danger';
    }
}

include 'includes/header.php';
?>

<div class="container-fluid">
    <div class="row min-vh-100">
        <div class="col-md-6 d-flex align-items-center justify-content-center" style="background-color: <?php echo htmlspecialchars($login_background_color); ?>;">
            <div class="text-center text-white">
                <?php if ($enable_logo == '1' && $system_logo && file_exists(ABS_SYSTEM_LOGOS_PATH . $system_logo)): ?>
                    <img src="<?php echo BASE_URL . SYSTEM_LOGOS_PATH . htmlspecialchars($system_logo); ?>" 
                         alt="<?php echo htmlspecialchars($system_name); ?>" 
                         class="img-fluid mb-4" 
                         style="max-height: 120px;">
                <?php else: ?>
                    <i class="fas fa-calendar-check fa-5x mb-4"></i>
                <?php endif; ?>
                <h2><?php echo htmlspecialchars($system_name); ?></h2>
                <p class="lead"><?php echo htmlspecialchars($system_tagline); ?></p>
                <p><?php echo htmlspecialchars($system_description); ?></p>
            </div>
        </div>
        
        <div class="col-md-6 d-flex align-items-center justify-content-center">
            <div class="w-100" style="max-width: 400px;">
                <div class="card shadow">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <h3>Administrator Login</h3>
                            <p class="text-muted">Sign in to <?php echo htmlspecialchars($system_name); ?></p>
                        </div>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-user"></i>
                                    </span>
                                    <input type="text" class="form-control" id="username" name="username" required>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label for="password" class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-lock"></i>
                                    </span>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100 mb-3">
                                <i class="fas fa-sign-in-alt"></i> Sign In
                            </button>
                        </form>
                        
                        <div class="text-center">
                            <small class="text-muted">
                                Default credentials: admin / password<br>
                                <span class="text-info">Super Admin can manage users after login</span>
                            </small>
                        </div>
                    </div>
                </div>
                
                <!-- Copyright Footer - Hidden -->
                <?php /* 
                <div class="text-center mt-4">
                    <small class="text-muted">
                        © 2025 <?php echo htmlspecialchars($system_name); ?>. Powered by Advance Information Technology Services
                    </small>
                </div>
                */ ?>
            </div>
        </div>
    </div>
</div>

<?php 
$hide_footer_copyright = true; // Hide copyright on login page
include 'includes/footer.php'; 
?>
