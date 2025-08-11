<?php
require_once '../config/config.php';
requireLogin();

$page_title = 'Dashboard - Event Attendance System';

// Get statistics
$stats = [];

// Total events
$stmt = $pdo->query("SELECT COUNT(*) FROM events");
$stats['total_events'] = $stmt->fetchColumn();

// Active events
$stmt = $pdo->query("SELECT COUNT(*) FROM events WHERE status = 'active'");
$stats['active_events'] = $stmt->fetchColumn();

// Total visitors
$stmt = $pdo->query("SELECT COUNT(*) FROM visitors WHERE status = 'active'");
$stats['total_visitors'] = $stmt->fetchColumn();

// VIP visitors
$stmt = $pdo->query("SELECT COUNT(*) FROM visitors WHERE visitor_type = 'VIP' AND status = 'active'");
$stats['vip_visitors'] = $stmt->fetchColumn();

// Today's attendance
$stmt = $pdo->query("SELECT COUNT(*) FROM event_attendance WHERE DATE(check_in_time) = CURDATE()");
$stats['today_attendance'] = $stmt->fetchColumn();

// Super admin specific stats
$user_stats = [];
if ($_SESSION['admin_role'] === 'super_admin') {
    // Total users
    $stmt = $pdo->query("SELECT COUNT(*) FROM admin_users");
    $user_stats['total_users'] = $stmt->fetchColumn();
    
    // Active users
    $stmt = $pdo->query("SELECT COUNT(*) FROM admin_users WHERE status = 'active'");
    $user_stats['active_users'] = $stmt->fetchColumn();
    
    // Super admins
    $stmt = $pdo->query("SELECT COUNT(*) FROM admin_users WHERE role = 'super_admin'");
    $user_stats['super_admins'] = $stmt->fetchColumn();
    
    // Users logged in today
    $stmt = $pdo->query("SELECT COUNT(*) FROM admin_users WHERE DATE(last_login) = CURDATE()");
    $user_stats['today_logins'] = $stmt->fetchColumn();
}

// Get recent activities
$stmt = $pdo->query("
    SELECT 
        ea.*, 
        v.first_name, 
        v.last_name, 
        v.visitor_type,
        e.name as event_name
    FROM event_attendance ea
    JOIN visitors v ON ea.visitor_id = v.id
    JOIN events e ON ea.event_id = e.id
    WHERE ea.check_in_time IS NOT NULL
    ORDER BY ea.check_in_time DESC
    LIMIT 10
");
$recent_activities = $stmt->fetchAll();

// Get active events
$stmt = $pdo->query("
    SELECT * FROM events 
    WHERE status = 'active' 
    ORDER BY event_date ASC 
    LIMIT 5
");
$active_events = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="row">
    <div class="col-12">
        <h1 class="h2 mb-4">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </h1>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card">
            <div class="stats-number"><?php echo $stats['total_events']; ?></div>
            <div class="stats-label">
                <i class="fas fa-calendar"></i> Total Events
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card success">
            <div class="stats-number"><?php echo $stats['active_events']; ?></div>
            <div class="stats-label">
                <i class="fas fa-calendar-check"></i> Active Events
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card warning">
            <div class="stats-number"><?php echo $stats['total_visitors']; ?></div>
            <div class="stats-label">
                <i class="fas fa-users"></i> Total Visitors
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card info">
            <div class="stats-number"><?php echo $stats['today_attendance']; ?></div>
            <div class="stats-label">
                <i class="fas fa-user-check"></i> Today's Check-ins
            </div>
        </div>
    </div>
</div>

<?php if ($_SESSION['admin_role'] === 'super_admin'): ?>
<!-- Super Admin Statistics -->
<div class="row mb-4">
    <div class="col-12">
        <h4 class="text-muted mb-3">
            <i class="fas fa-crown"></i> User Management Statistics
        </h4>
    </div>
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card primary">
            <div class="stats-number"><?php echo $user_stats['total_users']; ?></div>
            <div class="stats-label">
                <i class="fas fa-users-cog"></i> Total Users
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card success">
            <div class="stats-number"><?php echo $user_stats['active_users']; ?></div>
            <div class="stats-label">
                <i class="fas fa-user-check"></i> Active Users
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card danger">
            <div class="stats-number"><?php echo $user_stats['super_admins']; ?></div>
            <div class="stats-label">
                <i class="fas fa-crown"></i> Super Admins
            </div>
        </div>
    </div>
    
    <div class="col-lg-3 col-md-6 mb-3">
        <div class="stats-card info">
            <div class="stats-number"><?php echo $user_stats['today_logins']; ?></div>
            <div class="stats-label">
                <i class="fas fa-sign-in-alt"></i> Today's Logins
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="row">
    <!-- Recent Activities -->
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-clock"></i> Recent Check-ins
                </h5>
            </div>
            <div class="card-body">
                <?php if (!empty($recent_activities)): ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Visitor</th>
                                <th>Type</th>
                                <th>Event</th>
                                <th>Check-in Time</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_activities as $activity): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($activity['first_name'] . ' ' . $activity['last_name']); ?></strong>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $activity['visitor_type'] == 'VIP' ? 'vip' : 'non-vip'; ?>">
                                        <?php echo $activity['visitor_type']; ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($activity['event_name']); ?></td>
                                <td>
                                    <small><?php echo formatDateTime($activity['check_in_time']); ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $activity['status'] == 'checked_out' ? 'secondary' : 'success'; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $activity['status'])); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                    <p class="text-muted">No recent activities found</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Active Events -->
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-calendar-alt"></i> Active Events
                </h5>
            </div>
            <div class="card-body">
                <?php if (!empty($active_events)): ?>
                    <?php foreach ($active_events as $event): ?>
                    <div class="d-flex justify-content-between align-items-center mb-3 p-3 bg-light rounded">
                        <div>
                            <h6 class="mb-1"><?php echo htmlspecialchars($event['name']); ?></h6>
                            <small class="text-muted">
                                <i class="fas fa-calendar"></i> <?php echo date('M d, Y', strtotime($event['event_date'])); ?>
                            </small>
                        </div>
                        <div>
                            <a href="events.php?view=<?php echo $event['id']; ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-eye"></i>
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <div class="text-center mt-3">
                        <a href="events.php" class="btn btn-primary btn-sm">
                            <i class="fas fa-calendar"></i> View All Events
                        </a>
                    </div>
                <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-calendar-plus fa-3x text-muted mb-3"></i>
                    <p class="text-muted">No active events</p>
                    <a href="events.php?action=add" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Create Event
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-bolt"></i> Quick Actions
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <a href="events.php?action=add" class="btn btn-primary w-100">
                            <i class="fas fa-plus"></i><br>
                            <small>Add New Event</small>
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="visitors.php?action=upload" class="btn btn-info w-100">
                            <i class="fas fa-upload"></i><br>
                            <small>Upload Visitors</small>
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="../checkin.php" class="btn btn-success w-100" target="_blank">
                            <i class="fas fa-qrcode"></i><br>
                            <small>Check-in Page</small>
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="reports.php" class="btn btn-warning w-100">
                            <i class="fas fa-chart-bar"></i><br>
                            <small>Generate Report</small>
                        </a>
                    </div>
                    <?php if ($_SESSION['admin_role'] === 'super_admin'): ?>
                    <div class="col-md-3 mb-3">
                        <a href="users.php" class="btn btn-danger w-100">
                            <i class="fas fa-users-cog"></i><br>
                            <small>Manage Users</small>
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
