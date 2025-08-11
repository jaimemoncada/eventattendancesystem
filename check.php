<?php
/**
 * Configuration and Environment Checker
 * Use this to verify your installation is working properly
 */

// Check if config file exists
if (!file_exists('config/config.php')) {
    die('❌ Config file not found! Please ensure config/config.php exists.');
}

// Include config
require_once 'config/config.php';

echo "<h2>🔍 Environment & Configuration Check</h2>";

// Environment detection
$is_local = (
    $_SERVER['HTTP_HOST'] === 'localhost' || 
    $_SERVER['HTTP_HOST'] === '127.0.0.1' || 
    strpos($_SERVER['HTTP_HOST'], 'localhost:') === 0 ||
    strpos($_SERVER['HTTP_HOST'], '127.0.0.1:') === 0 ||
    $_SERVER['HTTP_HOST'] === 'xampp' ||
    strpos($_SERVER['SERVER_NAME'], '.local') !== false
);

echo "<h3>Environment Information:</h3>";
echo "<ul>";
echo "<li><strong>Host:</strong> " . $_SERVER['HTTP_HOST'] . "</li>";
echo "<li><strong>Server Name:</strong> " . $_SERVER['SERVER_NAME'] . "</li>";
echo "<li><strong>Environment:</strong> " . ($is_local ? "🏠 Local Development" : "🌐 Online Production") . "</li>";
echo "<li><strong>Protocol:</strong> " . (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? '🔒 HTTPS' : '🔓 HTTP') . "</li>";
echo "<li><strong>Auto-detected BASE_URL:</strong> " . BASE_URL . "</li>";
echo "</ul>";

// Database connection test
echo "<h3>Database Connection:</h3>";
try {
    $test_pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $test_pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Test query
    $stmt = $test_pdo->query("SELECT COUNT(*) as total FROM events");
    $result = $stmt->fetch();
    
    echo "<div style='color: green;'>✅ Database connection successful!</div>";
    echo "<ul>";
    echo "<li><strong>Host:</strong> " . DB_HOST . "</li>";
    echo "<li><strong>Database:</strong> " . DB_NAME . "</li>";
    echo "<li><strong>User:</strong> " . DB_USER . "</li>";
    echo "<li><strong>Events in database:</strong> " . $result['total'] . "</li>";
    echo "</ul>";
    
} catch(PDOException $e) {
    echo "<div style='color: red;'>❌ Database connection failed!</div>";
    echo "<p><strong>Error:</strong> " . $e->getMessage() . "</p>";
    echo "<p><strong>Check:</strong></p>";
    echo "<ul>";
    echo "<li>Database host: " . DB_HOST . "</li>";
    echo "<li>Database name: " . DB_NAME . "</li>";
    echo "<li>Database user: " . DB_USER . "</li>";
    echo "<li>Database password: " . (empty(DB_PASS) ? "(empty)" : "(set)") . "</li>";
    echo "</ul>";
}

// Directory permissions check
echo "<h3>Directory Permissions:</h3>";
$directories = [
    'admin/uploads/' => ABS_UPLOAD_PATH,
    'admin/uploads/backgrounds/' => ABS_BACKGROUND_PATH,
    'admin/uploads/csv/' => ABS_CSV_PATH,
    'admin/uploads/profile_photos/' => ABS_PROFILE_PHOTOS_PATH,
    'admin/uploads/system_logos/' => ABS_SYSTEM_LOGOS_PATH,
    'admin/uploads/event_logos/' => ABS_EVENT_LOGOS_PATH,
    'assets/photos/' => ABS_PHOTOS_PATH,
];

echo "<ul>";
foreach ($directories as $rel_path => $abs_path) {
    $exists = file_exists($abs_path);
    $writable = is_writable($abs_path);
    
    if ($exists && $writable) {
        echo "<li style='color: green;'>✅ $rel_path - OK</li>";
    } elseif ($exists && !$writable) {
        echo "<li style='color: orange;'>⚠️ $rel_path - Exists but not writable</li>";
    } else {
        echo "<li style='color: red;'>❌ $rel_path - Missing or not accessible</li>";
    }
}
echo "</ul>";

// PHP configuration
echo "<h3>PHP Configuration:</h3>";
echo "<ul>";
echo "<li><strong>PHP Version:</strong> " . PHP_VERSION . "</li>";
echo "<li><strong>Upload Max Filesize:</strong> " . ini_get('upload_max_filesize') . "</li>";
echo "<li><strong>Post Max Size:</strong> " . ini_get('post_max_size') . "</li>";
echo "<li><strong>Max Execution Time:</strong> " . ini_get('max_execution_time') . " seconds</li>";
echo "<li><strong>Memory Limit:</strong> " . ini_get('memory_limit') . "</li>";
echo "</ul>";

// Quick links
echo "<h3>Quick Links:</h3>";
echo "<ul>";
echo "<li><a href='" . BASE_URL . "'>🏠 Home Page</a></li>";
echo "<li><a href='" . BASE_URL . "login.php'>🔑 Admin Login</a></li>";
echo "<li><a href='" . BASE_URL . "admin/events.php'>📅 Events Management</a></li>";
echo "<li><a href='" . BASE_URL . "checkin.php'>✅ Check-in Page</a></li>";
echo "</ul>";

echo "<hr>";
echo "<p><small>💡 <strong>Tip:</strong> Delete this file (check.php) after verifying everything works correctly.</small></p>";
?>
