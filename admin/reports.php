<?php
require_once '../config/config.php';
requireLogin();

$page_title = 'Reports - Event Attendance System';

// Handle CSV export
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    $event_id = $_GET['event_id'] ?? null;
    $date_from = $_GET['date_from'] ?? null;
    $date_to = $_GET['date_to'] ?? null;
    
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
    
    $sql .= " ORDER BY ea.check_in_time DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll();
    
    // Generate CSV
    $filename = 'attendance_report_' . date('Y-m-d_H-i-s') . '.csv';
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // CSV headers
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
    
    // CSV data
    foreach ($results as $row) {
        fputcsv($output, [
            $row['event_name'],
            $row['event_date'],
            $row['rfid_tag'],
            $row['first_name'],
            $row['last_name'],
            $row['email'],
            $row['phone'],
            $row['organization'],
            $row['visitor_type'],
            $row['check_in_time'],
            $row['check_out_time'],
            $row['duration_minutes'],
            $row['status']
        ]);
    }
    
    fclose($output);
    exit();
}

// Get filter parameters
$event_id = $_GET['event_id'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$visitor_type = $_GET['visitor_type'] ?? '';

// Get events for filter dropdown
$events_stmt = $pdo->query("SELECT id, name FROM events ORDER BY name");
$events = $events_stmt->fetchAll();

// Build report query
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
        AVG(TIMESTAMPDIFF(MINUTE, ea.check_in_time, ea.check_out_time)) as avg_duration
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

// Get data for charts
// 1. Daily check-ins chart data
$daily_sql = "
    SELECT 
        DATE(ea.check_in_time) as check_date,
        COUNT(*) as checkins,
        COUNT(CASE WHEN v.visitor_type = 'VIP' THEN 1 END) as vip_checkins,
        COUNT(CASE WHEN v.visitor_type = 'Non-VIP' THEN 1 END) as non_vip_checkins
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
$daily_data = $daily_stmt->fetchAll();

// 2. Hourly distribution data
$hourly_sql = "
    SELECT 
        HOUR(ea.check_in_time) as check_hour,
        COUNT(*) as checkins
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

// 3. Event comparison data
$events_sql = "
    SELECT 
        e.name as event_name,
        COUNT(*) as total_checkins,
        COUNT(CASE WHEN ea.check_out_time IS NOT NULL THEN 1 END) as total_checkouts,
        AVG(TIMESTAMPDIFF(MINUTE, ea.check_in_time, ea.check_out_time)) as avg_duration
    FROM event_attendance ea
    JOIN events e ON ea.event_id = e.id
    JOIN visitors v ON ea.visitor_id = v.id
    WHERE ea.check_in_time IS NOT NULL
";

$events_params = [];

if ($date_from) {
    $events_sql .= " AND DATE(ea.check_in_time) >= ?";
    $events_params[] = $date_from;
}

if ($date_to) {
    $events_sql .= " AND DATE(ea.check_in_time) <= ?";
    $events_params[] = $date_to;
}

if ($visitor_type) {
    $events_sql .= " AND v.visitor_type = ?";
    $events_params[] = $visitor_type;
}

$events_sql .= " GROUP BY e.id, e.name ORDER BY total_checkins DESC LIMIT 10";

$events_stmt = $pdo->prepare($events_sql);
$events_stmt->execute($events_params);
$events_data = $events_stmt->fetchAll();

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h2">
        <i class="fas fa-chart-bar"></i> Attendance Reports
    </h1>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-filter"></i> Report Filters
        </h5>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label for="event_id" class="form-label">Event</label>
                <select name="event_id" id="event_id" class="form-select">
                    <option value="">All Events</option>
                    <?php foreach ($events as $event): ?>
                    <option value="<?php echo $event['id']; ?>" <?php echo $event_id == $event['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($event['name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-2">
                <label for="date_from" class="form-label">From Date</label>
                <input type="date" name="date_from" id="date_from" class="form-control" value="<?php echo $date_from; ?>">
            </div>
            
            <div class="col-md-2">
                <label for="date_to" class="form-label">To Date</label>
                <input type="date" name="date_to" id="date_to" class="form-control" value="<?php echo $date_to; ?>">
            </div>
            
            <div class="col-md-2">
                <label for="visitor_type" class="form-label">Visitor Type</label>
                <select name="visitor_type" id="visitor_type" class="form-select">
                    <option value="">All Types</option>
                    <option value="VIP" <?php echo $visitor_type == 'VIP' ? 'selected' : ''; ?>>VIP</option>
                    <option value="Non-VIP" <?php echo $visitor_type == 'Non-VIP' ? 'selected' : ''; ?>>Non-VIP</option>
                </select>
            </div>
            
            <div class="col-md-3">
                <label class="form-label">&nbsp;</label>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Filter
                    </button>
                    <a href="reports.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Clear
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Statistics -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card">
            <div class="stats-number"><?php echo $stats['total_checkins'] ?? 0; ?></div>
            <div class="stats-label">
                <i class="fas fa-sign-in-alt"></i> Total Check-ins
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card success">
            <div class="stats-number"><?php echo $stats['total_checkouts'] ?? 0; ?></div>
            <div class="stats-label">
                <i class="fas fa-sign-out-alt"></i> Total Check-outs
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card warning">
            <div class="stats-number"><?php echo $stats['vip_checkins'] ?? 0; ?></div>
            <div class="stats-label">
                <i class="fas fa-star"></i> VIP Check-ins
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card info">
            <div class="stats-number"><?php echo $stats['avg_duration'] ? round($stats['avg_duration']) . 'm' : 'N/A'; ?></div>
            <div class="stats-label">
                <i class="fas fa-clock"></i> Avg Duration
            </div>
        </div>
    </div>
</div>

<!-- Report Data -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">
            <i class="fas fa-table"></i> Attendance Records
        </h5>
        <div>
            <?php if (!empty($attendance_records)): ?>
            <div class="btn-group">
                <a href="?export=csv<?php echo $event_id ? '&event_id=' . $event_id : ''; ?><?php echo $date_from ? '&date_from=' . $date_from : ''; ?><?php echo $date_to ? '&date_to=' . $date_to : ''; ?><?php echo $visitor_type ? '&visitor_type=' . $visitor_type : ''; ?>" 
                   class="btn btn-success">
                    <i class="fas fa-download"></i> CSV
                </a>
                <a href="export_enhanced.php?export=enhanced_csv<?php echo $event_id ? '&event_id=' . $event_id : ''; ?><?php echo $date_from ? '&date_from=' . $date_from : ''; ?><?php echo $date_to ? '&date_to=' . $date_to : ''; ?><?php echo $visitor_type ? '&visitor_type=' . $visitor_type : ''; ?>" 
                   class="btn btn-info">
                    <i class="fas fa-chart-bar"></i> Enhanced CSV
                </a>
                <a href="export_enhanced.php?export=chart_data<?php echo $event_id ? '&event_id=' . $event_id : ''; ?><?php echo $date_from ? '&date_from=' . $date_from : ''; ?><?php echo $date_to ? '&date_to=' . $date_to : ''; ?><?php echo $visitor_type ? '&visitor_type=' . $visitor_type : ''; ?>" 
                   class="btn btn-warning">
                    <i class="fas fa-chart-line"></i> Chart Data
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body">
        <?php if (!empty($attendance_records)): ?>
        <div class="table-responsive">
            <table class="table table-striped" id="attendance-table">
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Visitor</th>
                        <th>Type</th>
                        <th>Organization</th>
                        <th>Check-in Time</th>
                        <th>Check-out Time</th>
                        <th>Duration</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($attendance_records as $record): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($record['event_name']); ?></strong>
                            <br><small class="text-muted"><?php echo date('M d, Y', strtotime($record['event_date'])); ?></small>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name']); ?></strong>
                            <br><small class="text-muted"><?php echo htmlspecialchars($record['rfid_tag']); ?></small>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo $record['visitor_type'] == 'VIP' ? 'vip' : 'non-vip'; ?>">
                                <?php echo $record['visitor_type']; ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($record['organization'] ?? 'N/A'); ?></td>
                        <td>
                            <small><?php echo formatDateTime($record['check_in_time']); ?></small>
                        </td>
                        <td>
                            <?php if ($record['check_out_time']): ?>
                                <small><?php echo formatDateTime($record['check_out_time']); ?></small>
                            <?php else: ?>
                                <span class="text-muted">Not checked out</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($record['duration_minutes']): ?>
                                <?php 
                                $hours = floor($record['duration_minutes'] / 60);
                                $minutes = $record['duration_minutes'] % 60;
                                echo $hours > 0 ? $hours . 'h ' : '';
                                echo $minutes . 'm';
                                ?>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge bg-<?php echo $record['status'] == 'checked_out' ? 'secondary' : ($record['status'] == 'checked_in' ? 'success' : 'warning'); ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $record['status'])); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="mt-3">
            <small class="text-muted">
                Showing <?php echo count($attendance_records); ?> records
            </small>
        </div>
        <?php else: ?>
        <div class="text-center py-5">
            <i class="fas fa-chart-line fa-3x text-muted mb-3"></i>
            <h4>No Records Found</h4>
            <p class="text-muted">No attendance records match your filter criteria</p>
            <?php if ($event_id || $date_from || $date_to || $visitor_type): ?>
            <a href="reports.php" class="btn btn-primary">
                <i class="fas fa-times"></i> Clear Filters
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Charts Section -->
<?php if (!empty($attendance_records)): ?>
<div class="row mb-4">
    <!-- Daily Attendance Chart -->
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="fas fa-chart-line"></i> Daily Attendance Trend
                </h5>
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="fas fa-download"></i> Export Chart
                    </button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="#" onclick="downloadChart('dailyChart', 'daily-attendance')">PNG Image</a></li>
                        <li><a class="dropdown-item" href="#" onclick="downloadChartAsPDF('dailyChart', 'daily-attendance')">PDF Report</a></li>
                    </ul>
                </div>
            </div>
            <div class="card-body">
                <canvas id="dailyChart" width="400" height="800"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Visitor Type Distribution -->
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="fas fa-chart-pie"></i> Visitor Types
                </h5>
                <button class="btn btn-sm btn-outline-secondary" onclick="downloadChart('visitorTypeChart', 'visitor-types')">
                    <i class="fas fa-download"></i>
                </button>
            </div>
            <div class="card-body">
                <canvas id="visitorTypeChart" width="100" height="100"></canvas>
                <div class="mt-3">
                    <div class="d-flex justify-content-between">
                        <span class="badge" style="background-color: #007bff;">VIP: <?php echo $stats['vip_checkins'] ?? 0; ?></span>
                        <span class="badge" style="background-color: #28a745;">Non-VIP: <?php echo $stats['non_vip_checkins'] ?? 0; ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Hourly Distribution -->
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="fas fa-clock"></i> Hourly Check-in Distribution
                </h5>
                <button class="btn btn-sm btn-outline-secondary" onclick="downloadChart('hourlyChart', 'hourly-distribution')">
                    <i class="fas fa-download"></i>
                </button>
            </div>
            <div class="card-body">
                <canvas id="hourlyChart" width="400" height="300"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Event Comparison -->
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="fas fa-chart-bar"></i> Top Events by Attendance
                </h5>
                <button class="btn btn-sm btn-outline-secondary" onclick="downloadChart('eventChart', 'event-comparison')">
                    <i class="fas fa-download"></i>
                </button>
            </div>
            <div class="card-body">
                <canvas id="eventChart" width="400" height="300"></canvas>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf@latest/dist/jspdf.umd.min.js"></script>

<script>
// Prepare chart data
const dailyData = <?php echo json_encode($daily_data); ?>;
const hourlyData = <?php echo json_encode($hourly_data); ?>;
const eventsData = <?php echo json_encode($events_data); ?>;
const visitorStats = {
    vip: <?php echo $stats['vip_checkins'] ?? 0; ?>,
    nonVip: <?php echo $stats['non_vip_checkins'] ?? 0; ?>
};

// Chart colors
const colors = {
    primary: '#007bff',
    success: '#28a745',
    warning: '#ffc107',
    info: '#17a2b8',
    danger: '#dc3545',
    secondary: '#6c757d'
};

// 1. Daily Attendance Line Chart
if (dailyData.length > 0) {
    const dailyLabels = dailyData.map(item => {
        const date = new Date(item.check_date);
        return date.toLocaleDateString();
    });
    
    const dailyCtx = document.getElementById('dailyChart').getContext('2d');
    const dailyChart = new Chart(dailyCtx, {
        type: 'line',
        data: {
            labels: dailyLabels,
            datasets: [{
                label: 'Total Check-ins',
                data: dailyData.map(item => item.checkins),
                borderColor: colors.primary,
                backgroundColor: colors.primary + '20',
                fill: true,
                tension: 0.4
            }, {
                label: 'VIP Check-ins',
                data: dailyData.map(item => item.vip_checkins),
                borderColor: colors.warning,
                backgroundColor: colors.warning + '20',
                fill: false,
                tension: 0.4
            }, {
                label: 'Non-VIP Check-ins',
                data: dailyData.map(item => item.non_vip_checkins),
                borderColor: colors.success,
                backgroundColor: colors.success + '20',
                fill: false,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            },
            plugins: {
                legend: {
                    position: 'top'
                },
                title: {
                    display: true,
                    text: 'Daily Attendance Trends'
                }
            }
        }
    });
}

// 2. Visitor Type Pie Chart
if (visitorStats.vip > 0 || visitorStats.nonVip > 0) {
    const visitorCtx = document.getElementById('visitorTypeChart').getContext('2d');
    const visitorChart = new Chart(visitorCtx, {
        type: 'doughnut',
        data: {
            labels: ['VIP', 'Non-VIP'],
            datasets: [{
                data: [visitorStats.vip, visitorStats.nonVip],
                backgroundColor: [colors.primary, colors.success],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                },
                title: {
                    display: true,
                    text: 'Visitor Type Distribution'
                }
            }
        }
    });
}

// 3. Hourly Distribution Bar Chart
if (hourlyData.length > 0) {
    // Fill missing hours with 0
    const hourlyMap = {};
    hourlyData.forEach(item => {
        hourlyMap[item.check_hour] = item.checkins;
    });
    
    const hourlyLabels = [];
    const hourlyValues = [];
    for (let i = 0; i < 24; i++) {
        hourlyLabels.push(i + ':00');
        hourlyValues.push(hourlyMap[i] || 0);
    }
    
    const hourlyCtx = document.getElementById('hourlyChart').getContext('2d');
    const hourlyChart = new Chart(hourlyCtx, {
        type: 'bar',
        data: {
            labels: hourlyLabels,
            datasets: [{
                label: 'Check-ins',
                data: hourlyValues,
                backgroundColor: colors.info,
                borderColor: colors.info,
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                },
                title: {
                    display: true,
                    text: 'Check-ins by Hour of Day'
                }
            }
        }
    });
}

// 4. Event Comparison Bar Chart
if (eventsData.length > 0) {
    const eventLabels = eventsData.map(item => {
        // Truncate long event names
        return item.event_name.length > 20 ? 
            item.event_name.substring(0, 17) + '...' : 
            item.event_name;
    });
    
    const eventCtx = document.getElementById('eventChart').getContext('2d');
    const eventChart = new Chart(eventCtx, {
        type: 'bar',
        data: {
            labels: eventLabels,
            datasets: [{
                label: 'Check-ins',
                data: eventsData.map(item => item.total_checkins),
                backgroundColor: colors.primary,
                borderColor: colors.primary,
                borderWidth: 1
            }, {
                label: 'Check-outs',
                data: eventsData.map(item => item.total_checkouts),
                backgroundColor: colors.success,
                borderColor: colors.success,
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            },
            plugins: {
                legend: {
                    position: 'top'
                },
                title: {
                    display: true,
                    text: 'Event Attendance Comparison'
                }
            }
        }
    });
}

// Download chart as image
function downloadChart(chartId, filename) {
    const canvas = document.getElementById(chartId);
    const url = canvas.toDataURL('image/png');
    const link = document.createElement('a');
    link.download = filename + '-' + new Date().toISOString().split('T')[0] + '.png';
    link.href = url;
    link.click();
}

// Download chart as PDF
function downloadChartAsPDF(chartId, filename) {
    const { jsPDF } = window.jspdf;
    const canvas = document.getElementById(chartId);
    const imgData = canvas.toDataURL('image/png');
    
    const pdf = new jsPDF();
    const imgWidth = 190;
    const pageHeight = 295;
    const imgHeight = (canvas.height * imgWidth) / canvas.width;
    let heightLeft = imgHeight;
    
    let position = 20;
    
    // Add title
    pdf.setFontSize(16);
    pdf.text('Attendance Report - ' + filename, 20, 15);
    
    // Add chart
    pdf.addImage(imgData, 'PNG', 10, position, imgWidth, imgHeight);
    heightLeft -= pageHeight;
    
    while (heightLeft >= 0) {
        position = heightLeft - imgHeight;
        pdf.addPage();
        pdf.addImage(imgData, 'PNG', 10, position, imgWidth, imgHeight);
        heightLeft -= pageHeight;
    }
    
    // Add timestamp
    pdf.setFontSize(10);
    pdf.text('Generated on: ' + new Date().toLocaleString(), 10, pdf.internal.pageSize.height - 10);
    
    pdf.save(filename + '-report-' + new Date().toISOString().split('T')[0] + '.pdf');
}

// Export all charts as comprehensive PDF report
function exportComprehensiveReport() {
    const { jsPDF } = window.jspdf;
    const pdf = new jsPDF();
    
    // Cover page
    pdf.setFontSize(20);
    pdf.text('Comprehensive Attendance Report', 20, 30);
    
    pdf.setFontSize(12);
    pdf.text('Generated on: ' + new Date().toLocaleString(), 20, 50);
    
    // Add filters info
    const filters = [];
    <?php if ($event_id): ?>
    filters.push('Event: <?php echo addslashes($events[array_search($event_id, array_column($events, 'id'))]['name'] ?? 'Selected Event'); ?>');
    <?php endif; ?>
    <?php if ($date_from): ?>
    filters.push('From: <?php echo $date_from; ?>');
    <?php endif; ?>
    <?php if ($date_to): ?>
    filters.push('To: <?php echo $date_to; ?>');
    <?php endif; ?>
    <?php if ($visitor_type): ?>
    filters.push('Type: <?php echo $visitor_type; ?>');
    <?php endif; ?>
    
    if (filters.length > 0) {
        pdf.text('Filters Applied:', 20, 70);
        filters.forEach((filter, index) => {
            pdf.text('• ' + filter, 25, 80 + (index * 10));
        });
    }
    
    // Add statistics
    pdf.text('Summary Statistics:', 20, 120);
    pdf.text('• Total Check-ins: <?php echo $stats['total_checkins'] ?? 0; ?>', 25, 130);
    pdf.text('• Total Check-outs: <?php echo $stats['total_checkouts'] ?? 0; ?>', 25, 140);
    pdf.text('• VIP Check-ins: <?php echo $stats['vip_checkins'] ?? 0; ?>', 25, 150);
    pdf.text('• Average Duration: <?php echo $stats['avg_duration'] ? round($stats['avg_duration']) . ' minutes' : 'N/A'; ?>', 25, 160);
    
    pdf.save('comprehensive-attendance-report-' + new Date().toISOString().split('T')[0] + '.pdf');
}

// Add comprehensive report button
document.addEventListener('DOMContentLoaded', function() {
    const exportButton = document.querySelector('a[href*="export=csv"]');
    if (exportButton) {
        const comprehensiveBtn = document.createElement('a');
        comprehensiveBtn.href = '#';
        comprehensiveBtn.className = 'btn btn-info ms-2';
        comprehensiveBtn.innerHTML = '<i class="fas fa-file-pdf"></i> Comprehensive PDF';
        comprehensiveBtn.onclick = function(e) {
            e.preventDefault();
            exportComprehensiveReport();
        };
        exportButton.parentNode.appendChild(comprehensiveBtn);
    }
});
</script>

<?php include '../includes/footer.php'; ?>
