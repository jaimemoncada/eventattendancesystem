<?php
// Run database updates for profile functionality
require_once dirname(__DIR__) . '/config/config.php';

try {
    // Read and execute the SQL file
    $sql = file_get_contents(dirname(__FILE__) . '/add_profile_tables.sql');
    
    // Split into individual statements
    $statements = preg_split('/;\s*(?=(?:[^\']*\'[^\']*\')*[^\']*$)/', $sql);
    
    $results = [];
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if (!empty($statement) && !str_starts_with($statement, '--') && !str_starts_with($statement, '/*')) {
            try {
                $pdo->exec($statement);
                $results[] = "✓ Executed: " . substr($statement, 0, 100) . "...";
            } catch (PDOException $e) {
                $results[] = "✗ Error: " . $e->getMessage() . " in: " . substr($statement, 0, 100) . "...";
            }
        }
    }
    
    echo "<h2>Database Update Results:</h2>\n";
    echo "<ul>\n";
    foreach ($results as $result) {
        echo "<li>" . htmlspecialchars($result) . "</li>\n";
    }
    echo "</ul>\n";
    
    echo "<p><a href='../admin/profile.php'>Go to Profile Page</a></p>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
