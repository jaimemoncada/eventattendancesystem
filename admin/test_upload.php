<?php
// Comprehensive CSV Upload Test
echo "<h2>CSV Upload Troubleshooting</h2>";

// Check PHP configuration
echo "<h3>PHP Configuration</h3>";
echo "upload_max_filesize: " . ini_get('upload_max_filesize') . "<br>";
echo "post_max_size: " . ini_get('post_max_size') . "<br>";
echo "max_file_uploads: " . ini_get('max_file_uploads') . "<br>";
echo "file_uploads: " . (ini_get('file_uploads') ? 'Enabled' : 'Disabled') . "<br>";

// Include config
if (file_exists('../config/config.php')) {
    require_once '../config/config.php';
    echo "<h3>Paths</h3>";
    echo "BASE_URL: " . BASE_URL . "<br>";
    echo "CSV_PATH: " . CSV_PATH . "<br>";
    echo "Absolute CSV Path: " . realpath('../' . CSV_PATH) . "<br>";
    
    // Check directory permissions
    $csv_dir = '../' . CSV_PATH;
    if (is_dir($csv_dir)) {
        echo "CSV Directory exists: ✅<br>";
        echo "CSV Directory writable: " . (is_writable($csv_dir) ? '✅' : '❌') . "<br>";
    } else {
        echo "CSV Directory exists: ❌<br>";
        if (mkdir($csv_dir, 0777, true)) {
            echo "Created CSV Directory: ✅<br>";
        } else {
            echo "Failed to create CSV Directory: ❌<br>";
        }
    }
}

echo "<h3>Test Upload Form</h3>";
echo '<form method="POST" action="" enctype="multipart/form-data" style="border: 1px solid #ddd; padding: 20px; background: #f9f9f9;">';
echo '<p>Select a CSV file to test upload:</p>';
echo '<input type="file" name="test_csv" accept=".csv" required><br><br>';
echo '<button type="submit" name="test_upload">Test Upload</button>';
echo '</form>';

if (isset($_POST['test_upload'])) {
    echo "<h3>Upload Test Results</h3>";
    
    if (isset($_FILES['test_csv'])) {
        $file = $_FILES['test_csv'];
        
        echo "<h4>File Information:</h4>";
        echo "Original name: " . $file['name'] . "<br>";
        echo "Size: " . $file['size'] . " bytes<br>";
        echo "Type: " . $file['type'] . "<br>";
        echo "Temp location: " . $file['tmp_name'] . "<br>";
        echo "Error code: " . $file['error'] . "<br>";
        
        // Decode error
        switch ($file['error']) {
            case UPLOAD_ERR_OK:
                echo "Upload status: ✅ No errors<br>";
                break;
            case UPLOAD_ERR_INI_SIZE:
                echo "Upload status: ❌ File exceeds upload_max_filesize<br>";
                break;
            case UPLOAD_ERR_FORM_SIZE:
                echo "Upload status: ❌ File exceeds MAX_FILE_SIZE<br>";
                break;
            case UPLOAD_ERR_PARTIAL:
                echo "Upload status: ❌ File only partially uploaded<br>";
                break;
            case UPLOAD_ERR_NO_FILE:
                echo "Upload status: ❌ No file was uploaded<br>";
                break;
            case UPLOAD_ERR_NO_TMP_DIR:
                echo "Upload status: ❌ Missing a temporary folder<br>";
                break;
            case UPLOAD_ERR_CANT_WRITE:
                echo "Upload status: ❌ Failed to write file to disk<br>";
                break;
            case UPLOAD_ERR_EXTENSION:
                echo "Upload status: ❌ File upload stopped by extension<br>";
                break;
            default:
                echo "Upload status: ❌ Unknown error<br>";
                break;
        }
        
        if ($file['error'] == UPLOAD_ERR_OK) {
            // Try to move the file
            $target_dir = '../uploads/csv/';
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            $target_file = $target_dir . 'test_' . uniqid() . '.csv';
            
            if (move_uploaded_file($file['tmp_name'], $target_file)) {
                echo "File moved successfully to: " . $target_file . "<br>";
                
                // Try to read the file
                if (($handle = fopen($target_file, 'r')) !== FALSE) {
                    echo "<h4>File Contents (first 5 rows):</h4>";
                    echo "<pre>";
                    $row = 0;
                    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE && $row < 5) {
                        echo "Row " . ($row + 1) . ": " . implode(" | ", $data) . "\n";
                        $row++;
                    }
                    echo "</pre>";
                    fclose($handle);
                } else {
                    echo "❌ Could not read uploaded file<br>";
                }
                
                // Clean up test file
                unlink($target_file);
                echo "Test file cleaned up.<br>";
            } else {
                echo "❌ Failed to move uploaded file<br>";
                echo "Check directory permissions for: " . $target_dir . "<br>";
            }
        }
    } else {
        echo "❌ No file data received<br>";
    }
}

echo "<br><br><a href='visitors.php'>← Back to Visitors Management</a>";
?>
