<?php
/**
 * Auto-Configuration Setup for Online Hosting
 * 
 * INSTRUCTIONS FOR ONLINE HOST DEPLOYMENT:
 * 
 * 1. Upload all files to your web hosting account
 * 2. Create a MySQL database through your hosting control panel
 * 3. Update the database settings below with your host's details
 * 4. Import the database file: database/attendance_system.sql
 * 5. Set file permissions for upload directories (chmod 755 or 777)
 * 6. Delete this file for security
 */

// =============================================================================
// DATABASE CONFIGURATION FOR ONLINE HOST
// =============================================================================
// Update these values with your hosting provider's database details:

$online_db_config = [
    'host' => 'localhost',                    // Usually 'localhost' for most hosts
    'database' => 'your_database_name',       // Your database name from hosting panel
    'username' => 'your_database_user',       // Your database username
    'password' => 'your_database_password',   // Your database password
];

// =============================================================================
// AUTO-UPDATE CONFIG FILE
// =============================================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_config'])) {
    $host = trim($_POST['db_host']);
    $database = trim($_POST['db_name']);
    $username = trim($_POST['db_user']);
    $password = trim($_POST['db_pass']);
    
    // Read current config file
    $config_file = __DIR__ . '/config/config.php';
    $config_content = file_get_contents($config_file);
    
    // Update database settings
    $config_content = preg_replace("/define\('DB_HOST', '[^']*'\);/", "define('DB_HOST', '$host');", $config_content);
    $config_content = preg_replace("/define\('DB_NAME', '[^']*'\);/", "define('DB_NAME', '$database');", $config_content);
    $config_content = preg_replace("/define\('DB_USER', '[^']*'\);/", "define('DB_USER', '$username');", $config_content);
    $config_content = preg_replace("/define\('DB_PASS', '[^']*'\);/", "define('DB_PASS', '$password');", $config_content);
    
    // Write updated config
    if (file_put_contents($config_file, $config_content)) {
        $success_message = "Configuration updated successfully! Please test your database connection.";
    } else {
        $error_message = "Error updating configuration file. Please check file permissions.";
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance System - Setup</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0"><i class="fas fa-cog me-2"></i>Attendance System Setup</h4>
                    </div>
                    <div class="card-body">
                        
                        <?php if (isset($success_message)): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($error_message)): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="alert alert-info">
                            <h6><i class="fas fa-info-circle me-2"></i>Setup Instructions:</h6>
                            <ol class="mb-0">
                                <li>Create a MySQL database in your hosting control panel</li>
                                <li>Note down the database details (name, username, password)</li>
                                <li>Fill in the form below with your database details</li>
                                <li>Import the SQL file: <code>database/attendance_system.sql</code></li>
                                <li>Set upload folder permissions (chmod 755 or 777)</li>
                                <li>Delete this setup file for security</li>
                            </ol>
                        </div>
                        
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="db_host" class="form-label">Database Host</label>
                                        <input type="text" class="form-control" id="db_host" name="db_host" value="localhost" required>
                                        <small class="form-text text-muted">Usually 'localhost' for most hosting providers</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="db_name" class="form-label">Database Name</label>
                                        <input type="text" class="form-control" id="db_name" name="db_name" placeholder="your_database_name" required>
                                        <small class="form-text text-muted">The database name from your hosting panel</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="db_user" class="form-label">Database Username</label>
                                        <input type="text" class="form-control" id="db_user" name="db_user" placeholder="your_username" required>
                                        <small class="form-text text-muted">Your database username</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="db_pass" class="form-label">Database Password</label>
                                        <input type="password" class="form-control" id="db_pass" name="db_pass" placeholder="your_password">
                                        <small class="form-text text-muted">Your database password</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" name="update_config" class="btn btn-primary btn-lg">
                                    <i class="fas fa-save me-2"></i>Update Configuration
                                </button>
                            </div>
                        </form>
                        
                        <hr>
                        
                        <div class="text-center">
                            <h6>Current Environment Detection:</h6>
                            <p class="mb-1"><strong>Host:</strong> <?php echo $_SERVER['HTTP_HOST']; ?></p>
                            <p class="mb-1"><strong>Server Name:</strong> <?php echo $_SERVER['SERVER_NAME']; ?></p>
                            <p class="mb-1"><strong>Detected Environment:</strong> 
                                <span class="badge bg-<?php echo (
                                    $_SERVER['HTTP_HOST'] === 'localhost' || 
                                    $_SERVER['HTTP_HOST'] === '127.0.0.1' || 
                                    strpos($_SERVER['HTTP_HOST'], 'localhost:') === 0
                                ) ? 'warning">Local Development' : 'success">Online Production'; ?>
                                </span>
                            </p>
                        </div>
                        
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
