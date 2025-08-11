<?php
// Enhanced Setup Checker and Auto-Installer
// This script helps diagnose and fix common deployment issues

session_start();

// Include config but handle errors gracefully
$config_loaded = false;
try {
    require_once 'config/config.php';
    $config_loaded = true;
} catch (Exception $e) {
    $config_error = $e->getMessage();
}

$errors = [];
$warnings = [];
$success = [];

// Check if we're in setup mode
$setup_mode = isset($_GET['setup']) && $_GET['setup'] === '1';
$auto_fix = isset($_GET['auto_fix']) && $_GET['auto_fix'] === '1';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance System - Setup Checker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        .setup-container { background: rgba(255,255,255,0.95); border-radius: 15px; padding: 30px; margin: 20px 0; }
        .status-good { color: #28a745; }
        .status-warning { color: #ffc107; }
        .status-error { color: #dc3545; }
        .check-item { padding: 10px; margin: 5px 0; border-radius: 5px; }
        .check-good { background: #d4edda; border-left: 4px solid #28a745; }
        .check-warning { background: #fff3cd; border-left: 4px solid #ffc107; }
        .check-error { background: #f8d7da; border-left: 4px solid #dc3545; }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-10">
                <div class="setup-container">
                    <h1 class="text-center mb-4">
                        <i class="fas fa-tools"></i> Attendance System Setup Checker
                    </h1>
                    
                    <?php if (!$config_loaded): ?>
                    <div class="alert alert-danger">
                        <h5><i class="fas fa-exclamation-triangle"></i> Configuration Error</h5>
                        <p>Config file could not be loaded: <?php echo htmlspecialchars($config_error); ?></p>
                    </div>
                    <?php else: ?>
                    
                    <!-- Environment Information -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5><i class="fas fa-server"></i> Environment Information</h5>
                        </div>
                        <div class="card-body">
                            <table class="table table-sm">
                                <tr><td><strong>Environment:</strong></td><td><?php echo $is_local ? 'Local Development' : 'Production/Online'; ?></td></tr>
                                <tr><td><strong>Host:</strong></td><td><?php echo $_SERVER['HTTP_HOST']; ?></td></tr>
                                <tr><td><strong>Base URL:</strong></td><td><?php echo BASE_URL; ?></td></tr>
                                <tr><td><strong>PHP Version:</strong></td><td><?php echo PHP_VERSION; ?></td></tr>
                                <tr><td><strong>Server Software:</strong></td><td><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></td></tr>
                                <tr><td><strong>Document Root:</strong></td><td><?php echo $_SERVER['DOCUMENT_ROOT']; ?></td></tr>
                            </table>
                        </div>
                    </div>

                    <!-- System Checks -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5><i class="fas fa-check-circle"></i> System Checks</h5>
                        </div>
                        <div class="card-body">
                            <?php
                            // Check PHP version
                            if (version_compare(PHP_VERSION, '7.4.0', '>=')) {
                                echo '<div class="check-item check-good"><i class="fas fa-check status-good"></i> PHP Version: ' . PHP_VERSION . ' (Good)</div>';
                            } else {
                                echo '<div class="check-item check-error"><i class="fas fa-times status-error"></i> PHP Version: ' . PHP_VERSION . ' (Requires 7.4+)</div>';
                                $errors[] = 'PHP version too old';
                            }

                            // Check required extensions
                            $required_extensions = ['mysqli', 'gd', 'json', 'session'];
                            foreach ($required_extensions as $ext) {
                                if (extension_loaded($ext)) {
                                    echo '<div class="check-item check-good"><i class="fas fa-check status-good"></i> Extension ' . $ext . ': Available</div>';
                                } else {
                                    echo '<div class="check-item check-error"><i class="fas fa-times status-error"></i> Extension ' . $ext . ': Missing</div>';
                                    $errors[] = "Missing PHP extension: $ext";
                                }
                            }

                            // Check file permissions
                            $write_paths = [
                                'admin/uploads/',
                                'admin/uploads/backgrounds/',
                                'admin/uploads/csv/',
                                'assets/photos/'
                            ];

                            foreach ($write_paths as $path) {
                                if (is_dir($path) && is_writable($path)) {
                                    echo '<div class="check-item check-good"><i class="fas fa-check status-good"></i> Directory ' . $path . ': Writable</div>';
                                } elseif (is_dir($path)) {
                                    echo '<div class="check-item check-warning"><i class="fas fa-exclamation-triangle status-warning"></i> Directory ' . $path . ': Not writable</div>';
                                    $warnings[] = "Directory not writable: $path";
                                } else {
                                    echo '<div class="check-item check-error"><i class="fas fa-times status-error"></i> Directory ' . $path . ': Missing</div>';
                                    $errors[] = "Missing directory: $path";
                                }
                            }
                            ?>
                        </div>
                    </div>

                    <!-- Database Check -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5><i class="fas fa-database"></i> Database Connection</h5>
                        </div>
                        <div class="card-body">
                            <?php
                            try {
                                $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
                                if ($conn->connect_error) {
                                    throw new Exception($conn->connect_error);
                                }
                                echo '<div class="check-item check-good"><i class="fas fa-check status-good"></i> Database connection successful</div>';
                                
                                // Check if tables exist
                                $tables = ['users', 'events', 'visitors', 'attendance'];
                                $missing_tables = [];
                                foreach ($tables as $table) {
                                    $result = $conn->query("SHOW TABLES LIKE '$table'");
                                    if ($result->num_rows > 0) {
                                        echo '<div class="check-item check-good"><i class="fas fa-check status-good"></i> Table ' . $table . ': Exists</div>';
                                    } else {
                                        echo '<div class="check-item check-error"><i class="fas fa-times status-error"></i> Table ' . $table . ': Missing</div>';
                                        $missing_tables[] = $table;
                                        $errors[] = "Missing table: $table";
                                    }
                                }
                                
                                if (!empty($missing_tables)) {
                                    echo '<div class="alert alert-warning mt-3">';
                                    echo '<h6>Database Setup Required</h6>';
                                    echo '<p>Some database tables are missing. You can:</p>';
                                    echo '<ul>';
                                    echo '<li>Import the SQL file from <code>database/attendance_system.sql</code></li>';
                                    echo '<li>Or use the automatic setup below</li>';
                                    echo '</ul>';
                                    echo '<a href="?auto_fix=1" class="btn btn-warning">Auto-Setup Database</a>';
                                    echo '</div>';
                                }
                                
                                $conn->close();
                            } catch (Exception $e) {
                                echo '<div class="check-item check-error"><i class="fas fa-times status-error"></i> Database connection failed: ' . htmlspecialchars($e->getMessage()) . '</div>';
                                $errors[] = 'Database connection failed';
                                
                                echo '<div class="alert alert-danger mt-3">';
                                echo '<h6>Database Configuration Help</h6>';
                                echo '<p>Please check your database settings in <code>config/config.php</code>:</p>';
                                echo '<ul>';
                                echo '<li>DB_HOST: ' . DB_HOST . '</li>';
                                echo '<li>DB_NAME: ' . DB_NAME . '</li>';
                                echo '<li>DB_USER: ' . DB_USER . '</li>';
                                echo '<li>DB_PASS: [Hidden]</li>';
                                echo '</ul>';
                                echo '</div>';
                            }
                            ?>
                        </div>
                    </div>

                    <!-- URL Test -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5><i class="fas fa-link"></i> URL Tests</h5>
                        </div>
                        <div class="card-body">
                            <?php
                            $test_urls = [
                                'index.php' => 'Main Page',
                                'login.php' => 'Login Page',
                                'checkin.php' => 'Check-in Page',
                                'admin/dashboard.php' => 'Admin Dashboard',
                                'assets/css/style.css' => 'CSS File'
                            ];

                            foreach ($test_urls as $url => $name) {
                                $full_url = BASE_URL . $url;
                                echo '<div class="check-item">';
                                echo '<i class="fas fa-external-link-alt"></i> ';
                                echo '<a href="' . $full_url . '" target="_blank">' . $name . '</a>';
                                echo ' → <small class="text-muted">' . $full_url . '</small>';
                                echo '</div>';
                            }
                            ?>
                        </div>
                    </div>

                    <!-- Auto-fix section -->
                    <?php if ($auto_fix): ?>
                    <div class="card mb-4">
                        <div class="card-header bg-warning">
                            <h5><i class="fas fa-wrench"></i> Auto-Fix in Progress...</h5>
                        </div>
                        <div class="card-body">
                            <?php
                            // Auto-create directories
                            $created_dirs = [];
                            foreach ($write_paths as $path) {
                                if (!is_dir($path)) {
                                    if (mkdir($path, 0755, true)) {
                                        $created_dirs[] = $path;
                                        echo '<div class="alert alert-success">Created directory: ' . $path . '</div>';
                                    }
                                }
                            }

                            // Auto-setup database
                            $sql_file = 'database/attendance_system.sql';
                            if (file_exists($sql_file)) {
                                try {
                                    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
                                    $sql_content = file_get_contents($sql_file);
                                    if ($conn->multi_query($sql_content)) {
                                        echo '<div class="alert alert-success">Database tables created successfully!</div>';
                                    }
                                    $conn->close();
                                } catch (Exception $e) {
                                    echo '<div class="alert alert-danger">Database setup failed: ' . htmlspecialchars($e->getMessage()) . '</div>';
                                }
                            }
                            ?>
                            <a href="?" class="btn btn-primary">Refresh Check</a>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Summary -->
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-clipboard-check"></i> Summary</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($errors)): ?>
                            <div class="alert alert-success">
                                <h5><i class="fas fa-check-circle"></i> System Ready!</h5>
                                <p>Your attendance system appears to be properly configured and ready to use.</p>
                                <a href="<?php echo BASE_URL; ?>" class="btn btn-success">Go to Main Page</a>
                                <a href="<?php echo BASE_URL; ?>admin/dashboard.php" class="btn btn-primary">Admin Dashboard</a>
                            </div>
                            <?php else: ?>
                            <div class="alert alert-danger">
                                <h5><i class="fas fa-exclamation-triangle"></i> Issues Found</h5>
                                <p>Please resolve the following issues:</p>
                                <ul>
                                    <?php foreach ($errors as $error): ?>
                                    <li><?php echo htmlspecialchars($error); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                                <?php if (!$auto_fix): ?>
                                <a href="?auto_fix=1" class="btn btn-warning">Try Auto-Fix</a>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($warnings)): ?>
                            <div class="alert alert-warning">
                                <h5><i class="fas fa-exclamation-triangle"></i> Warnings</h5>
                                <ul>
                                    <?php foreach ($warnings as $warning): ?>
                                    <li><?php echo htmlspecialchars($warning); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
