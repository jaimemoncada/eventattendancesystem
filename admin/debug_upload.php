<?php
// Debug CSV Upload Issue
echo "<h2>CSV Upload Debug</h2>";

// Check if we're in the right location
echo "Current directory: " . getcwd() . "<br>";
echo "Script location: " . __FILE__ . "<br>";

// Include config to test paths
if (file_exists('../config/config.php')) {
    require_once '../config/config.php';
    echo "✅ Config loaded from admin directory<br>";
    
    // Check upload paths
    echo "UPLOAD_PATH: " . UPLOAD_PATH . "<br>";
    echo "CSV_PATH: " . CSV_PATH . "<br>";
    echo "BACKGROUND_PATH: " . BACKGROUND_PATH . "<br>";
    
    // Check if directories exist
    if (is_dir(CSV_PATH)) {
        echo "✅ CSV directory exists: " . realpath(CSV_PATH) . "<br>";
        if (is_writable(CSV_PATH)) {
            echo "✅ CSV directory is writable<br>";
        } else {
            echo "❌ CSV directory is not writable<br>";
        }
    } else {
        echo "❌ CSV directory does not exist: " . CSV_PATH . "<br>";
        echo "Attempting to create directory...<br>";
        if (mkdir(CSV_PATH, 0777, true)) {
            echo "✅ CSV directory created successfully<br>";
        } else {
            echo "❌ Failed to create CSV directory<br>";
        }
    }
    
    // Test form submission URL
    echo "<br><h3>Test Form Submission</h3>";
    echo "Current URL would be: " . BASE_URL . "admin/visitors.php<br>";
    
    // Show a simple test form
    echo '<form method="POST" action="visitors.php" enctype="multipart/form-data" style="border: 1px solid #ccc; padding: 10px; margin: 10px 0;">';
    echo '<input type="hidden" name="action" value="test_upload">';
    echo '<input type="file" name="csv_file" accept=".csv"><br><br>';
    echo '<button type="submit">Test Upload</button>';
    echo '</form>';
    
    // Handle test upload
    if ($_POST['action'] == 'test_upload') {
        echo "<h4>Upload Test Result:</h4>";
        if (isset($_FILES['csv_file'])) {
            echo "File info:<br>";
            echo "Name: " . $_FILES['csv_file']['name'] . "<br>";
            echo "Size: " . $_FILES['csv_file']['size'] . "<br>";
            echo "Error: " . $_FILES['csv_file']['error'] . "<br>";
            echo "Type: " . $_FILES['csv_file']['type'] . "<br>";
            echo "Temp: " . $_FILES['csv_file']['tmp_name'] . "<br>";
        } else {
            echo "No file uploaded<br>";
        }
    }
    
} else {
    echo "❌ Config file not found<br>";
}

echo "<br><a href='visitors.php'>← Back to Visitors</a>";
?>
