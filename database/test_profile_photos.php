<?php
require_once dirname(__DIR__) . '/config/config.php';
requireLogin();

echo "<h2>Profile Photo System Test</h2>";

// Test 1: Check if profile photos directory exists
echo "<h3>1. Directory Test</h3>";
if (is_dir(ABS_PROFILE_PHOTOS_PATH)) {
    echo "✅ Profile photos directory exists: " . ABS_PROFILE_PHOTOS_PATH . "<br>";
    echo "Directory is " . (is_writable(ABS_PROFILE_PHOTOS_PATH) ? "writable" : "not writable") . "<br>";
} else {
    echo "❌ Profile photos directory does not exist<br>";
}

// Test 2: Check database schema
echo "<h3>2. Database Schema Test</h3>";
try {
    $stmt = $pdo->query("DESCRIBE admin_users");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (in_array('profile_photo', $columns)) {
        echo "✅ profile_photo column exists in admin_users table<br>";
    } else {
        echo "❌ profile_photo column missing from admin_users table<br>";
    }
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
}

// Test 3: Check current user profile
echo "<h3>3. Current User Profile Test</h3>";
$stmt = $pdo->prepare("SELECT * FROM admin_users WHERE id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$user = $stmt->fetch();

if ($user) {
    echo "✅ User data loaded successfully<br>";
    echo "Profile photo: " . ($user['profile_photo'] ? $user['profile_photo'] : 'None') . "<br>";
    echo "User initials: " . getUserInitials($user['first_name'], $user['last_name'], $user['full_name']) . "<br>";
    
    // Test avatar generation
    echo "<h4>Avatar Preview:</h4>";
    echo getUserAvatar($user, '60px');
} else {
    echo "❌ Failed to load user data<br>";
}

// Test 4: List uploaded photos
echo "<h3>4. Uploaded Photos</h3>";
$photos = glob(ABS_PROFILE_PHOTOS_PATH . "profile_*");
if (!empty($photos)) {
    echo "✅ Found " . count($photos) . " uploaded profile photos:<br>";
    foreach ($photos as $photo) {
        $filename = basename($photo);
        $size = filesize($photo);
        echo "- " . $filename . " (" . number_format($size / 1024, 2) . " KB)<br>";
    }
} else {
    echo "⚠ No profile photos found<br>";
}

echo "<br><a href='../admin/profile.php'>Go to Profile Page</a>";
?>
