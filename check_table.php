<?php
require_once 'config/config.php';

// Get table structure
$stmt = $pdo->query("DESCRIBE events");
$columns = $stmt->fetchAll();

echo "Events table structure:\n";
foreach ($columns as $column) {
    echo "- " . $column['Field'] . " (" . $column['Type'] . ")\n";
}
?>
