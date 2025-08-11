<?php
require_once dirname(__DIR__) . '/config/config.php';

try {
    echo "Creating user_preferences table...<br>";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user_preferences (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            timezone VARCHAR(50) DEFAULT 'UTC',
            date_format VARCHAR(20) DEFAULT 'Y-m-d',
            notifications_enabled TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES admin_users(id) ON DELETE CASCADE,
            UNIQUE KEY unique_user_preferences (user_id)
        )
    ");
    echo "✓ user_preferences table created<br>";

    echo "Creating user_activity_log table...<br>";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user_activity_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            action VARCHAR(50) NOT NULL,
            ip_address VARCHAR(45),
            user_agent TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES admin_users(id) ON DELETE CASCADE,
            INDEX idx_user_action (user_id, action),
            INDEX idx_created_at (created_at)
        )
    ");
    echo "✓ user_activity_log table created<br>";

    echo "Adding columns to admin_users table...<br>";
    try {
        $pdo->exec("ALTER TABLE admin_users ADD COLUMN first_name VARCHAR(100) AFTER username");
        echo "✓ Added first_name column<br>";
    } catch (PDOException $e) {
        echo "⚠ first_name column already exists<br>";
    }

    try {
        $pdo->exec("ALTER TABLE admin_users ADD COLUMN last_name VARCHAR(100) AFTER first_name");
        echo "✓ Added last_name column<br>";
    } catch (PDOException $e) {
        echo "⚠ last_name column already exists<br>";
    }

    try {
        $pdo->exec("ALTER TABLE admin_users ADD COLUMN phone VARCHAR(20) AFTER email");
        echo "✓ Added phone column<br>";
    } catch (PDOException $e) {
        echo "⚠ phone column already exists<br>";
    }

    try {
        $pdo->exec("ALTER TABLE admin_users ADD COLUMN last_login TIMESTAMP NULL AFTER status");
        echo "✓ Added last_login column<br>";
    } catch (PDOException $e) {
        echo "⚠ last_login column already exists<br>";
    }

    echo "Updating existing admin user names...<br>";
    $stmt = $pdo->prepare("
        UPDATE admin_users 
        SET 
            first_name = CASE 
                WHEN LOCATE(' ', full_name) > 0 THEN SUBSTRING(full_name, 1, LOCATE(' ', full_name) - 1)
                ELSE full_name
            END,
            last_name = CASE 
                WHEN LOCATE(' ', full_name) > 0 THEN SUBSTRING(full_name, LOCATE(' ', full_name) + 1)
                ELSE ''
            END
        WHERE (first_name IS NULL OR first_name = '') AND full_name IS NOT NULL
    ");
    $stmt->execute();
    echo "✓ Updated " . $stmt->rowCount() . " user records<br>";

    echo "<br><strong>✅ All database updates completed successfully!</strong><br>";
    echo "<br><a href='../admin/profile.php'>Go to Profile Page</a><br>";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}
?>
