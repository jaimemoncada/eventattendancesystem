<?php
// Enhanced environment detection for smooth deployment
$is_local = (
    $_SERVER['HTTP_HOST'] === 'localhost' || 
    $_SERVER['HTTP_HOST'] === '127.0.0.1' || 
    strpos($_SERVER['HTTP_HOST'], 'localhost:') === 0 ||
    strpos($_SERVER['HTTP_HOST'], '127.0.0.1:') === 0 ||
    $_SERVER['HTTP_HOST'] === 'xampp' ||
    strpos($_SERVER['SERVER_NAME'], '.local') !== false ||
    strpos($_SERVER['HTTP_HOST'], '.test') !== false ||
    strpos($_SERVER['HTTP_HOST'], '.dev') !== false ||
    $_SERVER['HTTP_HOST'] === 'host.docker.internal'
);

// Enhanced error reporting for debugging (disable in production)
if ($is_local) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(E_ERROR | E_WARNING | E_PARSE);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
}

// Enhanced database configuration with multiple fallback options
if ($is_local) {
    // Local development settings (XAMPP/WAMP/MAMP)
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'attendance_system');
    define('DB_USER', 'root');
    define('DB_PASS', '');
} else {
    // Production/Online host settings with multiple detection methods
    
    // Method 1: Environment variables (recommended for modern hosting)
    if (getenv('DB_HOST') || $_ENV['DB_HOST'] ?? false) {
        define('DB_HOST', getenv('DB_HOST') ?: $_ENV['DB_HOST']);
        define('DB_NAME', getenv('DB_NAME') ?: $_ENV['DB_NAME']);
        define('DB_USER', getenv('DB_USER') ?: $_ENV['DB_USER']);
        define('DB_PASS', getenv('DB_PASS') ?: $_ENV['DB_PASS']);
    }
    // Method 2: Check for common hosting provider patterns
    elseif (file_exists($_SERVER['DOCUMENT_ROOT'] . '/.env')) {
        // Load .env file if exists
        $env_content = file_get_contents($_SERVER['DOCUMENT_ROOT'] . '/.env');
        $env_lines = explode("\n", $env_content);
        foreach ($env_lines as $line) {
            if (strpos($line, 'DB_') === 0 && strpos($line, '=') !== false) {
                list($key, $value) = explode('=', $line, 2);
                $value = trim($value, '"\'');
                if ($key === 'DB_HOST') define('DB_HOST', $value);
                elseif ($key === 'DB_NAME') define('DB_NAME', $value);
                elseif ($key === 'DB_USER') define('DB_USER', $value);
                elseif ($key === 'DB_PASS') define('DB_PASS', $value);
            }
        }
    }
    // Method 3: Manual configuration (fallback)
    else {
        define('DB_HOST', 'localhost'); // Usually 'localhost' for most hosts
        define('DB_NAME', 'your_database_name'); // Update with your actual database name
        define('DB_USER', 'your_database_user'); // Update with your database username
        define('DB_PASS', 'your_database_password'); // Update with your database password
    }
    
    // Alternative: Use environment variables if your host supports them
    // define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
    // define('DB_NAME', $_ENV['DB_NAME'] ?? 'attendance_system');
    // define('DB_USER', $_ENV['DB_USER'] ?? 'root');
    // define('DB_PASS', $_ENV['DB_PASS'] ?? '');
}

// Auto-detect base URL - Simplified and more reliable approach
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $_SERVER['SERVER_PORT'] == 443 ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];

// Get the directory path of the application
$script_dir = dirname($_SERVER['SCRIPT_NAME']);

// Handle different file locations (config/, admin/, root)
if (basename($script_dir) === 'config') {
    // Called from config directory - go up one level
    $app_path = dirname($script_dir);
} elseif (basename($script_dir) === 'admin') {
    // Called from admin directory - go up one level  
    $app_path = dirname($script_dir);
} else {
    // Called from root directory
    $app_path = $script_dir;
}

// Clean up path
$app_path = str_replace('\\', '/', $app_path);
if ($app_path === '/' || $app_path === '') {
    $app_path = '';
} else {
    $app_path = rtrim($app_path, '/');
}

// Build the base URL
$auto_base_url = $protocol . '://' . $host . $app_path . '/';

// Application configuration
define('BASE_URL', $auto_base_url);

// Debug information (remove in production)
if (isset($_GET['debug_url']) && $_GET['debug_url'] === '1') {
    echo "<div style='background:#f0f0f0;padding:10px;margin:10px;border:1px solid #ccc;'>";
    echo "<strong>URL Debug Information:</strong><br>";
    echo "Protocol: " . $protocol . "<br>";
    echo "Host: " . $host . "<br>";
    echo "Script Name: " . $_SERVER['SCRIPT_NAME'] . "<br>";
    echo "Script Dir: " . dirname($_SERVER['SCRIPT_NAME']) . "<br>";
    echo "App Path: " . $app_path . "<br>";
    echo "Final BASE_URL: " . BASE_URL . "<br>";
    echo "</div>";
}
define('UPLOAD_PATH', 'admin/uploads/');
define('BACKGROUND_PATH', 'admin/uploads/backgrounds/');
define('BACKGROUND_VIDEO_PATH', 'admin/uploads/backgrounds/');
define('CSV_PATH', 'admin/uploads/csv/');
define('PHOTOS_PATH', 'assets/photos/');
define('PROFILE_PHOTOS_PATH', 'admin/uploads/profile_photos/');

// Absolute paths for file operations
define('ABS_UPLOAD_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR);
define('ABS_BACKGROUND_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'backgrounds' . DIRECTORY_SEPARATOR);
define('ABS_BACKGROUND_VIDEO_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'backgrounds' . DIRECTORY_SEPARATOR);
define('ABS_CSV_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'csv' . DIRECTORY_SEPARATOR);
define('ABS_PHOTOS_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'photos' . DIRECTORY_SEPARATOR);

// Enhanced database connection with error handling
function getDBConnection() {
    static $connection = null;
    
    if ($connection === null) {
        try {
            $connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            
            if ($connection->connect_error) {
                throw new Exception("Database connection failed: " . $connection->connect_error);
            }
            
            // Set charset to prevent encoding issues
            $connection->set_charset("utf8");
            
        } catch (Exception $e) {
            // Log error for debugging
            error_log("Database connection error: " . $e->getMessage());
            
            // Show user-friendly error
            if (defined('BASE_URL')) {
                header("Location: " . BASE_URL . "setup_check.php?error=db_connection");
                exit();
            } else {
                die("Database connection error. Please check your configuration.");
            }
        }
    }
    
    return $connection;
}

// Auto-create necessary directories
function createDirectoriesIfNeeded() {
    $directories = [
        ABS_UPLOAD_PATH,
        ABS_BACKGROUND_PATH,
        ABS_CSV_PATH,
        ABS_PHOTOS_PATH,
        dirname(__DIR__) . DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'profile_photos' . DIRECTORY_SEPARATOR,
        dirname(__DIR__) . DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'event_logos' . DIRECTORY_SEPARATOR,
        dirname(__DIR__) . DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'system_logos' . DIRECTORY_SEPARATOR
    ];
    
    foreach ($directories as $dir) {
        if (!is_dir($dir)) {
            if (!mkdir($dir, 0755, true)) {
                error_log("Failed to create directory: " . $dir);
            }
        }
    }
}

// Call directory creation
createDirectoriesIfNeeded();
define('ABS_PROFILE_PHOTOS_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'profile_photos' . DIRECTORY_SEPARATOR);

// System logos path
define('SYSTEM_LOGOS_PATH', 'admin/uploads/system_logos/');
define('ABS_SYSTEM_LOGOS_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'system_logos' . DIRECTORY_SEPARATOR);

// Event logos path
define('EVENT_LOGOS_PATH', 'admin/uploads/event_logos/');
define('ABS_EVENT_LOGOS_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'event_logos' . DIRECTORY_SEPARATOR);

// Session configuration
session_start();

// Database connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Helper functions
function redirect($url) {
    // Handle different URL formats
    if (strpos($url, 'http://') === 0 || strpos($url, 'https://') === 0) {
        // Full URL provided
        header("Location: " . $url);
    } elseif (strpos($url, '/') === 0) {
        // Absolute path provided - use with base URL
        header("Location: " . rtrim(BASE_URL, '/') . $url);
    } else {
        // Relative path provided - append to base URL
        header("Location: " . BASE_URL . ltrim($url, '/'));
    }
    exit();
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function isLoggedIn() {
    return isset($_SESSION['admin_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        redirect('login.php');
    }
}

function formatDateTime($datetime) {
    return date('M d, Y h:i A', strtotime($datetime));
}

function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) {
        return 'Just now';
    } elseif ($time < 3600) {
        $minutes = floor($time / 60);
        return $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
    } elseif ($time < 86400) {
        $hours = floor($time / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($time < 2592000) {
        $days = floor($time / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        return date('M j, Y', strtotime($datetime));
    }
}

function logUserActivity($user_id, $action, $ip_address = null, $user_agent = null) {
    global $pdo;
    
    if (!$ip_address) {
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    }
    
    if (!$user_agent) {
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    }
    
    try {
        $stmt = $pdo->prepare("INSERT INTO user_activity_log (user_id, action, ip_address, user_agent) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $action, $ip_address, $user_agent]);
    } catch (Exception $e) {
        // Silently fail to avoid breaking the application
        error_log("Failed to log user activity: " . $e->getMessage());
    }
}

function getUserInitials($first_name, $last_name, $full_name = null) {
    if ($first_name && $last_name) {
        return strtoupper(substr($first_name, 0, 1) . substr($last_name, 0, 1));
    } elseif ($full_name) {
        $names = explode(' ', trim($full_name));
        if (count($names) >= 2) {
            return strtoupper(substr($names[0], 0, 1) . substr($names[1], 0, 1));
        } else {
            return strtoupper(substr($names[0], 0, 2));
        }
    }
    return 'U'; // Default fallback
}

function getUserAvatar($user, $size = '120px', $css_class = '') {
    $initials = getUserInitials($user['first_name'], $user['last_name'], $user['full_name'] ?? null);
    
    if ($user['profile_photo'] && file_exists(ABS_PROFILE_PHOTOS_PATH . $user['profile_photo'])) {
        return '<img src="' . BASE_URL . PROFILE_PHOTOS_PATH . htmlspecialchars($user['profile_photo']) . '" 
                     alt="Profile Photo" 
                     class="profile-photo rounded-circle ' . $css_class . '"
                     style="width: ' . $size . '; height: ' . $size . '; object-fit: cover;">';
    } else {
        return '<div class="default-avatar rounded-circle ' . $css_class . '"
                     style="width: ' . $size . '; height: ' . $size . ';">
                    <span class="avatar-initials">' . $initials . '</span>
                </div>';
    }
}

function createUploadDir($path) {
    if (!file_exists($path)) {
        mkdir($path, 0777, true);
    }
}

// System settings functions
function getSystemSetting($key, $default = '') {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetchColumn();
        return $result !== false ? $result : $default;
    } catch (Exception $e) {
        return $default;
    }
}

function updateSystemSetting($key, $value) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("UPDATE system_settings SET setting_value = ?, updated_at = NOW() WHERE setting_key = ?");
        return $stmt->execute([$value, $key]);
    } catch (Exception $e) {
        return false;
    }
}

function getAllSystemSettings() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT setting_key, setting_value, setting_type, description FROM system_settings ORDER BY setting_key");
        $settings = [];
        while ($row = $stmt->fetch()) {
            $settings[$row['setting_key']] = [
                'value' => $row['setting_value'],
                'type' => $row['setting_type'],
                'description' => $row['description']
            ];
        }
        return $settings;
    } catch (Exception $e) {
        return [];
    }
}

// Create upload directories using absolute paths
createUploadDir(ABS_BACKGROUND_PATH);
createUploadDir(ABS_CSV_PATH);
createUploadDir(ABS_PHOTOS_PATH);
createUploadDir(ABS_SYSTEM_LOGOS_PATH);
createUploadDir(ABS_EVENT_LOGOS_PATH);
?>
