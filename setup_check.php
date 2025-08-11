<?php
// Setup verification script
echo "<h2>Event Attendance System - Setup Verification</h2>";
echo "<p>Checking system configuration and file paths...</p>";

// Check if config file exists and can be loaded
if (file_exists('config/config.php')) {
    echo "✅ Config file found at: config/config.php<br>";
    
    try {
        require_once 'config/config.php';
        echo "✅ Config file loaded successfully<br>";
        echo "✅ Database settings: " . DB_HOST . "/" . DB_NAME . "<br>";
        
        // Test database connection
        $stmt = $pdo->query("SELECT 1");
        echo "✅ Database connection successful<br>";
        
        // Check if tables exist
        $tables = ['admin_users', 'events', 'visitors', 'event_attendance'];
        $table_count = 0;
        foreach ($tables as $table) {
            try {
                $stmt = $pdo->query("SELECT COUNT(*) FROM $table");
                $count = $stmt->fetchColumn();
                echo "✅ Table '$table' exists ($count records)<br>";
                $table_count++;
            } catch (Exception $e) {
                echo "❌ Table '$table' missing - Please import database/attendance_system.sql<br>";
            }
        }
        
        // Check upload directories
        $dirs = [
            'uploads/' => 'Main uploads directory',
            BACKGROUND_PATH => 'Background images (relative)',
            CSV_PATH => 'CSV uploads (relative)'
        ];
        foreach ($dirs as $dir => $desc) {
            if (is_dir($dir)) {
                echo "✅ Directory '$dir' exists ($desc)<br>";
            } else {
                echo "❌ Directory '$dir' missing ($desc)<br>";
            }
        }
        
        // Check absolute paths
        echo "<br><strong>Absolute Paths:</strong><br>";
        $abs_dirs = [
            ABS_BACKGROUND_PATH => 'Background images (absolute)',
            ABS_CSV_PATH => 'CSV uploads (absolute)'
        ];
        foreach ($abs_dirs as $dir => $desc) {
            if (is_dir($dir)) {
                echo "✅ Directory '$dir' exists ($desc)<br>";
                echo "&nbsp;&nbsp;&nbsp;Writable: " . (is_writable($dir) ? '✅' : '❌') . "<br>";
            } else {
                echo "❌ Directory '$dir' missing ($desc)<br>";
            }
        }
        
        // Check admin default user
        try {
            $stmt = $pdo->query("SELECT COUNT(*) FROM admin_users WHERE username = 'admin'");
            $admin_exists = $stmt->fetchColumn();
            if ($admin_exists) {
                echo "✅ Default admin user exists (username: admin)<br>";
            } else {
                echo "⚠️ Default admin user not found<br>";
            }
        } catch (Exception $e) {
            echo "⚠️ Could not check admin user<br>";
        }
        
        if ($table_count == 4) {
            echo "<br><strong>🎉 System Ready!</strong><br>";
            echo "<div style='margin: 10px 0; padding: 10px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 5px;'>";
            echo "<strong>Quick Start:</strong><br>";
            echo "1. <a href='login.php' style='color: #007bff;'>Admin Login</a> (username: admin, password: admin123)<br>";
            echo "2. <a href='checkin.php' style='color: #007bff;'>Check-in Page</a><br>";
            echo "3. <a href='admin/dashboard.php' style='color: #007bff;'>Admin Dashboard</a> (after login)<br>";
            echo "</div>";
        } else {
            echo "<br><strong>⚠️ Setup Incomplete</strong><br>";
            echo "Please import the database file: database/attendance_system.sql<br>";
        }
        
    } catch (Exception $e) {
        echo "❌ Database error: " . $e->getMessage() . "<br>";
        echo "<strong>Next steps:</strong><br>";
        echo "1. Make sure XAMPP MySQL is running<br>";
        echo "2. Import database/attendance_system.sql in phpMyAdmin<br>";
        echo "3. Check database credentials in config/config.php<br>";
    }
    
} else {
    echo "❌ Config file not found at: config/config.php<br>";
    echo "Please ensure the file structure is correct.<br>";
}

echo "<br><hr><small>Path Structure Check:</small><br>";
$expected_files = [
    'index.php' => 'Main entry point',
    'login.php' => 'Admin login',
    'checkin.php' => 'Check-in/out page',
    'config/config.php' => 'Configuration file',
    'admin/dashboard.php' => 'Admin dashboard',
    'includes/header.php' => 'Header template',
    'includes/footer.php' => 'Footer template'
];

foreach ($expected_files as $file => $desc) {
    if (file_exists($file)) {
        echo "✅ $file ($desc)<br>";
    } else {
        echo "❌ $file missing ($desc)<br>";
    }
}
?>
