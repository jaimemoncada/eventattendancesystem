<?php
// Test Upload Paths
echo "<h2>Upload Path Verification</h2>";

require_once '../config/config.php';

echo "<h3>Path Configuration:</h3>";
echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
echo "<tr><th>Constant</th><th>Value</th><th>Absolute Path</th><th>Exists</th><th>Writable</th></tr>";

$paths = [
    'BACKGROUND_PATH' => [BACKGROUND_PATH, ABS_BACKGROUND_PATH],
    'CSV_PATH' => [CSV_PATH, ABS_CSV_PATH],
    'UPLOAD_PATH' => [UPLOAD_PATH, ABS_UPLOAD_PATH]
];

foreach ($paths as $name => $pathData) {
    $relative = $pathData[0];
    $absolute = $pathData[1];
    $exists = is_dir($absolute) ? '✅' : '❌';
    $writable = is_dir($absolute) && is_writable($absolute) ? '✅' : '❌';
    
    echo "<tr>";
    echo "<td><strong>$name</strong></td>";
    echo "<td>$relative</td>";
    echo "<td>$absolute</td>";
    echo "<td>$exists</td>";
    echo "<td>$writable</td>";
    echo "</tr>";
}

echo "</table>";

echo "<h3>Expected Background Image Path:</h3>";
echo "<code>C:\\xampp\\htdocs\\attendance\\admin\\uploads\\backgrounds\\</code><br>";
echo "<strong>Actual Background Path:</strong> <code>" . ABS_BACKGROUND_PATH . "</code><br>";

if (ABS_BACKGROUND_PATH === 'C:\\xampp\\htdocs\\attendance\\admin\\uploads\\backgrounds\\') {
    echo "✅ <strong>Path matches expected location!</strong><br>";
} else {
    echo "⚠️ Path doesn't match. Checking if functionally equivalent...<br>";
    $expected = realpath('C:\\xampp\\htdocs\\attendance\\admin\\uploads\\backgrounds\\');
    $actual = realpath(ABS_BACKGROUND_PATH);
    if ($expected === $actual) {
        echo "✅ <strong>Paths are functionally equivalent!</strong><br>";
    } else {
        echo "❌ <strong>Paths are different!</strong><br>";
        echo "Expected: $expected<br>";
        echo "Actual: $actual<br>";
    }
}

echo "<h3>Test Upload:</h3>";
if ($_POST['test_path']) {
    $test_file = ABS_BACKGROUND_PATH . 'test_' . time() . '.txt';
    if (file_put_contents($test_file, 'Test content')) {
        echo "✅ Successfully created test file: $test_file<br>";
        unlink($test_file);
        echo "✅ Test file cleaned up<br>";
    } else {
        echo "❌ Failed to create test file<br>";
    }
}

echo '<form method="POST">';
echo '<button type="submit" name="test_path" value="1">Test File Creation</button>';
echo '</form>';

echo "<br><a href='events.php'>← Back to Events</a>";
?>
