<?php
require_once dirname(__DIR__) . '/config/config.php';

try {
    echo "Adding profile_photo column to admin_users table...<br>";
    try {
        $pdo->exec("ALTER TABLE admin_users ADD COLUMN profile_photo VARCHAR(255) NULL AFTER phone");
        echo "✓ Added profile_photo column<br>";
    } catch (PDOException $e) {
        echo "⚠ profile_photo column already exists<br>";
    }

    // Create profile photos directory
    $profile_photos_dir = dirname(__DIR__) . '/admin/uploads/profile_photos/';
    if (!is_dir($profile_photos_dir)) {
        if (mkdir($profile_photos_dir, 0755, true)) {
            echo "✓ Created profile_photos directory<br>";
        } else {
            echo "❌ Failed to create profile_photos directory<br>";
        }
    } else {
        echo "⚠ profile_photos directory already exists<br>";
    }

    echo "<br><strong>✅ Profile photo setup completed successfully!</strong><br>";
    echo "<br><a href='../admin/profile.php'>Go to Profile Page</a><br>";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}
?>
