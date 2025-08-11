<?php
require_once '../config/config.php';
requireLogin();

// Handle enhanced CSV export with chart data
if (isset($_GET['export']) && $_GET['export'] == 'enhanced_csv') {
    $event_id = $_GET['event_id'] ?? null;
    $date_from = $_GET['date_from'] ?? null;
    $date_to = $_GET['date_to'] ?? null;
    $visitor_type = $_GET['visitor_type'] ?? null;
    
    // Get basic attendance data
    $sql = "
        SELECT 
            e.name as event_name,
            e.event_date,
            v.rfid_tag,
            v.first_name,
            v.last_name,
            v.email,
            v.phone,
            v.organization,
            v.visitor_type,
            ea.check_in_time,
            ea.check_out_time,
            ea.status,
            TIMESTAMPDIFF(MINUTE, ea.check_in_time, ea.check_out_time) as duration_minutes
        FROM event_attendance ea
        JOIN events e ON ea.event_id = e.id
        JOIN visitors v ON ea.visitor_id = v.id
        WHERE ea.check_in_time IS NOT NULL
    ";
    
    $params = [];
    
    if ($event_id) {
        $sql .= " AND ea.event_id = ?";
        $params[] = $event_id;
    }
    
    if ($date_from) {
        $sql .= " AND DATE(ea.check_in_time) >= ?";
        $params[] = $date_from;
    }
    
    if ($date_to) {
        $sql .= " AND DATE(ea.check_in_time) <= ?";
        $params[] = $date_to;
    }
    
    if ($visitor_type) {
        $sql .= " AND v.visitor_type = ?";
        $params[] = $visitor_type;
    }
    
    $sql .= " ORDER BY ea.check_in_time DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $attendance_records = $stmt->fetchAll();
    
    // Get summary statistics
    $stats_sql = "
        SELECT 
            COUNT(*) as total_checkins,
            COUNT(CASE WHEN ea.check_out_time IS NOT NULL THEN 1 END) as total_checkouts,
            COUNT(CASE WHEN v.visitor_type = 'VIP' THEN 1 END) as vip_checkins,
            COUNT(CASE WHEN v.visitor_type = 'Non-VIP' THEN 1 END) as non_vip_checkins,
            AVG(TIMESTAMPDIFF(MINUTE, ea.check_in_time, ea.check_out_time)) as avg_duration,
            MIN(ea.check_in_time) as first_checkin,
            MAX(ea.check_in_time) as last_checkin
        FROM event_attendance ea
        JOIN visitors v ON ea.visitor_id = v.id
        WHERE ea.check_in_time IS NOT NULL
    ";
    
    $stats_params = [];
    
    if ($event_id) {
        $stats_sql .= " AND ea.event_id = ?";
        $stats_params[] = $event_id;
    }
    
    if ($date_from) {
        $stats_sql .= " AND DATE(ea.check_in_time) >= ?";
        $stats_params[] = $date_from;
    }
    
    if ($date_to) {
        $stats_sql .= " AND DATE(ea.check_in_time) <= ?";
        $stats_params[] = $date_to;
    }
    
    if ($visitor_type) {
        $stats_sql .= " AND v.visitor_type = ?";
        $stats_params[] = $visitor_type;
    }
    
    $stats_stmt = $pdo->prepare($stats_sql);
    $stats_stmt->execute($stats_params);
    $stats = $stats_stmt->fetch();
    
    // Get daily breakdown
    $daily_sql = "
        SELECT 
            DATE(ea.check_in_time) as check_date,
            COUNT(*) as total_checkins,
            COUNT(CASE WHEN v.visitor_type = 'VIP' THEN 1 END) as vip_checkins,
            COUNT(CASE WHEN v.visitor_type = 'Non-VIP' THEN 1 END) as non_vip_checkins,
            AVG(TIMESTAMPDIFF(MINUTE, ea.check_in_time, ea.check_out_time)) as avg_duration
        FROM event_attendance ea
        JOIN visitors v ON ea.visitor_id = v.id
        WHERE ea.check_in_time IS NOT NULL
    ";
    
    $daily_params = [];
    
    if ($event_id) {
        $daily_sql .= " AND ea.event_id = ?";
        $daily_params[] = $event_id;
    }
    
    if ($date_from) {
        $daily_sql .= " AND DATE(ea.check_in_time) >= ?";
        $daily_params[] = $date_from;
    }
    
    if ($date_to) {
        $daily_sql .= " AND DATE(ea.check_in_time) <= ?";
        $daily_params[] = $date_to;
    }
    
    if ($visitor_type) {
        $daily_sql .= " AND v.visitor_type = ?";
        $daily_params[] = $visitor_type;
    }
    
    $daily_sql .= " GROUP BY DATE(ea.check_in_time) ORDER BY check_date";
    
    $daily_stmt = $pdo->prepare($daily_sql);
    $daily_stmt->execute($daily_params);
    $daily_breakdown = $daily_stmt->fetchAll();
    
    // Generate enhanced CSV with multiple sheets data
    $filename = 'comprehensive_attendance_report_' . date('Y-m-d_H-i-s') . '.csv';
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // Write report header
    fputcsv($output, ['COMPREHENSIVE ATTENDANCE REPORT']);
    fputcsv($output, ['Generated on:', date('Y-m-d H:i:s')]);
    fputcsv($output, []);
    
    // Write filters applied
    fputcsv($output, ['FILTERS APPLIED:']);
    if ($event_id) {
        $event_stmt = $pdo->prepare("SELECT name FROM events WHERE id = ?");
        $event_stmt->execute([$event_id]);
        $event_name = $event_stmt->fetchColumn();
        fputcsv($output, ['Event:', $event_name]);
    }
    if ($date_from) fputcsv($output, ['From Date:', $date_from]);
    if ($date_to) fputcsv($output, ['To Date:', $date_to]);
    if ($visitor_type) fputcsv($output, ['Visitor Type:', $visitor_type]);
    fputcsv($output, []);
    
    // Write summary statistics
    fputcsv($output, ['SUMMARY STATISTICS:']);
    fputcsv($output, ['Metric', 'Value']);
    fputcsv($output, ['Total Check-ins', $stats['total_checkins']]);
    fputcsv($output, ['Total Check-outs', $stats['total_checkouts']]);
    fputcsv($output, ['VIP Check-ins', $stats['vip_checkins']]);
    fputcsv($output, ['Non-VIP Check-ins', $stats['non_vip_checkins']]);
    fputcsv($output, ['Average Duration (minutes)', $stats['avg_duration'] ? round($stats['avg_duration'], 2) : 'N/A']);
    fputcsv($output, ['First Check-in', $stats['first_checkin']]);
    fputcsv($output, ['Last Check-in', $stats['last_checkin']]);
    fputcsv($output, []);
    
    // Write daily breakdown
    fputcsv($output, ['DAILY BREAKDOWN:']);
    fputcsv($output, ['Date', 'Total Check-ins', 'VIP Check-ins', 'Non-VIP Check-ins', 'Average Duration (minutes)']);
    foreach ($daily_breakdown as $day) {
        fputcsv($output, [
            $day['check_date'],
            $day['total_checkins'],
            $day['vip_checkins'],
            $day['non_vip_checkins'],
            $day['avg_duration'] ? round($day['avg_duration'], 2) : 'N/A'
        ]);
    }
    fputcsv($output, []);
    
    // Write detailed attendance records
    fputcsv($output, ['DETAILED ATTENDANCE RECORDS:']);
    fputcsv($output, [
        'Event Name',
        'Event Date',
        'RFID Tag',
        'First Name',
        'Last Name',
        'Email',
        'Phone',
        'Organization',
        'Visitor Type',
        'Check-in Time',
        'Check-out Time',
        'Duration (Minutes)',
        'Status'
    ]);
    
    foreach ($attendance_records as $record) {
        fputcsv($output, [
            $record['event_name'],
            $record['event_date'],
            $record['rfid_tag'],
            $record['first_name'],
            $record['last_name'],
            $record['email'],
            $record['phone'],
            $record['organization'],
            $record['visitor_type'],
            $record['check_in_time'],
            $record['check_out_time'],
            $record['duration_minutes'],
            $record['status']
        ]);
    }
    
    fclose($output);
    exit();
}

// Handle chart data export
if (isset($_GET['export']) && $_GET['export'] == 'chart_data') {
    $event_id = $_GET['event_id'] ?? null;
    $date_from = $_GET['date_from'] ?? null;
    $date_to = $_GET['date_to'] ?? null;
    $visitor_type = $_GET['visitor_type'] ?? null;
    
    // Get hourly distribution
    $hourly_sql = "
        SELECT 
            HOUR(ea.check_in_time) as check_hour,
            COUNT(*) as checkins,
            COUNT(CASE WHEN v.visitor_type = 'VIP' THEN 1 END) as vip_checkins,
            COUNT(CASE WHEN v.visitor_type = 'Non-VIP' THEN 1 END) as non_vip_checkins
        FROM event_attendance ea
        JOIN visitors v ON ea.visitor_id = v.id
        WHERE ea.check_in_time IS NOT NULL
    ";
    
    $hourly_params = [];
    
    if ($event_id) {
        $hourly_sql .= " AND ea.event_id = ?";
        $hourly_params[] = $event_id;
    }
    
    if ($date_from) {
        $hourly_sql .= " AND DATE(ea.check_in_time) >= ?";
        $hourly_params[] = $date_from;
    }
    
    if ($date_to) {
        $hourly_sql .= " AND DATE(ea.check_in_time) <= ?";
        $hourly_params[] = $date_to;
    }
    
    if ($visitor_type) {
        $hourly_sql .= " AND v.visitor_type = ?";
        $hourly_params[] = $visitor_type;
    }
    
    $hourly_sql .= " GROUP BY HOUR(ea.check_in_time) ORDER BY check_hour";
    
    $hourly_stmt = $pdo->prepare($hourly_sql);
    $hourly_stmt->execute($hourly_params);
    $hourly_data = $hourly_stmt->fetchAll();
    
    $filename = 'chart_data_export_' . date('Y-m-d_H-i-s') . '.csv';
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // Hourly distribution data
    fputcsv($output, ['HOURLY CHECK-IN DISTRIBUTION:']);
    fputcsv($output, ['Hour', 'Total Check-ins', 'VIP Check-ins', 'Non-VIP Check-ins']);
    
    // Fill all 24 hours
    $hourly_map = [];
    foreach ($hourly_data as $hour) {
        $hourly_map[$hour['check_hour']] = $hour;
    }
    
    for ($i = 0; $i < 24; $i++) {
        $hour_data = $hourly_map[$i] ?? ['checkins' => 0, 'vip_checkins' => 0, 'non_vip_checkins' => 0];
        fputcsv($output, [
            $i . ':00',
            $hour_data['checkins'],
            $hour_data['vip_checkins'],
            $hour_data['non_vip_checkins']
        ]);
    }
    
    fclose($output);
    exit();
}
?>
