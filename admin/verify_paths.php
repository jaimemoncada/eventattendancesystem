<?php
// Verify New Upload Path Structure
echo "<h2>Upload Path Structure Verification</h2>";

require_once '../config/config.php';

echo "<h3>New Path Configuration:</h3>";
echo "<strong>Background Images:</strong> " . ABS_BACKGROUND_PATH . "<br>";
echo "<strong>CSV Files:</strong> " . ABS_CSV_PATH . "<br>";

echo "<h3>Directory Status:</h3>";

$directories = [
    'Admin Uploads Root' => 'C:\\xampp\\htdocs\\attendance\\admin\\uploads\\',
    'Background Images' => 'C:\\xampp\\htdocs\\attendance\\admin\\uploads\\backgrounds\\',
    'CSV Files' => 'C:\\xampp\\htdocs\\attendance\\admin\\uploads\\csv\\'
];

foreach ($directories as $name => $path) {
    $exists = is_dir($path);
    $writable = $exists && is_writable($path);
    
    echo "<div style='margin: 10px 0; padding: 10px; border: 1px solid #ddd; background: " . ($exists ? '#d4edda' : '#f8d7da') . ";'>";
    echo "<strong>$name:</strong><br>";
    echo "Path: <code>$path</code><br>";
    echo "Exists: " . ($exists ? '✅ Yes' : '❌ No') . "<br>";
    echo "Writable: " . ($writable ? '✅ Yes' : '❌ No') . "<br>";
    echo "</div>";
}

echo "<h3>Test File Creation:</h3>";

if ($_POST['test_create']) {
    // Test background directory
    $test_bg_file = ABS_BACKGROUND_PATH . 'test_bg_' . time() . '.txt';
    if (file_put_contents($test_bg_file, 'Test background file')) {
        echo "✅ Successfully created test file in backgrounds: $test_bg_file<br>";
        unlink($test_bg_file);
        echo "✅ Background test file cleaned up<br>";
    } else {
        echo "❌ Failed to create test file in backgrounds directory<br>";
    }
    
    // Test CSV directory
    $test_csv_file = ABS_CSV_PATH . 'test_csv_' . time() . '.txt';
    if (file_put_contents($test_csv_file, 'Test CSV file')) {
        echo "✅ Successfully created test file in CSV: $test_csv_file<br>";
        unlink($test_csv_file);
        echo "✅ CSV test file cleaned up<br>";
    } else {
        echo "❌ Failed to create test file in CSV directory<br>";
    }
}

echo '<form method="POST" style="margin: 20px 0;">';
echo '<button type="submit" name="test_create" value="1" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px;">Test File Creation</button>';
echo '</form>';

echo "<h3>URL Access:</h3>";
echo "When background images are uploaded, they will be accessible via:<br>";
echo "<code>" . BASE_URL . BACKGROUND_PATH . "filename.jpg</code><br>";
echo "Example: <code>http://localhost/attendance/admin/uploads/backgrounds/image123.jpg</code><br>";

echo "<br><div style='background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px;'>";
echo "<strong>Important Note:</strong><br>";
echo "Background images are now stored in the admin folder. Make sure your web server can serve files from this location.";
echo "</div>";

echo "<br><a href='events.php'>← Back to Events</a> | <a href='test_paths.php'>Path Details</a>";
?>
