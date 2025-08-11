<?php
require_once '../config/config.php';
requireLogin();

$page_title = 'Events Management - Event Attendance System';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $name = sanitize($_POST['name']);
                $description = sanitize($_POST['description']);
                $event_date = $_POST['event_date'];
                $start_time = $_POST['start_time'];
                $end_time = $_POST['end_time'];
                $expected_visitors = intval($_POST['expected_visitors']);
                $location = sanitize($_POST['location']);
                $status = $_POST['status'];
                $show_rfid_scanner = isset($_POST['show_rfid_scanner']) ? 1 : 0;
                $show_background_image = isset($_POST['show_background_image']) ? 1 : 0;
                $show_background_video = isset($_POST['show_background_video']) ? 1 : 0;
                $show_custom_bg_styling = isset($_POST['show_custom_bg_styling']) ? 1 : 0;
                $show_checkin_card = isset($_POST['show_checkin_card']) ? 1 : 0;
                $show_event_title = isset($_POST['show_event_title']) ? 1 : 0;
                $show_time_date = isset($_POST['show_time_date']) ? 1 : 0;
                $show_current_datetime = isset($_POST['show_current_datetime']) ? 1 : 0;
                $show_admin_link = isset($_POST['show_admin_link']) ? 1 : 0;
                $show_footer = isset($_POST['show_footer']) ? 1 : 0;
                $show_welcome_modal = isset($_POST['show_welcome_modal']) ? 1 : 0;
                $show_confetti_effect = isset($_POST['show_confetti_effect']) ? 1 : 0;
                $welcome_modal_interval = intval($_POST['welcome_modal_interval']) ?? 0;
                $welcome_modal_duration = intval($_POST['welcome_modal_duration']) ?? 8;
                $welcome_speech = sanitize($_POST['welcome_speech']) ?? 'Thank you for attending our [Event Name]! We\'re delighted to have you with us today.';
                $welcome_message = sanitize($_POST['welcome_message']) ?? 'Welcome to [Event Name]! Thank you for joining us today.';
                $voice_enabled = isset($_POST['voice_enabled']) ? 1 : 0;
                $background_size = $_POST['background_size'] ?? 'cover';
                $background_color = $_POST['background_color'] ?? '#667eea';
                $background_type = $_POST['background_type'] ?? 'solid';
                $gradient_color1 = $_POST['gradient_color1'] ?? '#667eea';
                $gradient_color2 = $_POST['gradient_color2'] ?? '#764ba2';
                $gradient_direction = $_POST['gradient_direction'] ?? 'to bottom';
                $background_media_type = $_POST['background_media_type'] ?? 'image';
                $video_autoplay = isset($_POST['video_autoplay']) ? 1 : 0;
                $video_loop = isset($_POST['video_loop']) ? 1 : 0;
                $video_muted = isset($_POST['video_muted']) ? 1 : 0;
                
                $background_image = null;
                $background_video = null;
                $event_logo = null;
                
                // Handle event logo upload
                if (isset($_FILES['event_logo']) && $_FILES['event_logo']['error'] == 0) {
                    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'svg'];
                    $filename = $_FILES['event_logo']['name'];
                    $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                    
                    if (in_array($file_ext, $allowed)) {
                        $new_filename = uniqid() . '.' . $file_ext;
                        $upload_path = ABS_EVENT_LOGOS_PATH . $new_filename;
                        
                        if (move_uploaded_file($_FILES['event_logo']['tmp_name'], $upload_path)) {
                            $event_logo = $new_filename;
                        }
                    }
                }
                
                // Handle background image upload
                if (isset($_FILES['background_image']) && $_FILES['background_image']['error'] == 0) {
                    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                    $filename = $_FILES['background_image']['name'];
                    $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                    
                    if (in_array($file_ext, $allowed)) {
                        $new_filename = uniqid() . '.' . $file_ext;
                        $upload_path = ABS_BACKGROUND_PATH . $new_filename;
                        
                        if (move_uploaded_file($_FILES['background_image']['tmp_name'], $upload_path)) {
                            $background_image = $new_filename;
                        }
                    }
                }
                
                // Handle background video upload
                if (isset($_FILES['background_video']) && $_FILES['background_video']['error'] == 0) {
                    $allowed = ['mp4', 'webm', 'ogv', 'avi', 'mov'];
                    $filename = $_FILES['background_video']['name'];
                    $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                    
                    if (in_array($file_ext, $allowed)) {
                        $new_filename = uniqid() . '.' . $file_ext;
                        $upload_path = ABS_BACKGROUND_PATH . $new_filename;
                        
                        if (move_uploaded_file($_FILES['background_video']['tmp_name'], $upload_path)) {
                            $background_video = $new_filename;
                        }
                    }
                }
                
                $stmt = $pdo->prepare("INSERT INTO events (name, description, event_date, start_time, end_time, expected_visitors, location, event_logo, background_image, background_video, background_media_type, video_autoplay, video_loop, video_muted, background_size, background_color, background_type, gradient_color1, gradient_color2, gradient_direction, show_rfid_scanner, show_background_image, show_background_video, show_custom_bg_styling, show_checkin_card, show_event_title, show_time_date, show_current_datetime, show_admin_link, show_footer, show_welcome_modal, show_confetti_effect, welcome_modal_interval, welcome_modal_duration, welcome_speech, welcome_message, voice_enabled, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                if ($stmt->execute([$name, $description, $event_date, $start_time, $end_time, $expected_visitors, $location, $event_logo, $background_image, $background_video, $background_media_type, $video_autoplay, $video_loop, $video_muted, $background_size, $background_color, $background_type, $gradient_color1, $gradient_color2, $gradient_direction, $show_rfid_scanner, $show_background_image, $show_background_video, $show_custom_bg_styling, $show_checkin_card, $show_event_title, $show_time_date, $show_current_datetime, $show_admin_link, $show_footer, $show_welcome_modal, $show_confetti_effect, $welcome_modal_interval, $welcome_modal_duration, $welcome_speech, $welcome_message, $voice_enabled, $status])) {
                    $_SESSION['message'] = 'Event created successfully!';
                    $_SESSION['message_type'] = 'success';
                } else {
                    $_SESSION['message'] = 'Error creating event!';
                    $_SESSION['message_type'] = 'danger';
                }
                break;
                
            case 'edit':
                $id = $_POST['id'];
                $name = sanitize($_POST['name']);
                $description = sanitize($_POST['description']);
                $event_date = $_POST['event_date'];
                $start_time = $_POST['start_time'];
                $end_time = $_POST['end_time'];
                $expected_visitors = intval($_POST['expected_visitors']);
                $location = sanitize($_POST['location']);
                $status = $_POST['status'];
                $show_rfid_scanner = isset($_POST['show_rfid_scanner']) ? 1 : 0;
                $show_background_image = isset($_POST['show_background_image']) ? 1 : 0;
                $show_background_video = isset($_POST['show_background_video']) ? 1 : 0;
                $show_custom_bg_styling = isset($_POST['show_custom_bg_styling']) ? 1 : 0;
                $show_checkin_card = isset($_POST['show_checkin_card']) ? 1 : 0;
                $show_event_title = isset($_POST['show_event_title']) ? 1 : 0;
                $show_time_date = isset($_POST['show_time_date']) ? 1 : 0;
                $show_current_datetime = isset($_POST['show_current_datetime']) ? 1 : 0;
                $show_admin_link = isset($_POST['show_admin_link']) ? 1 : 0;
                $show_footer = isset($_POST['show_footer']) ? 1 : 0;
                $show_welcome_modal = isset($_POST['show_welcome_modal']) ? 1 : 0;
                $show_confetti_effect = isset($_POST['show_confetti_effect']) ? 1 : 0;
                $welcome_modal_interval = intval($_POST['welcome_modal_interval']) ?? 0;
                $welcome_modal_duration = intval($_POST['welcome_modal_duration']) ?? 8;
                $welcome_speech = sanitize($_POST['welcome_speech']) ?? 'Thank you for attending our [Event Name]! We\'re delighted to have you with us today.';
                $welcome_message = sanitize($_POST['welcome_message']) ?? 'Welcome to [Event Name]! Thank you for joining us today.';
                $voice_enabled = isset($_POST['voice_enabled']) ? 1 : 0;
                $background_size = $_POST['background_size'] ?? 'cover';
                $background_color = $_POST['background_color'] ?? '#667eea';
                $background_type = $_POST['background_type'] ?? 'solid';
                $gradient_color1 = $_POST['gradient_color1'] ?? '#667eea';
                $gradient_color2 = $_POST['gradient_color2'] ?? '#764ba2';
                $gradient_direction = $_POST['gradient_direction'] ?? 'to bottom';
                $background_media_type = $_POST['background_media_type'] ?? 'image';
                $video_autoplay = isset($_POST['video_autoplay']) ? 1 : 0;
                $video_loop = isset($_POST['video_loop']) ? 1 : 0;
                $video_muted = isset($_POST['video_muted']) ? 1 : 0;
                
                $sql = "UPDATE events SET name = ?, description = ?, event_date = ?, start_time = ?, end_time = ?, expected_visitors = ?, location = ?, background_size = ?, background_color = ?, background_type = ?, gradient_color1 = ?, gradient_color2 = ?, gradient_direction = ?, background_media_type = ?, video_autoplay = ?, video_loop = ?, video_muted = ?, show_rfid_scanner = ?, show_background_image = ?, show_background_video = ?, show_custom_bg_styling = ?, show_checkin_card = ?, show_event_title = ?, show_time_date = ?, show_current_datetime = ?, show_admin_link = ?, show_footer = ?, show_welcome_modal = ?, show_confetti_effect = ?, welcome_modal_interval = ?, welcome_modal_duration = ?, welcome_speech = ?, welcome_message = ?, voice_enabled = ?, status = ?, updated_at = NOW()";
                $params = [$name, $description, $event_date, $start_time, $end_time, $expected_visitors, $location, $background_size, $background_color, $background_type, $gradient_color1, $gradient_color2, $gradient_direction, $background_media_type, $video_autoplay, $video_loop, $video_muted, $show_rfid_scanner, $show_background_image, $show_background_video, $show_custom_bg_styling, $show_checkin_card, $show_event_title, $show_time_date, $show_current_datetime, $show_admin_link, $show_footer, $show_welcome_modal, $show_confetti_effect, $welcome_modal_interval, $welcome_modal_duration, $welcome_speech, $welcome_message, $voice_enabled, $status];
                
                // Handle event logo upload
                if (isset($_FILES['event_logo']) && $_FILES['event_logo']['error'] == 0) {
                    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'svg'];
                    $filename = $_FILES['event_logo']['name'];
                    $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                    
                    if (in_array($file_ext, $allowed)) {
                        $new_filename = uniqid() . '.' . $file_ext;
                        $upload_path = ABS_EVENT_LOGOS_PATH . $new_filename;
                        
                        if (move_uploaded_file($_FILES['event_logo']['tmp_name'], $upload_path)) {
                            $sql .= ", event_logo = ?";
                            $params[] = $new_filename;
                        }
                    }
                }
                
                // Handle background image upload
                if (isset($_FILES['background_image']) && $_FILES['background_image']['error'] == 0) {
                    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                    $filename = $_FILES['background_image']['name'];
                    $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                    
                    if (in_array($file_ext, $allowed)) {
                        $new_filename = uniqid() . '.' . $file_ext;
                        $upload_path = ABS_BACKGROUND_PATH . $new_filename;
                        
                        if (move_uploaded_file($_FILES['background_image']['tmp_name'], $upload_path)) {
                            $sql .= ", background_image = ?";
                            $params[] = $new_filename;
                        }
                    }
                }
                
                // Handle background video upload
                if (isset($_FILES['background_video']) && $_FILES['background_video']['error'] == 0) {
                    $allowed = ['mp4', 'webm', 'ogv', 'avi', 'mov'];
                    $filename = $_FILES['background_video']['name'];
                    $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                    
                    if (in_array($file_ext, $allowed)) {
                        $new_filename = uniqid() . '.' . $file_ext;
                        $upload_path = ABS_BACKGROUND_PATH . $new_filename;
                        
                        if (move_uploaded_file($_FILES['background_video']['tmp_name'], $upload_path)) {
                            $sql .= ", background_video = ?";
                            $params[] = $new_filename;
                        }
                    }
                }
                
                $sql .= " WHERE id = ?";
                $params[] = $id;
                
                $stmt = $pdo->prepare($sql);
                if ($stmt->execute($params)) {
                    $_SESSION['message'] = 'Event updated successfully!';
                    $_SESSION['message_type'] = 'success';
                    // Redirect back to the same edit page
                    redirect('admin/events.php?action=edit&edit=' . $id);
                } else {
                    $_SESSION['message'] = 'Error updating event!';
                    $_SESSION['message_type'] = 'danger';
                    // Redirect back to the same edit page even on error
                    redirect('admin/events.php?action=edit&edit=' . $id);
                }
                break;
                
            case 'delete':
                $id = $_POST['id'];
                $stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
                if ($stmt->execute([$id])) {
                    $_SESSION['message'] = 'Event deleted successfully!';
                    $_SESSION['message_type'] = 'success';
                } else {
                    $_SESSION['message'] = 'Error deleting event!';
                    $_SESSION['message_type'] = 'danger';
                }
                break;
        }
        redirect('admin/events.php');
    }
}

// Get action from query string
$action = $_GET['action'] ?? 'list';
$edit_id = $_GET['edit'] ?? null;
$view_id = $_GET['view'] ?? null;

// Get events
$stmt = $pdo->query("SELECT e.*, 
    (SELECT COUNT(*) FROM event_attendance ea WHERE ea.event_id = e.id AND ea.status IN ('checked_in', 'checked_out')) as actual_visitors
    FROM events e ORDER BY e.created_at DESC");
$events = $stmt->fetchAll();

// Get event for editing
$edit_event = null;
if ($edit_id) {
    $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
    $stmt->execute([$edit_id]);
    $edit_event = $stmt->fetch();
    $action = 'edit';
}

// Get event for viewing
$view_event = null;
$event_attendance = [];
if ($view_id) {
    $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
    $stmt->execute([$view_id]);
    $view_event = $stmt->fetch();
    
    // Get attendance for this event
    $stmt = $pdo->prepare("
        SELECT ea.*, v.first_name, v.last_name, v.visitor_type, v.organization
        FROM event_attendance ea
        JOIN visitors v ON ea.visitor_id = v.id
        WHERE ea.event_id = ?
        ORDER BY ea.check_in_time DESC
    ");
    $stmt->execute([$view_id]);
    $event_attendance = $stmt->fetchAll();
    
    $action = 'view';
}

include '../includes/header.php';
?>

<?php if ($action == 'list'): ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h2">
        <i class="fas fa-calendar"></i> Events Management
    </h1>
    <a href="?action=add" class="btn btn-primary">
        <i class="fas fa-plus"></i> Add New Event
    </a>
</div>

<div class="card">
    <div class="card-body">
        <?php if (!empty($events)): ?>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Logo</th>
                        <th>Event Name</th>
                        <th>Date & Time</th>
                        <th>Location</th>
                        <th>Expected/Actual</th>
                        <th>Status</th>
                        <th>Display Options</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($events as $event): ?>
                    <tr>
                        <td>
                            <?php if ($event['event_logo'] && file_exists(ABS_EVENT_LOGOS_PATH . $event['event_logo'])): ?>
                                <img src="<?php echo BASE_URL . EVENT_LOGOS_PATH . htmlspecialchars($event['event_logo']); ?>" 
                                     alt="Event Logo" 
                                     class="img-thumbnail"
                                     style="width: 40px; height: 40px; object-fit: cover;">
                            <?php else: ?>
                                <div class="text-center text-muted" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; border: 1px dashed #ccc; border-radius: 4px;">
                                    <i class="fas fa-image"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($event['name']); ?></strong>
                            <?php if ($event['description']): ?>
                            <br><small class="text-muted"><?php echo htmlspecialchars($event['description']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div><?php echo date('M d, Y', strtotime($event['event_date'])); ?></div>
                            <small class="text-muted">
                                <?php echo date('h:i A', strtotime($event['start_time'])); ?> - 
                                <?php echo date('h:i A', strtotime($event['end_time'])); ?>
                            </small>
                        </td>
                        <td>
                            <?php if ($event['location']): ?>
                                <i class="fas fa-map-marker-alt text-muted me-1"></i>
                                <?php echo htmlspecialchars($event['location']); ?>
                            <?php else: ?>
                                <span class="text-muted">Not specified</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="me-2">
                                    <div class="fw-bold text-primary"><?php echo $event['actual_visitors']; ?></div>
                                    <small class="text-muted">Actual</small>
                                </div>
                                <div class="text-muted">/</div>
                                <div class="ms-2">
                                    <div class="fw-bold text-secondary"><?php echo $event['expected_visitors']; ?></div>
                                    <small class="text-muted">Expected</small>
                                </div>
                            </div>
                            <?php if ($event['expected_visitors'] > 0): ?>
                            <div class="progress mt-1" style="height: 4px;">
                                <div class="progress-bar" role="progressbar" 
                                     style="width: <?php echo min(100, ($event['actual_visitors'] / $event['expected_visitors']) * 100); ?>%">
                                </div>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge bg-<?php echo $event['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                <?php echo ucfirst($event['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="d-flex flex-column">
                                <small class="<?php echo ($event['show_rfid_scanner'] ?? 1) ? 'text-success' : 'text-muted'; ?>">
                                    <i class="fas fa-qrcode"></i> Scanner: <?php echo ($event['show_rfid_scanner'] ?? 1) ? 'On' : 'Off'; ?>
                                </small>
                                <small class="<?php echo ($event['show_checkin_card'] ?? 1) ? 'text-success' : 'text-muted'; ?>">
                                    <i class="fas fa-square"></i> Card: <?php echo ($event['show_checkin_card'] ?? 1) ? 'On' : 'Off'; ?>
                                </small>
                                <small class="<?php echo ($event['show_background_image'] ?? 1) ? 'text-success' : 'text-muted'; ?>">
                                    <i class="fas fa-image"></i> Background: <?php echo ($event['show_background_image'] ?? 1) ? 'On' : 'Off'; ?>
                                </small>
                                <small class="<?php echo ($event['show_welcome_modal'] ?? 1) ? 'text-success' : 'text-muted'; ?>">
                                    <i class="fas fa-window-maximize"></i> Welcome Modal: <?php echo ($event['show_welcome_modal'] ?? 1) ? 'On' : 'Off'; ?>
                                </small>
                                <small class="<?php echo (!empty($event['welcome_message']) && trim($event['welcome_message']) !== '') ? 'text-info' : 'text-muted'; ?>">
                                    <i class="fas fa-envelope"></i> Custom Message: <?php echo (!empty($event['welcome_message']) && trim($event['welcome_message']) !== '') ? 'Yes' : 'Default'; ?>
                                </small>
                                <small class="<?php echo (!empty($event['welcome_speech']) && trim($event['welcome_speech']) !== '') ? 'text-info' : 'text-muted'; ?>">
                                    <i class="fas fa-comment-dots"></i> Custom Speech: <?php echo (!empty($event['welcome_speech']) && trim($event['welcome_speech']) !== '') ? 'Yes' : 'Default'; ?>
                                </small>
                                <small class="<?php echo ($event['voice_enabled'] ?? 0) ? 'text-info' : 'text-muted'; ?>">
                                    <i class="fas fa-volume-up"></i> Voice: <?php echo ($event['voice_enabled'] ?? 0) ? 'On' : 'Off'; ?>
                                </small>
                                <small class="<?php echo ($event['show_confetti_effect'] ?? 1) ? 'text-warning' : 'text-muted'; ?>">
                                    <i class="fas fa-magic"></i> Confetti: <?php echo ($event['show_confetti_effect'] ?? 1) ? 'On' : 'Off'; ?>
                                </small>
                            </div>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="?view=<?php echo $event['id']; ?>" class="btn btn-outline-info">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="?edit=<?php echo $event['id']; ?>" class="btn btn-outline-primary">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $event['id']; ?>">
                                    <button type="submit" class="btn btn-outline-danger">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="text-center py-5">
            <i class="fas fa-calendar-plus fa-3x text-muted mb-3"></i>
            <h4>No Events Found</h4>
            <p class="text-muted">Create your first event to get started</p>
            <a href="?action=add" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add New Event
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($action == 'add' || $action == 'edit'): ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h2">
        <i class="fas fa-<?php echo $action == 'add' ? 'plus' : 'edit'; ?>"></i> 
        <?php echo $action == 'add' ? 'Add New Event' : 'Edit Event'; ?>
    </h1>
    <a href="events.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Back to Events
    </a>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="<?php echo $action; ?>">
            <?php if ($action == 'edit'): ?>
            <input type="hidden" name="id" value="<?php echo $edit_event['id']; ?>">
            <?php endif; ?>
            
            <!-- Tab Navigation -->
            <ul class="nav nav-tabs mb-4" id="eventTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="basic-info-tab" data-bs-toggle="tab" data-bs-target="#basic-info" type="button" role="tab" aria-controls="basic-info" aria-selected="true">
                        <i class="fas fa-info-circle me-2"></i>Basic Information
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="display-options-tab" data-bs-toggle="tab" data-bs-target="#display-options" type="button" role="tab" aria-controls="display-options" aria-selected="false">
                        <i class="fas fa-eye me-2"></i>Display Options
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="welcome-config-tab" data-bs-toggle="tab" data-bs-target="#welcome-config" type="button" role="tab" aria-controls="welcome-config" aria-selected="false">
                        <i class="fas fa-hand-wave me-2"></i>Welcome Configuration
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="background-settings-tab" data-bs-toggle="tab" data-bs-target="#background-settings" type="button" role="tab" aria-controls="background-settings" aria-selected="false">
                        <i class="fas fa-image me-2"></i>Background & Styling
                    </button>
                </li>
            </ul>

            <!-- Tab Content -->
            <div class="tab-content" id="eventTabsContent">
                <!-- Basic Information Tab -->
                <div class="tab-pane fade show active" id="basic-info" role="tabpanel" aria-labelledby="basic-info-tab">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="name" class="form-label">Event Name *</label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?php echo $edit_event ? htmlspecialchars($edit_event['name']) : ''; ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3"><?php echo $edit_event ? htmlspecialchars($edit_event['description']) : ''; ?></textarea>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="expected_visitors" class="form-label">Expected Visitors</label>
                                        <input type="number" class="form-control" id="expected_visitors" name="expected_visitors" 
                                               value="<?php echo $edit_event ? $edit_event['expected_visitors'] : '0'; ?>" min="0">
                                        <small class="form-text text-muted">Total number of visitors expected for this event</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="location" class="form-label">Location</label>
                                        <input type="text" class="form-control" id="location" name="location" 
                                               value="<?php echo $edit_event ? htmlspecialchars($edit_event['location']) : ''; ?>"
                                               placeholder="e.g., Main Hall, Conference Room A">
                                        <small class="form-text text-muted">Event venue or location</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="event_date" class="form-label">Event Date *</label>
                                        <input type="date" class="form-control" id="event_date" name="event_date" 
                                               value="<?php echo $edit_event ? $edit_event['event_date'] : ''; ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="start_time" class="form-label">Start Time *</label>
                                        <input type="time" class="form-control" id="start_time" name="start_time" 
                                               value="<?php echo $edit_event ? $edit_event['start_time'] : ''; ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="end_time" class="form-label">End Time *</label>
                                        <input type="time" class="form-control" id="end_time" name="end_time" 
                                               value="<?php echo $edit_event ? $edit_event['end_time'] : ''; ?>" required>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="status" class="form-label">Event Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="active" <?php echo ($edit_event && $edit_event['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo ($edit_event && $edit_event['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="event_logo" class="form-label">Event Logo</label>
                                <input type="file" class="form-control" id="event_logo" name="event_logo" accept="image/*">
                                <small class="form-text text-muted">Upload an event logo (JPG, PNG, GIF, SVG). Recommended size: 200x200px or larger, square format.</small>
                                <?php if ($edit_event && $edit_event['event_logo']): ?>
                                    <div class="mt-2">
                                        <img src="<?php echo BASE_URL . EVENT_LOGOS_PATH . htmlspecialchars($edit_event['event_logo']); ?>" 
                                             alt="Current Logo" 
                                             class="img-thumbnail" 
                                             style="max-width: 150px; max-height: 150px;">
                                        <small class="d-block text-muted">Current event logo</small>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Display Options Tab -->
                <div class="tab-pane fade" id="display-options" role="tabpanel" aria-labelledby="display-options-tab">
                    <div class="row">
                        <div class="col-md-6">
                            <h5 class="mb-3"><i class="fas fa-desktop me-2"></i>Main Display Elements</h5>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="show_checkin_card" name="show_checkin_card" value="1" 
                                       <?php echo ($edit_event && isset($edit_event['show_checkin_card']) && $edit_event['show_checkin_card']) || (!$edit_event) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="show_checkin_card">
                                    <strong>Show Check-in Card Container</strong>
                                </label>
                                <small class="form-text text-muted d-block">Display the main check-in interface card</small>
                            </div>
                            
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="show_rfid_scanner" name="show_rfid_scanner" value="1" 
                                       <?php echo ($edit_event && isset($edit_event['show_rfid_scanner']) && $edit_event['show_rfid_scanner']) || (!$edit_event) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="show_rfid_scanner">
                                    <strong>Show RFID Scanner</strong>
                                </label>
                                <small class="form-text text-muted d-block">Display RFID scanner on check-in page</small>
                            </div>
                            
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="show_event_title" name="show_event_title" value="1" 
                                       <?php echo ($edit_event && isset($edit_event['show_event_title']) && $edit_event['show_event_title']) || (!$edit_event) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="show_event_title">
                                    <strong>Show Event Title</strong>
                                </label>
                                <small class="form-text text-muted d-block">Display event name on check-in page</small>
                            </div>
                            
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="show_time_date" name="show_time_date" value="1" 
                                       <?php echo ($edit_event && isset($edit_event['show_time_date']) && $edit_event['show_time_date']) || (!$edit_event) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="show_time_date">
                                    <strong>Show Event Time & Date</strong>
                                </label>
                                <small class="form-text text-muted d-block">Display scheduled event date and time</small>
                            </div>
                            
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="show_current_datetime" name="show_current_datetime" value="1" 
                                       <?php echo ($edit_event && isset($edit_event['show_current_datetime']) && $edit_event['show_current_datetime']) || (!$edit_event) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="show_current_datetime">
                                    <strong>Show Current Date & Time Clock</strong>
                                </label>
                                <small class="form-text text-muted d-block">Display live current date and time</small>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <h5 class="mb-3"><i class="fas fa-cog me-2"></i>Navigation & Footer</h5>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="show_admin_link" name="show_admin_link" value="1" 
                                       <?php echo ($edit_event && isset($edit_event['show_admin_link']) && $edit_event['show_admin_link']) || (!$edit_event) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="show_admin_link">
                                    <strong>Show Administrator Login Link</strong>
                                </label>
                                <small class="form-text text-muted d-block">Display link to admin panel</small>
                            </div>
                            
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="show_footer" name="show_footer" value="1" 
                                       <?php echo ($edit_event && isset($edit_event['show_footer']) && $edit_event['show_footer']) || (!$edit_event) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="show_footer">
                                    <strong>Show Footer</strong>
                                </label>
                                <small class="form-text text-muted d-block">Display footer on check-in page</small>
                            </div>
                            
                            <h5 class="mb-3 mt-4"><i class="fas fa-magic me-2"></i>Visual Effects</h5>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="show_confetti_effect" name="show_confetti_effect" value="1" 
                                       <?php echo ($edit_event && isset($edit_event['show_confetti_effect']) && $edit_event['show_confetti_effect']) || (!$edit_event) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="show_confetti_effect">
                                    <i class="fas fa-magic text-warning"></i> <strong>Show Confetti Effect</strong>
                                </label>
                                <small class="form-text text-muted d-block">Adds celebratory confetti animation on visitor welcome</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Welcome Configuration Tab -->
                <div class="tab-pane fade" id="welcome-config" role="tabpanel" aria-labelledby="welcome-config-tab">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-check mb-4">
                                <input class="form-check-input" type="checkbox" id="show_welcome_modal" name="show_welcome_modal" value="1" 
                                       <?php echo ($edit_event && isset($edit_event['show_welcome_modal']) && $edit_event['show_welcome_modal']) || (!$edit_event) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="show_welcome_modal">
                                    <h5><i class="fas fa-window-maximize me-2"></i><strong>Enable Welcome Modal</strong></h5>
                                </label>
                                <small class="form-text text-muted">Show welcome modal with visitor photo on check-in</small>
                            </div>
                            
                            <div id="welcome-modal-options" style="display: <?php echo ($edit_event && isset($edit_event['show_welcome_modal']) && $edit_event['show_welcome_modal']) || (!$edit_event) ? 'block' : 'none'; ?>;">
                                <div class="row mb-4">
                                    <div class="col-md-6">
                                        <div class="card">
                                            <div class="card-header">
                                                <h6 class="mb-0"><i class="fas fa-clock me-2"></i>Timing Settings</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="mb-3">
                                                    <label for="welcome_modal_interval" class="form-label">Display Delay (seconds)</label>
                                                    <input type="number" class="form-control" id="welcome_modal_interval" name="welcome_modal_interval" 
                                                           value="<?php echo $edit_event['welcome_modal_interval'] ?? 0; ?>" min="0" max="300">
                                                    <small class="form-text text-muted">0 = Show immediately after check-in</small>
                                                </div>
                                                <div class="mb-3">
                                                    <label for="welcome_modal_duration" class="form-label">Display Duration (seconds)</label>
                                                    <input type="number" class="form-control" id="welcome_modal_duration" name="welcome_modal_duration" 
                                                           value="<?php echo $edit_event['welcome_modal_duration'] ?? 8; ?>" min="0" max="60">
                                                    <small class="form-text text-muted">How long modal stays open. 0 = Wait for next visitor check-in</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="card">
                                            <div class="card-header">
                                                <h6 class="mb-0"><i class="fas fa-volume-up me-2"></i>Voice Settings</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="form-check mb-3">
                                                    <input class="form-check-input" type="checkbox" id="voice_enabled" name="voice_enabled" value="1" 
                                                           <?php echo ($edit_event && isset($edit_event['voice_enabled']) && $edit_event['voice_enabled']) ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="voice_enabled">
                                                        <i class="fas fa-volume-up text-info"></i> <strong>Enable Voice Reading</strong>
                                                    </label>
                                                    <small class="form-text text-muted d-block">When enabled, the welcome speech will be read aloud using text-to-speech</small>
                                                </div>
                                                
                                                <div class="alert alert-info">
                                                    <small>
                                                        <i class="fas fa-info-circle me-2"></i>
                                                        Voice will read the "Welcome Speech" text when visitors check in
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="card">
                                            <div class="card-header">
                                                <h6 class="mb-0"><i class="fas fa-eye me-2"></i>Visual Welcome Message</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="mb-3">
                                                    <label for="welcome_message" class="form-label">Welcome Message Display</label>
                                                    <textarea class="form-control" id="welcome_message" name="welcome_message" rows="3" 
                                                              placeholder="Welcome to [Event Name]! Thank you for joining us today."><?php echo $edit_event ? htmlspecialchars($edit_event['welcome_message'] ?? 'Welcome to [Event Name]! Thank you for joining us today.') : 'Welcome to [Event Name]! Thank you for joining us today.'; ?></textarea>
                                                    <small class="form-text text-muted">Short visual message displayed in the welcome modal</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="card">
                                            <div class="card-header">
                                                <h6 class="mb-0"><i class="fas fa-comment-dots me-2"></i>Voice Welcome Speech</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="mb-3">
                                                    <label for="welcome_speech" class="form-label">Welcome Speech (Text-to-Speech)</label>
                                                    <textarea class="form-control" id="welcome_speech" name="welcome_speech" rows="3" 
                                                              placeholder="Thank you for attending our [Event Name]! We're delighted to have you with us today."><?php echo $edit_event ? htmlspecialchars($edit_event['welcome_speech'] ?? 'Thank you for attending our [Event Name]! We\'re delighted to have you with us today.') : 'Thank you for attending our [Event Name]! We\'re delighted to have you with us today.'; ?></textarea>
                                                    <small class="form-text text-muted">Detailed speech text for voice reading (when voice is enabled)</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="alert alert-warning mt-3">
                                    <h6><i class="fas fa-tags me-2"></i>Available Placeholders:</h6>
                                    <p class="mb-1"><code>[Event Name]</code> - Will be replaced with the actual event name</p>
                                    <p class="mb-1"><code>[First Name]</code> - Will be replaced with visitor's first name</p>
                                    <p class="mb-0"><code>[Last Name]</code> - Will be replaced with visitor's last name</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Background & Styling Tab -->
                <div class="tab-pane fade" id="background-settings" role="tabpanel" aria-labelledby="background-settings-tab">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="fas fa-image me-2"></i>Background Media Settings</h6>
                                </div>
                                <div class="card-body">
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" id="show_background_image" name="show_background_image" value="1" 
                                               <?php echo ($edit_event && isset($edit_event['show_background_image']) && $edit_event['show_background_image']) || (!$edit_event) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="show_background_image">
                                            <strong><i class="fas fa-image me-2"></i>Show Background Image on Check-in Page</strong>
                                        </label>
                                        <small class="form-text text-muted d-block">Enable/disable background image display</small>
                                    </div>
                                    
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" id="show_background_video" name="show_background_video" value="1" 
                                               <?php echo ($edit_event && isset($edit_event['show_background_video']) && $edit_event['show_background_video']) || (!$edit_event) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="show_background_video">
                                            <strong><i class="fas fa-video me-2"></i>Show Background Video on Check-in Page</strong>
                                        </label>
                                        <small class="form-text text-muted d-block">Enable/disable background video display</small>
                                    </div>
                                    
                                    <!-- Background Media Type Selection -->
                                    <div class="mb-3">
                                        <label class="form-label">Background Media Type</label>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="background_media_type" id="background_media_image" value="image" 
                                                   <?php echo (!$edit_event || ($edit_event['background_media_type'] ?? 'image') == 'image') ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="background_media_image">
                                                <i class="fas fa-image me-2"></i><strong>Background Image</strong>
                                            </label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="background_media_type" id="background_media_video" value="video" 
                                                   <?php echo ($edit_event && ($edit_event['background_media_type'] ?? 'image') == 'video') ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="background_media_video">
                                                <i class="fas fa-video me-2"></i><strong>Background Video</strong>
                                            </label>
                                        </div>
                                    </div>
                                    
                                    <!-- Background Image Options -->
                                    <div id="image-options" style="display: <?php echo (!$edit_event || ($edit_event['background_media_type'] ?? 'image') == 'image') ? 'block' : 'none'; ?>;">
                                        <div class="mb-3">
                                            <label for="background_image" class="form-label">Background Image</label>
                                            <input type="file" class="form-control" id="background_image" name="background_image" accept="image/*">
                                            <small class="form-text text-muted">Upload background image for check-in/check-out page (JPG, PNG, GIF)</small>
                                        </div>
                                    </div>
                                    
                                    <!-- Background Video Options -->
                                    <div id="video-options" style="display: <?php echo ($edit_event && ($edit_event['background_media_type'] ?? 'image') == 'video') ? 'block' : 'none'; ?>;">
                                        <div class="mb-3">
                                            <label for="background_video" class="form-label">Background Video</label>
                                            <input type="file" class="form-control" id="background_video" name="background_video" accept="video/*">
                                            <small class="form-text text-muted">Upload background video for check-in/check-out page (MP4, WebM, OGV). Recommended: MP4 format for best compatibility.</small>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-check mb-2">
                                                    <input class="form-check-input" type="checkbox" id="video_autoplay" name="video_autoplay" value="1" 
                                                           <?php echo ($edit_event && isset($edit_event['video_autoplay']) && $edit_event['video_autoplay']) || (!$edit_event) ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="video_autoplay">
                                                        <strong>Autoplay</strong>
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-check mb-2">
                                                    <input class="form-check-input" type="checkbox" id="video_loop" name="video_loop" value="1" 
                                                           <?php echo ($edit_event && isset($edit_event['video_loop']) && $edit_event['video_loop']) || (!$edit_event) ? 'checked' : ''; ?>>
                                                    <label class="form-check-label" for="video_loop">
                                                        <strong>Loop</strong>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="form-check mb-3">
                                            <input class="form-check-input" type="checkbox" id="video_muted" name="video_muted" value="1" 
                                                   <?php echo ($edit_event && isset($edit_event['video_muted']) && $edit_event['video_muted']) || (!$edit_event) ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="video_muted">
                                                <strong>Muted</strong>
                                            </label>
                                            <small class="form-text text-muted d-block">Recommended to keep muted for autoplay to work in most browsers</small>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="background_size" class="form-label">Background Media Size</label>
                                        <select class="form-select" id="background_size" name="background_size">
                                            <option value="cover" <?php echo ($edit_event && $edit_event['background_size'] == 'cover') || (!$edit_event) ? 'selected' : ''; ?>>
                                                Cover (Fill entire container, may crop)
                                            </option>
                                            <option value="contain" <?php echo ($edit_event && $edit_event['background_size'] == 'contain') ? 'selected' : ''; ?>>
                                                Contain (Show entire media, may have borders)
                                            </option>
                                        </select>
                                        <small class="form-text text-muted">Choose how the background media fits the screen</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <?php if ($edit_event): ?>
                                <?php if (($edit_event['background_media_type'] ?? 'image') == 'video' && $edit_event['background_video'] && file_exists(ABS_BACKGROUND_PATH . $edit_event['background_video'])): ?>
                                <!-- Current Background Video -->
                                <div class="card mb-3">
                                    <div class="card-header">
                                        <h6 class="mb-0"><i class="fas fa-video me-2"></i>Current Background Video</h6>
                                    </div>
                                    <div class="card-body text-center">
                                        <video class="img-fluid rounded shadow-sm" style="max-width: 100%; max-height: 200px; object-fit: cover;" controls>
                                            <source src="<?php echo BASE_URL . BACKGROUND_PATH . $edit_event['background_video']; ?>" type="video/mp4">
                                            Your browser does not support the video tag.
                                        </video>
                                        <p class="small text-muted mt-2 mb-0">
                                            <i class="fas fa-info-circle me-1"></i>Upload a new video to replace this one
                                        </p>
                                        <p class="small text-muted mb-0">
                                            <strong>File:</strong> <?php echo htmlspecialchars($edit_event['background_video']); ?>
                                        </p>
                                        <div class="mt-2">
                                            <?php if ($edit_event['video_autoplay'] ?? 0): ?>
                                                <span class="badge bg-success me-1"><i class="fas fa-play"></i> Autoplay</span>
                                            <?php endif; ?>
                                            <?php if ($edit_event['video_loop'] ?? 0): ?>
                                                <span class="badge bg-info me-1"><i class="fas fa-sync"></i> Loop</span>
                                            <?php endif; ?>
                                            <?php if ($edit_event['video_muted'] ?? 0): ?>
                                                <span class="badge bg-secondary"><i class="fas fa-volume-mute"></i> Muted</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php elseif (($edit_event['background_media_type'] ?? 'image') == 'image' && $edit_event['background_image'] && file_exists(ABS_BACKGROUND_PATH . $edit_event['background_image'])): ?>
                                <!-- Current Background Image -->
                                <div class="card mb-3">
                                    <div class="card-header">
                                        <h6 class="mb-0"><i class="fas fa-image me-2"></i>Current Background Image</h6>
                                    </div>
                                    <div class="card-body text-center">
                                        <img src="<?php echo BASE_URL . BACKGROUND_PATH . $edit_event['background_image']; ?>" 
                                             alt="Current Background" 
                                             class="img-fluid rounded shadow-sm" 
                                             style="max-width: 100%; max-height: 200px; object-fit: cover;">
                                        <p class="small text-muted mt-2 mb-0">
                                            <i class="fas fa-info-circle me-1"></i>Upload a new image to replace this one
                                        </p>
                                        <p class="small text-muted mb-0">
                                            <strong>File:</strong> <?php echo htmlspecialchars($edit_event['background_image']); ?>
                                        </p>
                                    </div>
                                </div>
                                <?php else: ?>
                                <!-- No Background Media -->
                                <div class="card mb-3">
                                    <div class="card-header">
                                        <h6 class="mb-0"><i class="fas fa-photo-video me-2"></i>Background Media</h6>
                                    </div>
                                    <div class="card-body text-center">
                                        <div class="bg-light rounded p-4 mb-2" style="min-height: 120px; display: flex; align-items: center; justify-content: center;">
                                            <div class="text-muted">
                                                <i class="fas fa-photo-video fa-3x mb-2"></i>
                                                <p class="mb-0">No background media uploaded</p>
                                            </div>
                                        </div>
                                        <p class="small text-muted mb-0">
                                            <i class="fas fa-upload me-1"></i>Upload an image or video using the options above
                                        </p>
                                    </div>
                                </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Color Settings Row -->
                    <div class="row mt-4">
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="fas fa-palette me-2"></i>Background Color Settings</h6>
                                </div>
                                <div class="card-body">
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" id="show_custom_bg_styling" name="show_custom_bg_styling" value="1" 
                                               <?php echo ($edit_event && isset($edit_event['show_custom_bg_styling']) && $edit_event['show_custom_bg_styling']) || (!$edit_event) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="show_custom_bg_styling">
                                            <strong><i class="fas fa-layer-group me-2"></i>Enable Custom Background Styling</strong>
                                        </label>
                                        <small class="form-text text-muted d-block">Apply glassmorphism effects and custom container styling (disable for raw video/image backgrounds)</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Background Type</label>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="background_type" id="background_type_solid" value="solid" 
                                                   <?php echo (!$edit_event || ($edit_event['background_type'] ?? 'solid') == 'solid') ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="background_type_solid">
                                                <strong>Solid Color</strong>
                                            </label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="background_type" id="background_type_gradient" value="gradient" 
                                                   <?php echo ($edit_event && ($edit_event['background_type'] ?? 'solid') == 'gradient') ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="background_type_gradient">
                                                <strong>Gradient</strong>
                                            </label>
                                        </div>
                                    </div>
                                    
                                    <!-- Solid Color Options -->
                                    <div id="solid-color-options" style="display: <?php echo (!$edit_event || ($edit_event['background_type'] ?? 'solid') == 'solid') ? 'block' : 'none'; ?>;">
                                        <div class="mb-3">
                                            <label for="background_color" class="form-label">Background Color</label>
                                            <input type="color" class="form-control form-control-color" id="background_color" name="background_color" 
                                                   value="<?php echo $edit_event['background_color'] ?? '#667eea'; ?>" title="Choose background color">
                                            <small class="form-text text-muted">Select a solid background color</small>
                                        </div>
                                    </div>
                                    
                                    <!-- Gradient Options -->
                                    <div id="gradient-options" style="display: <?php echo ($edit_event && ($edit_event['background_type'] ?? 'solid') == 'gradient') ? 'block' : 'none'; ?>;">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="gradient_color1" class="form-label">Start Color</label>
                                                    <input type="color" class="form-control form-control-color" id="gradient_color1" name="gradient_color1" 
                                                           value="<?php echo $edit_event['gradient_color1'] ?? '#667eea'; ?>" title="Choose gradient start color">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="gradient_color2" class="form-label">End Color</label>
                                                    <input type="color" class="form-control form-control-color" id="gradient_color2" name="gradient_color2" 
                                                           value="<?php echo $edit_event['gradient_color2'] ?? '#764ba2'; ?>" title="Choose gradient end color">
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="gradient_direction" class="form-label">Gradient Direction</label>
                                            <select class="form-select" id="gradient_direction" name="gradient_direction">
                                                <option value="to bottom" <?php echo ($edit_event && ($edit_event['gradient_direction'] ?? 'to bottom') == 'to bottom') ? 'selected' : ''; ?>>Top to Bottom</option>
                                                <option value="to top" <?php echo ($edit_event && ($edit_event['gradient_direction'] ?? '') == 'to top') ? 'selected' : ''; ?>>Bottom to Top</option>
                                                <option value="to right" <?php echo ($edit_event && ($edit_event['gradient_direction'] ?? '') == 'to right') ? 'selected' : ''; ?>>Left to Right</option>
                                                <option value="to left" <?php echo ($edit_event && ($edit_event['gradient_direction'] ?? '') == 'to left') ? 'selected' : ''; ?>>Right to Left</option>
                                                <option value="45deg" <?php echo ($edit_event && ($edit_event['gradient_direction'] ?? '') == '45deg') ? 'selected' : ''; ?>>Diagonal (Top-Left to Bottom-Right)</option>
                                                <option value="135deg" <?php echo ($edit_event && ($edit_event['gradient_direction'] ?? '') == '135deg') ? 'selected' : ''; ?>>Diagonal (Top-Right to Bottom-Left)</option>
                                                <option value="to bottom right" <?php echo ($edit_event && ($edit_event['gradient_direction'] ?? '') == 'to bottom right') ? 'selected' : ''; ?>>Top-Left to Bottom-Right</option>
                                                <option value="to bottom left" <?php echo ($edit_event && ($edit_event['gradient_direction'] ?? '') == 'to bottom left') ? 'selected' : ''; ?>>Top-Right to Bottom-Left</option>
                                            </select>
                                            <small class="form-text text-muted">Choose the direction of the gradient effect</small>
                                        </div>
                                    </div>
                                    
                                    <div class="alert alert-info">
                                        <small>
                                            <i class="fas fa-info-circle me-2"></i>
                                            The background color/gradient is always displayed. When a background image is also set, the color appears behind/underneath the image.
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="fas fa-preview me-2"></i>Background Preview</h6>
                                </div>
                                <div class="card-body">
                                    <div class="text-center">
                                        <div class="border rounded p-3" id="background-preview" 
                                             style="background: <?php 
                                                if ($edit_event && ($edit_event['background_type'] ?? 'solid') == 'gradient') {
                                                    echo 'linear-gradient(' . ($edit_event['gradient_direction'] ?? 'to bottom') . ', ' . ($edit_event['gradient_color1'] ?? '#667eea') . ', ' . ($edit_event['gradient_color2'] ?? '#764ba2') . ')';
                                                } else {
                                                    echo $edit_event['background_color'] ?? '#667eea';
                                                }
                                             ?>; min-height: 80px; display: flex; align-items: center; justify-content: center; color: white; font-weight: 500;">
                                            <span>Background Preview</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Submit Button -->
            <div class="text-end mt-4 pt-3 border-top">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-save me-2"></i> 
                    <?php echo $action == 'add' ? 'Create Event' : 'Update Event'; ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Show/hide welcome modal options based on checkbox
    const welcomeModalCheckbox = document.getElementById('show_welcome_modal');
    const welcomeModalOptions = document.getElementById('welcome-modal-options');
    
    if (welcomeModalCheckbox && welcomeModalOptions) {
        welcomeModalCheckbox.addEventListener('change', function() {
            welcomeModalOptions.style.display = this.checked ? 'block' : 'none';
        });
    }
    
    // Background type radio buttons
    const solidRadio = document.getElementById('background_type_solid');
    const gradientRadio = document.getElementById('background_type_gradient');
    const solidOptions = document.getElementById('solid-color-options');
    const gradientOptions = document.getElementById('gradient-options');
    
    function toggleBackgroundOptions() {
        if (solidRadio && gradientRadio && solidOptions && gradientOptions) {
            if (solidRadio.checked) {
                solidOptions.style.display = 'block';
                gradientOptions.style.display = 'none';
            } else if (gradientRadio.checked) {
                solidOptions.style.display = 'none';
                gradientOptions.style.display = 'block';
            }
            updateBackgroundPreview();
        }
    }
    
    if (solidRadio && gradientRadio) {
        solidRadio.addEventListener('change', toggleBackgroundOptions);
        gradientRadio.addEventListener('change', toggleBackgroundOptions);
    }
    
    // Background media type radio buttons
    const imageRadio = document.getElementById('background_media_image');
    const videoRadio = document.getElementById('background_media_video');
    const imageOptions = document.getElementById('image-options');
    const videoOptions = document.getElementById('video-options');
    
    function toggleMediaOptions() {
        if (imageRadio && videoRadio && imageOptions && videoOptions) {
            if (imageRadio.checked) {
                imageOptions.style.display = 'block';
                videoOptions.style.display = 'none';
            } else if (videoRadio.checked) {
                imageOptions.style.display = 'none';
                videoOptions.style.display = 'block';
            }
        }
    }
    
    if (imageRadio && videoRadio) {
        imageRadio.addEventListener('change', toggleMediaOptions);
        videoRadio.addEventListener('change', toggleMediaOptions);
    }
    
    // Update background preview
    function updateBackgroundPreview() {
        const preview = document.getElementById('background-preview');
        if (!preview) return;
        
        if (gradientRadio && gradientRadio.checked) {
            const color1 = document.getElementById('gradient_color1')?.value || '#667eea';
            const color2 = document.getElementById('gradient_color2')?.value || '#764ba2';
            const direction = document.getElementById('gradient_direction')?.value || 'to bottom';
            preview.style.background = `linear-gradient(${direction}, ${color1}, ${color2})`;
        } else {
            const color = document.getElementById('background_color')?.value || '#667eea';
            preview.style.background = color;
        }
    }
    
    // Add event listeners for color changes
    const backgroundColorInput = document.getElementById('background_color');
    const gradientColor1Input = document.getElementById('gradient_color1');
    const gradientColor2Input = document.getElementById('gradient_color2');
    const gradientDirectionSelect = document.getElementById('gradient_direction');
    
    if (backgroundColorInput) {
        backgroundColorInput.addEventListener('change', updateBackgroundPreview);
    }
    if (gradientColor1Input) {
        gradientColor1Input.addEventListener('change', updateBackgroundPreview);
    }
    if (gradientColor2Input) {
        gradientColor2Input.addEventListener('change', updateBackgroundPreview);
    }
    if (gradientDirectionSelect) {
        gradientDirectionSelect.addEventListener('change', updateBackgroundPreview);
    }
    
    // Initial setup
    toggleBackgroundOptions();
    toggleMediaOptions();
    
    // Validate form before submission
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', function(e) {
            const name = document.getElementById('name').value.trim();
            const eventDate = document.getElementById('event_date').value;
            const startTime = document.getElementById('start_time').value;
            const endTime = document.getElementById('end_time').value;
            
            if (!name || !eventDate || !startTime || !endTime) {
                e.preventDefault();
                alert('Please fill in all required fields (Name, Date, Start Time, End Time)');
                // Switch to basic info tab if validation fails
                const basicInfoTab = new bootstrap.Tab(document.getElementById('basic-info-tab'));
                basicInfoTab.show();
            }
        });
    }
});
</script>

<?php elseif ($action == 'view' && $view_event): ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h2">
        <i class="fas fa-eye"></i> <?php echo htmlspecialchars($view_event['name']); ?>
    </h1>
    <div>
        <a href="?edit=<?php echo $view_event['id']; ?>" class="btn btn-primary">
            <i class="fas fa-edit"></i> Edit Event
        </a>
        <a href="events.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Events
        </a>
    </div>
</div>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Event Details</h5>
            </div>
            <div class="card-body">
                <table class="table table-borderless">
                    <tr>
                        <td><strong>Date:</strong></td>
                        <td><?php echo date('M d, Y', strtotime($view_event['event_date'])); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Time:</strong></td>
                        <td>
                            <?php echo date('h:i A', strtotime($view_event['start_time'])); ?> - 
                            <?php echo date('h:i A', strtotime($view_event['end_time'])); ?>
                        </td>
                    </tr>
                    <?php if ($view_event['location']): ?>
                    <tr>
                        <td><strong>Location:</strong></td>
                        <td>
                            <i class="fas fa-map-marker-alt text-muted me-1"></i>
                            <?php echo htmlspecialchars($view_event['location']); ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($view_event['expected_visitors'] > 0): ?>
                    <tr>
                        <td><strong>Expected Visitors:</strong></td>
                        <td>
                            <span class="badge bg-info"><?php echo number_format($view_event['expected_visitors']); ?></span>
                        </td>
                    </tr>
                    <?php endif; ?>
                    <tr>
                        <td><strong>Status:</strong></td>
                        <td>
                            <span class="badge bg-<?php echo $view_event['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                <?php echo ucfirst($view_event['status']); ?>
                            </span>
                        </td>
                    </tr>
                </table>
                
                <?php if ($view_event['description']): ?>
                <hr>
                <h6>Description</h6>
                <p><?php echo nl2br(htmlspecialchars($view_event['description'])); ?></p>
                <?php endif; ?>
                
                <?php if ($view_event['welcome_message'] || $view_event['welcome_speech']): ?>
                <hr>
                <h6>Welcome Content</h6>
                
                <?php if ($view_event['welcome_message']): ?>
                <div class="alert alert-primary mb-3">
                    <i class="fas fa-envelope me-2"></i>
                    <strong>Visual Welcome Message:</strong><br>
                    <?php echo nl2br(htmlspecialchars($view_event['welcome_message'])); ?>
                </div>
                <?php endif; ?>
                
                <?php if ($view_event['welcome_speech']): ?>
                <div class="alert alert-info mb-0">
                    <i class="fas fa-comment-dots me-2"></i>
                    <strong>Voice Welcome Speech:</strong><br>
                    <?php echo nl2br(htmlspecialchars($view_event['welcome_speech'])); ?>
                </div>
                <?php endif; ?>
                
                <div class="mt-2 mb-2">
                    <?php if ($view_event['voice_enabled'] ?? 0): ?>
                        <span class="badge bg-info me-2">
                            <i class="fas fa-volume-up"></i> Voice Reading: Enabled
                        </span>
                    <?php else: ?>
                        <span class="badge bg-secondary me-2">
                            <i class="fas fa-volume-mute"></i> Voice Reading: Disabled
                        </span>
                    <?php endif; ?>
                </div>
                <small class="text-muted">
                    <strong>Placeholders:</strong> [Event Name], [First Name], [Last Name] will be automatically replaced with actual values
                </small>
                <?php endif; ?>
                
                <?php if ($view_event['background_image']): ?>
                <hr>
                <h6>Background Image</h6>
                <img src="<?php echo BASE_URL . BACKGROUND_PATH . $view_event['background_image']; ?>" 
                     alt="Background" class="img-fluid rounded">
                <p class="small text-muted mt-2">
                    <i class="fas fa-expand-arrows-alt"></i> Size mode: <strong><?php echo ucfirst($view_event['background_size'] ?? 'cover'); ?></strong>
                </p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-8 mb-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Event Attendance</h5>
                <div>
                    <a href="../reports.php?event_id=<?php echo $view_event['id']; ?>" class="btn btn-sm btn-success">
                        <i class="fas fa-download"></i> Export CSV
                    </a>
                </div>
            </div>
            <div class="card-body">
                <?php if (!empty($event_attendance)): ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Visitor</th>
                                <th>Type</th>
                                <th>Organization</th>
                                <th>Check-in</th>
                                <th>Check-out</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($event_attendance as $attendance): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($attendance['first_name'] . ' ' . $attendance['last_name']); ?></strong>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $attendance['visitor_type'] == 'VIP' ? 'vip' : 'non-vip'; ?>">
                                        <?php echo $attendance['visitor_type']; ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($attendance['organization'] ?? 'N/A'); ?></td>
                                <td>
                                    <?php echo $attendance['check_in_time'] ? formatDateTime($attendance['check_in_time']) : 'N/A'; ?>
                                </td>
                                <td>
                                    <?php echo $attendance['check_out_time'] ? formatDateTime($attendance['check_out_time']) : 'N/A'; ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $attendance['status'] == 'checked_out' ? 'secondary' : ($attendance['status'] == 'checked_in' ? 'success' : 'warning'); ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $attendance['status'])); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-user-clock fa-3x text-muted mb-3"></i>
                    <h5>No Attendance Records</h5>
                    <p class="text-muted">No visitors have checked in to this event yet.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>



<?php include '../includes/footer.php'; ?>
