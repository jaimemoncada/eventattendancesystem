<?php
require_once '../config/config.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rfid_tag'])) {
    $rfid_tag = sanitize($_POST['rfid_tag']);
    $exclude_id = isset($_POST['exclude_id']) ? intval($_POST['exclude_id']) : 0;
    
    try {
        if ($exclude_id > 0) {
            // For editing - exclude current visitor ID
            $stmt = $pdo->prepare("SELECT id FROM visitors WHERE rfid_tag = ? AND id != ?");
            $stmt->execute([$rfid_tag, $exclude_id]);
        } else {
            // For adding new visitor
            $stmt = $pdo->prepare("SELECT id FROM visitors WHERE rfid_tag = ?");
            $stmt->execute([$rfid_tag]);
        }
        
        $exists = $stmt->fetch() ? true : false;
        
        echo json_encode([
            'exists' => $exists,
            'rfid_tag' => $rfid_tag
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'error' => 'Database error occurred',
            'exists' => false
        ]);
    }
} else {
    echo json_encode([
        'error' => 'Invalid request',
        'exists' => false
    ]);
}
?>
