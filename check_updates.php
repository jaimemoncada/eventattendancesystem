<?php
require_once 'config/config.php';

header('Content-Type: application/json');

// Get parameters
$event_id = $_GET['event_id'] ?? null;
$last_update = $_GET['last_update'] ?? 0;

if (!$event_id) {
    echo json_encode(['error' => 'No event ID provided']);
    exit;
}

// Check if event has been updated since last check
$stmt = $pdo->prepare("SELECT UNIX_TIMESTAMP(COALESCE(updated_at, created_at)) as last_modified FROM events WHERE id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch();

if (!$event) {
    echo json_encode(['error' => 'Event not found']);
    exit;
}

$current_update_time = $event['last_modified'];
$updated = $current_update_time > $last_update;

echo json_encode([
    'updated' => $updated,
    'last_modified' => $current_update_time,
    'timestamp' => date('Y-m-d H:i:s', $current_update_time)
]);
?>
