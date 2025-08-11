<?php
require_once 'config/config.php';

// Get active events for selection
$stmt = $pdo->query("SELECT * FROM events WHERE status = 'active' ORDER BY event_date ASC");
$events = $stmt->fetchAll();

// Default to first active event
$selected_event = null;
if (!empty($events)) {
    $event_id = $_GET['event'] ?? $events[0]['id'];
    $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? AND status = 'active'");
    $stmt->execute([$event_id]);
    $selected_event = $stmt->fetch();
}

if (!$selected_event) {
    die('No active events found. Please contact administrator.');
}

// Handle RFID check-in/check-out
$message = '';
$message_type = '';
$visitor_data = null;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['rfid_tag'])) {
    $rfid_tag = trim($_POST['rfid_tag']);
    
    if (!empty($rfid_tag)) {
        // Find visitor by RFID tag
        $stmt = $pdo->prepare("SELECT * FROM visitors WHERE rfid_tag = ? AND status = 'active'");
        $stmt->execute([$rfid_tag]);
        $visitor = $stmt->fetch();
        
        if ($visitor) {
            $visitor_data = $visitor;
            
            // Check if visitor has existing attendance record for this event
            $stmt = $pdo->prepare("SELECT * FROM event_attendance WHERE event_id = ? AND visitor_id = ?");
            $stmt->execute([$selected_event['id'], $visitor['id']]);
            $attendance = $stmt->fetch();
            
            if (!$attendance) {
                // First time check-in
                $stmt = $pdo->prepare("INSERT INTO event_attendance (event_id, visitor_id, check_in_time, status) VALUES (?, ?, NOW(), 'checked_in')");
                if ($stmt->execute([$selected_event['id'], $visitor['id']])) {
                    $message = "Welcome, {$visitor['first_name']} {$visitor['last_name']}! You have been checked in successfully.";
                    $message_type = 'success';
                    $show_confetti = true;
                } else {
                    $message = "Error during check-in. Please try again.";
                    $message_type = 'error';
                }
            } elseif ($attendance['status'] == 'checked_in') {
                // Check-out
                $stmt = $pdo->prepare("UPDATE event_attendance SET check_out_time = NOW(), status = 'checked_out' WHERE id = ?");
                if ($stmt->execute([$attendance['id']])) {
                    $message = "Thank you, {$visitor['first_name']} {$visitor['last_name']}! You have been checked out successfully.";
                    $message_type = 'info';
                } else {
                    $message = "Error during check-out. Please try again.";
                    $message_type = 'error';
                }
            } else {
                // Already checked out - check in again
                $stmt = $pdo->prepare("UPDATE event_attendance SET check_in_time = NOW(), check_out_time = NULL, status = 'checked_in' WHERE id = ?");
                if ($stmt->execute([$attendance['id']])) {
                    $message = "Welcome back, {$visitor['first_name']} {$visitor['last_name']}! You have been checked in again.";
                    $message_type = 'success';
                    $show_confetti = true;
                } else {
                    $message = "Error during check-in. Please try again.";
                    $message_type = 'error';
                }
            }
        } else {
            $message = "RFID tag not found or visitor is inactive. Please contact event staff.";
            $message_type = 'error';
        }
    } else {
        $message = "Please scan your RFID tag.";
        $message_type = 'error';
    }
}

$page_title = 'Check-in/Check-out - ' . htmlspecialchars($selected_event['name']);
$hide_navbar = true;
$container_class = 'container-fluid p-0';

// Set background based on display options and media type
$background_style = '';
$background_css = '';

// Check if we should show background media (either image or video)
$background_media_type = $selected_event['background_media_type'] ?? 'image';
$show_background = false;
$background_url = '';

if ($background_media_type === 'video') {
    // Video background - check if video exists and if show_background_video is enabled
    if ($selected_event['background_video'] && ($selected_event['show_background_video'] ?? 1)) {
        $show_background = true;
        $background_url = BASE_URL . BACKGROUND_VIDEO_PATH . $selected_event['background_video'];
        $video_autoplay = $selected_event['video_autoplay'] ?? 1;
        $video_loop = $selected_event['video_loop'] ?? 1;
        $video_muted = $selected_event['video_muted'] ?? 1;
    }
} else {
    // Image background - check if image exists and if show_background_image is enabled
    if ($selected_event['background_image'] && ($selected_event['show_background_image'] ?? 1)) {
        $show_background = true;
        $background_url = BASE_URL . BACKGROUND_PATH . $selected_event['background_image'];
        $background_size = $selected_event['background_size'] ?? 'cover';
    }
}

if ($show_background) {
    $background_color = $selected_event['background_color'] ?? '#667eea';
    $background_type = $selected_event['background_type'] ?? 'solid';
    
    // Handle different background types (solid, gradient)
    $background_base = '';
    if ($background_type === 'gradient') {
        $gradient_color1 = $selected_event['gradient_color1'] ?? '#667eea';
        $gradient_color2 = $selected_event['gradient_color2'] ?? '#764ba2';
        $gradient_direction = $selected_event['gradient_direction'] ?? 'to bottom';
        $background_base = "linear-gradient($gradient_direction, $gradient_color1, $gradient_color2)";
    } else {
        $background_base = $background_color;
    }
    
    if ($background_media_type === 'video') {
        // Video background CSS
        if ($selected_event['show_custom_bg_styling'] ?? 1) {
            // Custom styling enabled - show color/gradient as backdrop with enhanced UI
            $background_css = "
            <style>
            @keyframes waveBackground {
                0% { transform: scale(1) translateX(0px); }
                25% { transform: scale(1.02) translateX(-2px); }
                50% { transform: scale(1.01) translateX(0px); }
                75% { transform: scale(1.02) translateX(2px); }
                100% { transform: scale(1) translateX(0px); }
            }
            
            .checkin-container.custom-bg {
                background: $background_base !important;
                min-height: 100vh;
                position: relative;
                overflow: hidden;
            }
            
            .video-background {
                position: fixed;
                top: 50%;
                left: 50%;
                z-index: 1;
                transform: translateX(-50%) translateY(-50%);
                pointer-events: none;" . 
                ($background_size === 'contain' ? "
                max-width: 100%;
                max-height: 100%;
                width: auto;
                height: auto;" : "
                min-width: 100%;
                min-height: 100%;
                width: auto;
                height: auto;") . "
            }
            
            .checkin-container.custom-bg .container {
                position: relative;
                z-index: 2;
            }
        
        .checkin-container.custom-bg .container {
            position: relative;
            z-index: 2;
        }
        
        .checkin-container.custom-bg .checkin-card {
            background: rgba(255, 255, 255, 0.95) !important;
            backdrop-filter: blur(20px) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            box-shadow: 
                0 20px 40px rgba(0, 0, 0, 0.15),
                0 10px 20px rgba(0, 0, 0, 0.1),
                inset 0 1px 0 rgba(255, 255, 255, 0.3) !important;
            border-radius: 20px !important;
            padding: 2.5rem !important;
            margin: 2rem auto !important;
            max-width: 500px !important;
            transform: translateY(0);
            transition: all 0.3s ease;
            animation: floatIn 0.8s ease-out;
        }
        
        .checkin-container.custom-bg .checkin-card:hover {
            transform: translateY(-5px);
            box-shadow: 
                0 25px 50px rgba(0, 0, 0, 0.2),
                0 15px 30px rgba(0, 0, 0, 0.15),
                inset 0 1px 0 rgba(255, 255, 255, 0.4);
        }
        
        @keyframes floatIn {
            0% {
                opacity: 0;
                transform: translateY(30px) scale(0.95);
            }
            100% {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        
        .checkin-container.custom-bg .text-center > div:not([id*='current-']) {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(15px);
            border-radius: 15px;
            padding: 2rem;
            margin: 2rem auto;
            max-width: 450px;
            box-shadow: 
                0 15px 35px rgba(0, 0, 0, 0.1),
                0 5px 15px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.3);
            animation: floatIn 0.8s ease-out;
        }
        
        /* Completely remove all styling from date/time elements */
        .checkin-container.custom-bg [id*='current-date'],
        .checkin-container.custom-bg [id*='current-time'] {
            background: none !important;
            backdrop-filter: none !important;
            border-radius: 0 !important;
            padding: 0 !important;
            margin: 0 !important;
            box-shadow: none !important;
            border: none !important;
            animation: none !important;
            max-width: none !important;
        }
        
        .checkin-container.custom-bg .floating-container {
            background: rgba(255, 255, 255, 0.95) !important;
            backdrop-filter: blur(20px) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            box-shadow: 
                0 20px 40px rgba(0, 0, 0, 0.15),
                0 10px 20px rgba(0, 0, 0, 0.1),
                inset 0 1px 0 rgba(255, 255, 255, 0.3) !important;
            border-radius: 20px !important;
            padding: 2.5rem !important;
            margin: 2rem auto !important;
            max-width: 500px !important;
            transform: translateY(0);
            transition: all 0.3s ease;
            animation: floatIn 0.8s ease-out;
        }
        
        .checkin-container.custom-bg .floating-container:hover {
            transform: translateY(-5px);
            box-shadow: 
                0 25px 50px rgba(0, 0, 0, 0.2),
                0 15px 30px rgba(0, 0, 0, 0.15),
                inset 0 1px 0 rgba(255, 255, 255, 0.4);
        }
        
        /* Fix clock flickering */
        [id*='current-time'] {
            font-family: 'Courier New', Consolas, monospace !important;
            min-width: 120px !important;
            max-width: 120px !important;
            width: 120px !important;
            display: inline-block !important;
            text-align: center !important;
            transition: none !important;
            letter-spacing: 1px !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            position: relative !important;
        }
        [id*='current-date'] {
            transition: none !important;
            white-space: nowrap !important;
        }
        </style>";
        } else {
            // Custom styling disabled - raw video with color/gradient backdrop
            $background_css = "
            <style>
            .checkin-container {
                background: $background_base;
                min-height: 100vh;
                position: relative;
                overflow: hidden;
            }
            
            .video-background {
                position: fixed;
                top: 50%;
                left: 50%;
                z-index: 1;
                transform: translateX(-50%) translateY(-50%);
                pointer-events: none;" . 
                ($background_size === 'contain' ? "
                max-width: 100%;
                max-height: 100%;
                width: auto;
                height: auto;" : "
                min-width: 100%;
                min-height: 100%;
                width: auto;
                height: auto;") . "
            }
            
            .checkin-container .container {
                position: relative;
                z-index: 2;
            }
            </style>";
        }
    } else {
        // Image background CSS
        if ($selected_event['show_custom_bg_styling'] ?? 1) {
            // Custom styling enabled - show color/gradient as backdrop with enhanced UI
            $background_css = "
            <style>
            @keyframes waveBackground {
                0% { transform: scale(1) translateX(0px); }
                25% { transform: scale(1.02) translateX(-2px); }
                50% { transform: scale(1.01) translateX(0px); }
                75% { transform: scale(1.02) translateX(2px); }
                100% { transform: scale(1) translateX(0px); }
            }
            
            .checkin-container.custom-bg {
                background: " . $background_base . " url('" . $background_url . "') center center / " . $background_size . " no-repeat !important;
                min-height: 100vh;
                position: relative;
                animation: waveBackground 8s ease-in-out infinite;
                transform-origin: center center;
            }
        
        .checkin-container.custom-bg .container {
            position: relative;
            z-index: 2;
        }
        
        .checkin-container.custom-bg .checkin-card {
            background: rgba(255, 255, 255, 0.95) !important;
            backdrop-filter: blur(20px) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            box-shadow: 
                0 20px 40px rgba(0, 0, 0, 0.15),
                0 10px 20px rgba(0, 0, 0, 0.1),
                inset 0 1px 0 rgba(255, 255, 255, 0.3) !important;
            border-radius: 20px !important;
            padding: 2.5rem !important;
            margin: 2rem auto !important;
            max-width: 500px !important;
            transform: translateY(0);
            transition: all 0.3s ease;
            animation: floatIn 0.8s ease-out;
        }
        
        .checkin-container.custom-bg .checkin-card:hover {
            transform: translateY(-5px);
            box-shadow: 
                0 25px 50px rgba(0, 0, 0, 0.2),
                0 15px 30px rgba(0, 0, 0, 0.15),
                inset 0 1px 0 rgba(255, 255, 255, 0.4);
        }
        
        @keyframes floatIn {
            0% {
                opacity: 0;
                transform: translateY(30px) scale(0.95);
            }
            100% {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        
        .checkin-container.custom-bg .text-center > div:not([id*='current-']) {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(15px);
            border-radius: 15px;
            padding: 2rem;
            margin: 2rem auto;
            max-width: 450px;
            box-shadow: 
                0 15px 35px rgba(0, 0, 0, 0.1),
                0 5px 15px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.3);
            animation: floatIn 0.8s ease-out;
        }
        
        /* Completely remove all styling from date/time elements */
        .checkin-container.custom-bg [id*='current-date'],
        .checkin-container.custom-bg [id*='current-time'] {
            background: none !important;
            backdrop-filter: none !important;
            border-radius: 0 !important;
            padding: 0 !important;
            margin: 0 !important;
            box-shadow: none !important;
            border: none !important;
            animation: none !important;
            max-width: none !important;
        }
        
        .checkin-container.custom-bg .floating-container {
            background: rgba(255, 255, 255, 0.95) !important;
            backdrop-filter: blur(20px) !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            box-shadow: 
                0 20px 40px rgba(0, 0, 0, 0.15),
                0 10px 20px rgba(0, 0, 0, 0.1),
                inset 0 1px 0 rgba(255, 255, 255, 0.3) !important;
            border-radius: 20px !important;
            padding: 2.5rem !important;
            margin: 2rem auto !important;
            max-width: 500px !important;
            transform: translateY(0);
            transition: all 0.3s ease;
            animation: floatIn 0.8s ease-out;
        }
        
        .checkin-container.custom-bg .floating-container:hover {
            transform: translateY(-5px);
            box-shadow: 
                0 25px 50px rgba(0, 0, 0, 0.2),
                0 15px 30px rgba(0, 0, 0, 0.15),
                inset 0 1px 0 rgba(255, 255, 255, 0.4);
        }
        
        /* Fix clock flickering */
        [id*='current-time'] {
            font-family: 'Courier New', Consolas, monospace !important;
            min-width: 120px !important;
            max-width: 120px !important;
            width: 120px !important;
            display: inline-block !important;
            text-align: center !important;
            transition: none !important;
            letter-spacing: 1px !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            position: relative !important;
        }
        [id*='current-date'] {
            transition: none !important;
            white-space: nowrap !important;
        }
        </style>";
        } else {
            // Custom styling disabled - raw image with color/gradient backdrop
            $background_css = "
            <style>
            .checkin-container {
                background: $background_base url('" . $background_url . "') center center / " . $background_size . " no-repeat;
                min-height: 100vh;
                position: relative;
            }
            
            .checkin-container .container {
                position: relative;
                z-index: 2;
            }
            </style>";
        }
    }
} else {
    // No background media, use color/gradient background
    $background_color = $selected_event['background_color'] ?? '#667eea';
    $background_type = $selected_event['background_type'] ?? 'solid';
    
    if ($background_type === 'gradient') {
        $gradient_color1 = $selected_event['gradient_color1'] ?? '#667eea';
        $gradient_color2 = $selected_event['gradient_color2'] ?? '#764ba2';
        $gradient_direction = $selected_event['gradient_direction'] ?? 'to bottom';
        $background_base = "linear-gradient($gradient_direction, $gradient_color1, $gradient_color2)";
    } else {
        $background_base = $background_color;
    }
    
    $background_css = "
    <style>
    /* Enhanced styling with custom background color/gradient */
    .checkin-container.custom-bg {
        background: $background_base;
        min-height: 100vh;
        position: relative;
    }
    
    .checkin-container.custom-bg .checkin-card {
        background: rgba(255, 255, 255, 0.95) !important;
        backdrop-filter: blur(20px) !important;
        border: 1px solid rgba(255, 255, 255, 0.2) !important;
        box-shadow: 
            0 20px 40px rgba(0, 0, 0, 0.15),
            0 10px 20px rgba(0, 0, 0, 0.1),
            inset 0 1px 0 rgba(255, 255, 255, 0.3) !important;
        border-radius: 20px !important;
        padding: 2.5rem !important;
        margin: 2rem auto !important;
        max-width: 500px !important;
        transform: translateY(0);
        transition: all 0.3s ease;
        animation: floatIn 0.8s ease-out;
    }
    
    .checkin-container.custom-bg .checkin-card:hover {
        transform: translateY(-5px);
        box-shadow: 
            0 25px 50px rgba(0, 0, 0, 0.2),
            0 15px 30px rgba(0, 0, 0, 0.15),
            inset 0 1px 0 rgba(255, 255, 255, 0.4);
    }
    
    @keyframes floatIn {
        0% {
            opacity: 0;
            transform: translateY(30px) scale(0.95);
        }
        100% {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }
    
    .checkin-container.custom-bg .text-center > div:not(#update-status):not([id*='current-']) {
        background: rgba(255, 255, 255, 0.9);
        backdrop-filter: blur(15px);
        border-radius: 15px;
        padding: 2rem;
        margin: 2rem auto;
        max-width: 450px;
        box-shadow: 
            0 15px 35px rgba(0, 0, 0, 0.1),
            0 5px 15px rgba(0, 0, 0, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.3);
        animation: floatIn 0.8s ease-out;
    }
    
    /* Completely remove all styling from date/time elements */
    .checkin-container.custom-bg [id*='current-date'],
    .checkin-container.custom-bg [id*='current-time'] {
        background: none !important;
        backdrop-filter: none !important;
        border-radius: 0 !important;
        padding: 0 !important;
        margin: 0 !important;
        box-shadow: none !important;
        border: none !important;
        animation: none !important;
        max-width: none !important;
    }
    
    .checkin-container.custom-bg .floating-container {
        background: rgba(255, 255, 255, 0.95) !important;
        backdrop-filter: blur(20px) !important;
        border: 1px solid rgba(255, 255, 255, 0.2) !important;
        box-shadow: 
            0 20px 40px rgba(0, 0, 0, 0.15),
            0 10px 20px rgba(0, 0, 0, 0.1),
            inset 0 1px 0 rgba(255, 255, 255, 0.3) !important;
        border-radius: 20px !important;
        padding: 2.5rem !important;
        margin: 2rem auto !important;
        max-width: 500px !important;
        transform: translateY(0);
        transition: all 0.3s ease;
        animation: floatIn 0.8s ease-out;
    }
    
    .checkin-container.custom-bg .floating-container:hover {
        transform: translateY(-5px);
        box-shadow: 
            0 25px 50px rgba(0, 0, 0, 0.2),
            0 15px 30px rgba(0, 0, 0, 0.15),
            inset 0 1px 0 rgba(255, 255, 255, 0.4);
    }
    
    /* Fix clock flickering */
    [id*='current-time'] {
        font-family: 'Courier New', Consolas, monospace !important;
        min-width: 120px !important;
        max-width: 120px !important;
        width: 120px !important;
        display: inline-block !important;
        text-align: center !important;
        transition: none !important;
        letter-spacing: 1px !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        position: relative !important;
    }
    [id*='current-date'] {
        transition: none !important;
        white-space: nowrap !important;
    }
    </style>";
}

echo $background_css;

include 'includes/header.php';
?>

<div class="checkin-container <?php echo ($selected_event['show_custom_bg_styling'] ?? 1) ? 'custom-bg' : ''; ?>">
    <?php if ($show_background && $background_media_type === 'video'): ?>
    <!-- Background Video -->
    <video class="video-background" 
           <?php echo $video_autoplay ? 'autoplay' : ''; ?> 
           <?php echo $video_loop ? 'loop' : ''; ?> 
           <?php echo $video_muted ? 'muted' : ''; ?> 
           playsinline>
        <source src="<?php echo $background_url; ?>" type="video/mp4">
        <!-- Fallback to background color if video fails to load -->
    </video>
    <?php endif; ?>
    
    <!-- Auto-update status indicator -->
    <div id="update-status" style="position: fixed; top: 10px; right: 10px; z-index: 1000; font-size: 12px; color: #6c757d; display: none;">
        <i class="fas fa-sync-alt fa-spin"></i> Checking for updates...
    </div>
    
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <?php if ($selected_event['show_checkin_card'] ?? 1): ?>
                    <!-- Full check-in interface with card container -->
                    <div class="checkin-card">
                        <div class="text-center mb-4">
                            <?php if ($selected_event['show_event_title'] ?? 1): ?>
                            <h1 class="h2 text-primary mb-2">
                                <i class="fas fa-calendar-check"></i>
                                <?php echo htmlspecialchars($selected_event['name']); ?>
                            </h1>
                            <?php endif; ?>
                            
                            <?php if ($selected_event['show_time_date'] ?? 1): ?>
                            <p class="text-muted">
                                <?php echo date('F d, Y', strtotime($selected_event['event_date'])); ?> | 
                                <?php echo date('h:i A', strtotime($selected_event['start_time'])); ?> - 
                                <?php echo date('h:i A', strtotime($selected_event['end_time'])); ?>
                            </p>
                            <?php endif; ?>
                            
                            <?php if ($selected_event['show_current_datetime'] ?? 1): ?>
                            <div class="mb-3">
                                <div id="current-date" class="h5 text-primary"></div>
                                <div id="current-time" class="h4 text-dark"></div>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Event Selection (if multiple active events) -->
                        <?php if (count($events) > 1): ?>
                        <div class="mb-4">
                            <label for="event_select" class="form-label">Select Event:</label>
                            <select id="event_select" class="form-select" onchange="changeEvent(this.value)">
                                <?php foreach ($events as $event): ?>
                                <option value="<?php echo $event['id']; ?>" <?php echo $event['id'] == $selected_event['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($event['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($selected_event['show_rfid_scanner'] ?? 1): ?>
                        <!-- RFID Input Form -->
                        <form method="POST" id="checkin_form">
                            <div class="mb-4">
                                <label for="rfid_input" class="form-label h5">
                                    <i class="fas fa-id-card"></i> Scan Your RFID Tag
                                </label>
                                <input type="text" 
                                       class="form-control form-control-lg rfid-input" 
                                       id="rfid_input" 
                                       name="rfid_tag" 
                                       placeholder="Scan RFID tag here..." 
                                       autocomplete="off"
                                       autofocus>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-lg w-100">
                                <i class="fas fa-qrcode"></i> Process Check-in/Check-out
                            </button>
                        </form>
                        
                        <!-- Status Message -->
                        <?php if ($message): ?>
                        <div id="status-message">
                            <div><?php echo $message; ?></div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Instructions -->
                        <div class="mt-4 text-center">
                            <small class="text-muted">
                                <i class="fas fa-info-circle"></i>
                                Hold your RFID card near the scanner or manually enter your RFID tag number
                            </small>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Admin Link -->
                        <?php if ($selected_event['show_admin_link'] ?? 1): ?>
                        <div class="mt-3 text-center">
                            <a href="<?php echo BASE_URL; ?>login.php" class="text-muted small">
                                <i class="fas fa-cog"></i> Administrator Login
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                
                <?php elseif ($selected_event['show_rfid_scanner'] ?? 1): ?>
                    <!-- RFID Scanner without card container -->
                    <div class="text-center floating-container">
                        <?php if ($selected_event['show_event_title'] ?? 1): ?>
                        <h1 class="h2 text-primary mb-4">
                            <i class="fas fa-calendar-check"></i>
                            <?php echo htmlspecialchars($selected_event['name']); ?>
                        </h1>
                        <?php endif; ?>
                        
                        <?php if ($selected_event['show_time_date'] ?? 1): ?>
                        <p class="text-muted mb-4">
                            <?php echo date('F d, Y', strtotime($selected_event['event_date'])); ?> | 
                            <?php echo date('h:i A', strtotime($selected_event['start_time'])); ?> - 
                            <?php echo date('h:i A', strtotime($selected_event['end_time'])); ?>
                        </p>
                        <?php endif; ?>
                        
                        <?php if ($selected_event['show_current_datetime'] ?? 1): ?>
                        <div class="mb-4">
                            <div id="current-date-standalone" class="h5 text-primary"></div>
                            <div id="current-time-standalone" class="h4 text-dark"></div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Event Selection (if multiple active events) -->
                        <?php if (count($events) > 1): ?>
                        <div class="mb-4">
                            <label for="event_select_standalone" class="form-label">Select Event:</label>
                            <select id="event_select_standalone" class="form-select" onchange="changeEvent(this.value)">
                                <?php foreach ($events as $event): ?>
                                <option value="<?php echo $event['id']; ?>" <?php echo $event['id'] == $selected_event['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($event['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        
                        <!-- RFID Input Form -->
                        <form method="POST" id="checkin_form_standalone">
                            <div class="mb-4">
                                <label for="rfid_input_standalone" class="form-label h5">
                                    <i class="fas fa-id-card"></i> Scan Your RFID Tag
                                </label>
                                <input type="text" 
                                       class="form-control form-control-lg rfid-input" 
                                       id="rfid_input_standalone" 
                                       name="rfid_tag" 
                                       placeholder="Scan RFID tag here..." 
                                       autocomplete="off"
                                       autofocus>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-qrcode"></i> Process Check-in/Check-out
                            </button>
                        </form>
                        
                        <!-- Status Message -->
                        <?php if ($message): ?>
                        <div id="status-message-standalone">
                            <div><?php echo $message; ?></div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Admin Link -->
                        <?php if ($selected_event['show_admin_link'] ?? 1): ?>
                        <div class="mt-4">
                            <a href="<?php echo BASE_URL; ?>login.php" class="text-muted">
                                <i class="fas fa-cog"></i> Administrator Login
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                
                <?php endif; ?>

            </div>
        </div>
    </div>
    
    <!-- Hidden RFID input for when scanner is disabled but we still want to capture scans -->
    <?php if (!($selected_event['show_rfid_scanner'] ?? 1)): ?>
    <form method="POST" id="hidden_rfid_form" style="position: absolute; left: -9999px; opacity: 0;">
        <input type="text" 
               id="hidden_rfid_input" 
               name="rfid_tag" 
               autocomplete="off"
               tabindex="-1">
    </form>
    <?php endif; ?>
</div>

<!-- Professional Clean Overlay Display -->
<div id="cleanVisitorOverlay" class="clean-overlay" style="display: none;">
    <div class="clean-visitor-card">
        <div class="visitor-photo-section">
            <img id="cleanVisitorPhoto" src="" alt="Visitor Photo" class="clean-visitor-photo">
            <div id="cleanPhotoPlaceholder" class="clean-photo-placeholder">
                <i class="fas fa-user"></i>
            </div>
        </div>
        <div class="visitor-details-section">
            <h1 id="cleanVisitorName" class="clean-name"></h1>
            <div id="cleanVisitorPosition" class="clean-position"></div>
            <div id="cleanVisitorOrganization" class="clean-organization"></div>
            <div id="cleanVisitorSeat" class="clean-seat"></div>
            <div id="cleanVisitorThankYou" class="clean-thank-you"></div>
        </div>
    </div>
</div>

<style>
/* Clean Professional Overlay Styles */
.clean-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    background: rgb(255 255 255 / 0%);
    backdrop-filter: blur(20px);
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.3s ease-in-out;
}

/* Ensure confetti canvas appears above everything */
canvas[style*="position: fixed"] {
    z-index: 999999 !important;
    pointer-events: none;
}

.clean-overlay.show {
    opacity: 1;
}

.clean-visitor-card {
    display: flex;
    align-items: center;
    gap: 4rem;
    padding: 4rem;
    background: white;
    border-radius: 20px;
    box-shadow: 
        0 25px 50px rgba(0, 0, 0, 0.1),
        0 10px 20px rgba(0, 0, 0, 0.05);
    border: 1px solid rgba(0, 0, 0, 0.05);
    max-width: 90vw;
    max-height: 90vh;
    animation: slideIn 0.4s ease-out;
}

@keyframes slideIn {
    0% {
        opacity: 0;
        transform: translateY(30px) scale(0.95);
    }
    100% {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.visitor-photo-section {
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
}

.clean-visitor-photo {
    width: 100%;
    max-width: 450px;
    height: auto;
    object-fit: cover;
    border: none;
    display: block;
}

.clean-photo-placeholder {
    width: 100%;
    max-width: 450px;
    height: auto;
    min-height: 200px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: none;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: min(8vw, 80px);
    border: none;
}

.visitor-details-section {
    flex: 1;
    text-align: left;
    min-width: 0;
}

.clean-name {
    font-size: min(5vw, 3.5rem);
    font-weight: 700;
    color: #2c3e50;
    margin: 0 0 1rem 0;
    line-height: 1.2;
    word-wrap: break-word;
}

.clean-position {
    font-size: min(3.5vw, 2rem);
    font-weight: 600;
    color: #667eea;
    margin-bottom: 0.8rem;
    word-wrap: break-word;
}

.clean-organization {
    font-size: min(3vw, 1.8rem);
    color: #7f8c8d;
    margin-bottom: 1.2rem;
    word-wrap: break-word;
}

.clean-seat {
    display: inline-block;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 0.8rem 1.5rem;
    border-radius: 30px;
    font-size: min(2.5vw, 1.5rem);
    font-weight: 600;
    letter-spacing: 0.5px;
    margin-bottom: 1.5rem;
    box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
}

.clean-thank-you {
    font-size: min(3vw, 1.8rem);
    font-weight: 500;
    color: #27ae60;
    font-style: italic;
    margin-top: 1.5rem;
    padding-top: 1.5rem;
    border-top: 2px solid #ecf0f1;
    text-align: center;
    word-wrap: break-word;
}

/* Large Desktop Screens (Landscape) */
@media (min-width: 1400px) and (orientation: landscape) {
    .clean-visitor-card {
        max-width: 1200px;
        gap: 6rem;
        padding: 5rem;
    }
    
    .clean-photo-placeholder {
        font-size: 120px;
    }
    
    .clean-name {
        font-size: 4.5rem;
    }
    
    .clean-position {
        font-size: 2.8rem;
    }
    
    .clean-organization {
        font-size: 2.2rem;
    }
    
    .clean-seat {
        font-size: 2rem;
        padding: 1rem 2rem;
    }
    
    .clean-thank-you {
        font-size: 2.2rem;
    }
}

/* Standard Desktop (Landscape) */
@media (min-width: 1024px) and (max-width: 1399px) and (orientation: landscape) {
    .clean-visitor-card {
        max-width: 1000px;
        gap: 5rem;
        padding: 4rem;
    }
    
    .clean-photo-placeholder {
        font-size: 100px;
    }
    
    .clean-name {
        font-size: 3.8rem;
    }
    
    .clean-position {
        font-size: 2.3rem;
    }
    
    .clean-organization {
        font-size: 1.9rem;
    }
    
    .clean-seat {
        font-size: 1.7rem;
    }
    
    .clean-thank-you {
        font-size: 1.9rem;
    }
}

/* Tablet Portrait */
@media (max-width: 1023px) and (orientation: portrait) {
    .clean-visitor-card {
        flex-direction: column;
        text-align: center;
        gap: 3rem;
        padding: 3rem;
        margin: 2rem;
        max-width: 90vw;
    }
    
    .clean-photo-placeholder {
        font-size: min(12vw, 100px);
    }
    
    .clean-name {
        font-size: min(8vw, 3rem);
        margin-bottom: 1rem;
    }
    
    .clean-position {
        font-size: min(6vw, 2rem);
    }
    
    .clean-organization {
        font-size: min(5vw, 1.6rem);
    }
    
    .clean-seat {
        font-size: min(4.5vw, 1.4rem);
        padding: 0.7rem 1.3rem;
    }
    
    .clean-thank-you {
        font-size: min(5vw, 1.6rem);
    }
    
    .visitor-details-section {
        text-align: center;
    }
}

/* Tablet Landscape */
@media (max-width: 1023px) and (orientation: landscape) {
    .clean-visitor-card {
        flex-direction: row;
        gap: 3rem;
        padding: 2.5rem;
        max-width: 95vw;
        max-height: 85vh;
    }
    
    .clean-photo-placeholder {
        font-size: min(8vh, 70px);
    }
    
    .clean-name {
        font-size: min(6vh, 2.5rem);
    }
    
    .clean-position {
        font-size: min(4vh, 1.7rem);
    }
    
    .clean-organization {
        font-size: min(3.5vh, 1.4rem);
    }
    
    .clean-seat {
        font-size: min(3vh, 1.2rem);
    }
    
    .clean-thank-you {
        font-size: min(3.5vh, 1.4rem);
    }
}

/* Mobile Portrait */
@media (max-width: 768px) and (orientation: portrait) {
    .clean-visitor-card {
        flex-direction: column;
        text-align: center;
        gap: 2rem;
        padding: 2rem;
        margin: 1rem;
        max-width: 95vw;
    }
    
    .clean-photo-placeholder {
        font-size: min(15vw, 80px);
    }
    
    .clean-name {
        font-size: min(10vw, 2.5rem);
    }
    
    .clean-position {
        font-size: min(7vw, 1.8rem);
    }
    
    .clean-organization {
        font-size: min(6vw, 1.5rem);
    }
    
    .clean-seat {
        font-size: min(5vw, 1.3rem);
        padding: 0.6rem 1.2rem;
    }
    
    .clean-thank-you {
        font-size: min(6vw, 1.5rem);
    }
    
    .visitor-details-section {
        text-align: center;
    }
}

/* Mobile Landscape */
@media (max-width: 768px) and (orientation: landscape) {
    .clean-visitor-card {
        flex-direction: row;
        gap: 2rem;
        padding: 1.5rem;
        max-width: 95vw;
        max-height: 90vh;
    }
    
    .clean-photo-placeholder {
        font-size: min(10vh, 60px);
    }
    
    .clean-name {
        font-size: min(8vh, 2rem);
    }
    
    .clean-position {
        font-size: min(5vh, 1.4rem);
    }
    
    .clean-organization {
        font-size: min(4vh, 1.2rem);
    }
    
    .clean-seat {
        font-size: min(3.5vh, 1.1rem);
        padding: 0.5rem 1rem;
    }
    
    .clean-thank-you {
        font-size: min(4vh, 1.2rem);
    }
}
</style>

<script>
// Global variables for welcome modal management
let currentVisitorOverlayVisible = false;
let isWaitingForNextVisitor = false;

// Function to hide current modal before showing new one
function hideCurrentModalIfVisible() {
    if (currentVisitorOverlayVisible && isWaitingForNextVisitor) {
        console.log('Hiding current welcome modal before showing new visitor');
        hideCleanVisitorOverlay();
    }
}

// Fallback confetti function if app.js doesn't load
function triggerConfetti() {
    if (typeof confetti === 'function') {
        // Ensure confetti canvas has the highest z-index
        setTimeout(() => {
            const confettiCanvas = document.querySelector('canvas[style*="position: fixed"]');
            if (confettiCanvas) {
                confettiCanvas.style.zIndex = '999999';
                confettiCanvas.style.pointerEvents = 'none';
            }
        }, 50);
        
        confetti({
            particleCount: 100,
            spread: 70,
            origin: { y: 0.6 }
        });
        
        // Additional burst after delay
        setTimeout(() => {
            confetti({
                particleCount: 50,
                angle: 60,
                spread: 55,
                origin: { x: 0 }
            });
            confetti({
                particleCount: 50,
                angle: 120,
                spread: 55,
                origin: { x: 1 }
            });
        }, 250);
    }
}

// Function to change event
function changeEvent(eventId) {
    window.location.href = '?event=' + eventId;
}

// Function to show clean visitor overlay
function showCleanVisitorOverlay(visitorData) {
    const overlay = document.getElementById('cleanVisitorOverlay');
    if (!overlay) {
        // Clean overlay is not available, just maintain RFID focus
        setTimeout(() => {
            let rfidInput = document.getElementById('rfid_input') || 
                           document.getElementById('rfid_input_standalone') || 
                           document.getElementById('hidden_rfid_input');
            if (rfidInput) rfidInput.focus();
        }, 100);
        return;
    }
    
    const cleanVisitorPhoto = document.getElementById('cleanVisitorPhoto');
    const cleanPhotoPlaceholder = document.getElementById('cleanPhotoPlaceholder');
    const cleanVisitorName = document.getElementById('cleanVisitorName');
    const cleanVisitorPosition = document.getElementById('cleanVisitorPosition');
    const cleanVisitorOrganization = document.getElementById('cleanVisitorOrganization');
    const cleanVisitorSeat = document.getElementById('cleanVisitorSeat');
    const cleanVisitorThankYou = document.getElementById('cleanVisitorThankYou');
    
    // Set visitor name
    cleanVisitorName.textContent = visitorData.name;
    
    // Set position (hide if empty)
    if (visitorData.position && visitorData.position.trim() !== '') {
        cleanVisitorPosition.textContent = visitorData.position;
        cleanVisitorPosition.style.display = 'block';
    } else {
        cleanVisitorPosition.style.display = 'none';
    }
    
    // Set organization (hide if empty)
    if (visitorData.organization && visitorData.organization.trim() !== '') {
        cleanVisitorOrganization.textContent = visitorData.organization;
        cleanVisitorOrganization.style.display = 'block';
    } else {
        cleanVisitorOrganization.style.display = 'none';
    }
    
    // Set seat number (hide if empty)
    if (visitorData.seat && visitorData.seat.trim() !== '') {
        cleanVisitorSeat.textContent = `Seat: ${visitorData.seat}`;
        cleanVisitorSeat.style.display = 'inline-block';
    } else {
        cleanVisitorSeat.style.display = 'none';
    }
    
    // Set welcome message for visual display (separate from speech)
    let welcomeMessage = visitorData.welcomeMessage || `Welcome to ${visitorData.eventName || '<?php echo addslashes($selected_event['name'] ?? 'event'); ?>'}! Thank you for joining us today.`;
    
    // Replace placeholders in welcome message
    welcomeMessage = welcomeMessage
        .replace(/\[Event Name\]/g, visitorData.eventName || '<?php echo addslashes($selected_event['name'] ?? 'event'); ?>')
        .replace(/\[First Name\]/g, visitorData.name.split(' ')[0] || '')
        .replace(/\[Last Name\]/g, visitorData.name.split(' ').slice(1).join(' ') || '');
    
    cleanVisitorThankYou.textContent = welcomeMessage;
    cleanVisitorThankYou.style.display = 'block';
    
    // Voice reading functionality - uses separate speech text
    if (visitorData.voiceEnabled && 'speechSynthesis' in window) {
        // Use separate speech text for voice reading
        let speechText = visitorData.welcomeSpeech || `Thank you for attending our ${visitorData.eventName || '<?php echo addslashes($selected_event['name'] ?? 'event'); ?>'}! We're delighted to have you with us today.`;
        
        // Replace placeholders in speech text
        speechText = speechText
            .replace(/\[Event Name\]/g, visitorData.eventName || '<?php echo addslashes($selected_event['name'] ?? 'event'); ?>')
            .replace(/\[First Name\]/g, visitorData.name.split(' ')[0] || '')
            .replace(/\[Last Name\]/g, visitorData.name.split(' ').slice(1).join(' ') || '');
        
        // Wait a moment for the modal to be visible, then read the welcome speech
        setTimeout(() => {
            const speech = new SpeechSynthesisUtterance(speechText);
            speech.lang = 'en-US';
            speech.rate = 0.9; // Slightly slower for clarity
            speech.pitch = 1.0;
            speech.volume = 0.8;
            
            // Try to use a more natural voice if available
            const voices = speechSynthesis.getVoices();
            const preferredVoice = voices.find(voice => 
                voice.lang.includes('en') && 
                (voice.name.includes('Natural') || voice.name.includes('Neural') || voice.name.includes('Premium'))
            ) || voices.find(voice => voice.lang.includes('en')) || voices[0];
            
            if (preferredVoice) {
                speech.voice = preferredVoice;
            }
            
            speechSynthesis.speak(speech);
        }, 800); // Delay to ensure modal is fully visible
    }
    
    // Handle photo
    if (visitorData.photo && visitorData.photo.trim() !== '') {
        cleanVisitorPhoto.src = '<?php echo BASE_URL; ?>assets/photos/' + visitorData.photo;
        cleanVisitorPhoto.style.display = 'block';
        cleanPhotoPlaceholder.style.display = 'none';
        
        // Handle photo load error
        cleanVisitorPhoto.onerror = function() {
            this.style.display = 'none';
            cleanPhotoPlaceholder.style.display = 'flex';
        };
    } else {
        cleanVisitorPhoto.style.display = 'none';
        cleanPhotoPlaceholder.style.display = 'flex';
    }
    
    // Show overlay with fade in
    overlay.style.display = 'flex';
    currentVisitorOverlayVisible = true; // Track modal state
    
    setTimeout(() => {
        overlay.classList.add('show');
        
        // Trigger confetti effect if enabled for this event
        <?php if (($selected_event['show_confetti_effect'] ?? 1)): ?>
        console.log('Confetti is enabled for this event');
        if (typeof triggerConfetti === 'function') {
            console.log('triggerConfetti function found, triggering confetti...');
            setTimeout(() => {
                triggerConfetti();
            }, 300); // Small delay for overlay to fully appear
        } else {
            console.log('triggerConfetti function not found');
        }
        <?php else: ?>
        console.log('Confetti is disabled for this event');
        <?php endif; ?>
    }, 10);
    
    // Auto-hide overlay after the configured duration (or wait for next visitor if duration is 0)
    const overlayDuration = <?php echo ($selected_event['welcome_modal_duration'] ?? 8) * 1000; ?>; // Convert to milliseconds
    
    if (overlayDuration > 0) {
        // Normal duration - auto-hide after specified time
        isWaitingForNextVisitor = false;
        setTimeout(() => {
            hideCleanVisitorOverlay();
        }, overlayDuration);
    } else {
        // Duration is 0 - wait for next visitor check-in
        // The modal will be hidden when a new RFID is scanned (handled in form submission)
        isWaitingForNextVisitor = true;
        console.log('Welcome modal set to wait for next visitor check-in (duration = 0)');
    }
}

// Function to hide clean visitor overlay
function hideCleanVisitorOverlay() {
    const overlay = document.getElementById('cleanVisitorOverlay');
    if (overlay) {
        overlay.classList.remove('show');
        setTimeout(() => {
            overlay.style.display = 'none';
            currentVisitorOverlayVisible = false; // Reset modal state
            isWaitingForNextVisitor = false; // Reset waiting state
            
            // Maintain RFID focus after overlay closes
            let rfidInput = document.getElementById('rfid_input') || 
                           document.getElementById('rfid_input_standalone') || 
                           document.getElementById('hidden_rfid_input');
            if (rfidInput) rfidInput.focus();
        }, 300); // Wait for fade out animation
    }
}

// Function to show welcome modal (keeping for backward compatibility)
function showWelcomeModal(visitorData) {
    // Hide current modal if it's waiting for next visitor (duration = 0)
    hideCurrentModalIfVisible();
    
    // Use clean overlay instead of modal for better professional look
    showCleanVisitorOverlay(visitorData);
    return;
}

// Auto-clear message after 5 seconds
<?php if ($message): ?>
setTimeout(function() {
    let statusMessage = document.getElementById('status-message') || document.getElementById('status-message-standalone');
    if (statusMessage) {
        <?php if ($visitor_data && ($message_type === 'success' || $message_type === 'info') && ($selected_event['show_welcome_modal'] ?? 1)): ?>
        // Hide the status message and show modal for visitor check-ins (if enabled)
        statusMessage.style.display = 'none';
        
        // Use the configured interval for showing the modal
        const modalInterval = <?php echo ($selected_event['welcome_modal_interval'] ?? 0) * 1000; ?>; // Convert to milliseconds
        
        setTimeout(() => {
            showWelcomeModal({
                name: '<?php echo addslashes($visitor_data['first_name'] . ' ' . $visitor_data['last_name']); ?>',
                type: '<?php echo $visitor_data['visitor_type']; ?>',
                position: '<?php echo addslashes($visitor_data['position'] ?? ''); ?>',
                organization: '<?php echo addslashes($visitor_data['organization'] ?? ''); ?>',
                seat: '<?php echo addslashes($visitor_data['seat_number'] ?? ''); ?>',
                photo: '<?php echo addslashes($visitor_data['photo'] ?? ''); ?>',
                message: '<?php echo addslashes($message); ?>',
                messageType: '<?php echo $message_type; ?>',
                eventName: '<?php echo addslashes($selected_event['name'] ?? ''); ?>',
                welcomeMessage: '<?php echo addslashes($selected_event['welcome_message'] ?? 'Welcome to [Event Name]! Thank you for joining us today.'); ?>',
                welcomeSpeech: '<?php echo addslashes($selected_event['welcome_speech'] ?? 'Thank you for attending our [Event Name]! We\'re delighted to have you with us today.'); ?>',
                voiceEnabled: <?php echo ($selected_event['voice_enabled'] ?? 0) ? 'true' : 'false'; ?>
            });
        }, modalInterval);
        <?php else: ?>
        // Simple hide without fade effects
        statusMessage.style.display = 'none';
        let rfidInput = document.getElementById('rfid_input') || 
                       document.getElementById('rfid_input_standalone') || 
                       document.getElementById('hidden_rfid_input');
        if (rfidInput) rfidInput.focus();
        <?php endif; ?>
    } else {
        // No status message element found (card container might be hidden), but still show modal if applicable
        <?php if ($visitor_data && ($message_type === 'success' || $message_type === 'info') && ($selected_event['show_welcome_modal'] ?? 1)): ?>
        // Use the configured interval for showing the modal even when card container is hidden
        const modalInterval = <?php echo ($selected_event['welcome_modal_interval'] ?? 0) * 1000; ?>; // Convert to milliseconds
        
        setTimeout(() => {
            showWelcomeModal({
                name: '<?php echo addslashes($visitor_data['first_name'] . ' ' . $visitor_data['last_name']); ?>',
                type: '<?php echo $visitor_data['visitor_type']; ?>',
                position: '<?php echo addslashes($visitor_data['position'] ?? ''); ?>',
                organization: '<?php echo addslashes($visitor_data['organization'] ?? ''); ?>',
                seat: '<?php echo addslashes($visitor_data['seat_number'] ?? ''); ?>',
                photo: '<?php echo addslashes($visitor_data['photo'] ?? ''); ?>',
                message: '<?php echo addslashes($message); ?>',
                messageType: '<?php echo $message_type; ?>',
                eventName: '<?php echo addslashes($selected_event['name'] ?? ''); ?>',
                welcomeMessage: '<?php echo addslashes($selected_event['welcome_message'] ?? 'Welcome to [Event Name]! Thank you for joining us today.'); ?>',
                welcomeSpeech: '<?php echo addslashes($selected_event['welcome_speech'] ?? 'Thank you for attending our [Event Name]! We\'re delighted to have you with us today.'); ?>',
                voiceEnabled: <?php echo ($selected_event['voice_enabled'] ?? 0) ? 'true' : 'false'; ?>
            });
        }, modalInterval);
        <?php endif; ?>
    }
}, <?php echo ($visitor_data && ($message_type === 'success' || $message_type === 'info') && ($selected_event['show_welcome_modal'] ?? 1)) ? '500' : '5000'; ?>);
<?php endif; ?>

// Clear form after processing
setTimeout(() => {
    let rfidInput = document.getElementById('rfid_input') || 
                   document.getElementById('rfid_input_standalone') || 
                   document.getElementById('hidden_rfid_input');
    if (rfidInput) {
        rfidInput.value = '';
        rfidInput.focus();
    }
}, 1000);

// Always maintain focus on RFID input field
function maintainRFIDFocus() {
    let rfidInput = document.getElementById('rfid_input') || 
                   document.getElementById('rfid_input_standalone') || 
                   document.getElementById('hidden_rfid_input');
    if (rfidInput && document.activeElement !== rfidInput) {
        rfidInput.focus();
    }
}

// Set initial focus and maintain it
document.addEventListener('DOMContentLoaded', function() {
    // Initial focus
    maintainRFIDFocus();
    
    // Add event listeners for RFID input to hide current modal when new scanning begins
    function addRFIDListeners(rfidInput) {
        if (rfidInput) {
            // Hide modal when user starts typing/scanning new RFID
            rfidInput.addEventListener('input', function() {
                if (this.value.length > 0 && currentVisitorOverlayVisible && isWaitingForNextVisitor) {
                    console.log('New RFID input detected, hiding current welcome modal');
                    hideCleanVisitorOverlay();
                }
            });
            
            // Also hide on focus if modal is waiting
            rfidInput.addEventListener('focus', function() {
                if (currentVisitorOverlayVisible && isWaitingForNextVisitor && this.value.length > 0) {
                    hideCleanVisitorOverlay();
                }
            });
        }
    }
    
    // Add listeners to all RFID inputs
    const rfidInputs = [
        document.getElementById('rfid_input'),
        document.getElementById('rfid_input_standalone'), 
        document.getElementById('hidden_rfid_input')
    ];
    
    rfidInputs.forEach(addRFIDListeners);
    
    // Handle regular checkin form submission - hide modal before submission
    const checkinForm = document.getElementById('checkin_form');
    if (checkinForm) {
        checkinForm.addEventListener('submit', function() {
            hideCurrentModalIfVisible();
        });
    }
    
    // Handle hidden RFID form submission
    const hiddenRfidInput = document.getElementById('hidden_rfid_input');
    if (hiddenRfidInput) {
        hiddenRfidInput.addEventListener('change', function() {
            if (this.value.trim()) {
                document.getElementById('hidden_rfid_form').submit();
            }
        });
        
        // Also submit on Enter key
        hiddenRfidInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter' && this.value.trim()) {
                document.getElementById('hidden_rfid_form').submit();
            }
        });
    }
    
    // Maintain focus on click events
    document.addEventListener('click', function(e) {
        // Don't interfere with form submissions or admin links
        if (e.target.type !== 'submit' && !e.target.closest('a[href]') && !e.target.closest('select')) {
            setTimeout(maintainRFIDFocus, 100);
        }
    });
    
    // Maintain focus on keyboard events
    document.addEventListener('keydown', function(e) {
        // Allow normal navigation for admin functions
        if (e.key === 'Tab' || e.key === 'Enter') {
            return;
        }
        setTimeout(maintainRFIDFocus, 50);
    });
    
    // Maintain focus when window regains focus
    window.addEventListener('focus', maintainRFIDFocus);
    
    // Maintain focus periodically (for RFID scanners that might lose focus)
    setInterval(maintainRFIDFocus, 500);
});

// Update clock displays
function updateClock() {
    const now = new Date();
    
    // Format date consistently
    const dateStr = now.toLocaleDateString('en-US', { 
        weekday: 'long', 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric' 
    });
    
    // Custom 12-hour time formatting to prevent flickering
    let hours = now.getHours();
    const minutes = now.getMinutes();
    const ampm = hours >= 12 ? 'PM' : 'AM';
    
    // Convert to 12-hour format
    hours = hours % 12;
    hours = hours ? hours : 12; // 0 should be 12
    
    // Pad with zeros and ensure consistent width (without seconds)
    const timeStr = `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')} ${ampm}`;

    // Update all possible date/time displays only if content has changed
    const dateElements = [
        'current-date',
        'current-date-standalone',
        'current-date-alt',
        'current-date-minimal'
    ];
    
    const timeElements = [
        'current-time',
        'current-time-standalone', 
        'current-time-alt',
        'current-time-minimal'
    ];

    dateElements.forEach(id => {
        const element = document.getElementById(id);
        if (element && element.textContent !== dateStr) {
            element.textContent = dateStr;
        }
    });

    timeElements.forEach(id => {
        const element = document.getElementById(id);
        if (element && element.textContent !== timeStr) {
            element.textContent = timeStr;
            // Apply styles inline to ensure consistency
            element.style.fontFamily = '"Courier New", Consolas, monospace';
            element.style.minWidth = '120px';
            element.style.display = 'inline-block';
            element.style.textAlign = 'center';
            element.style.letterSpacing = '1px';
        }
    });
}

// Initialize clock and update every second
updateClock();

// Use a more precise timing mechanism to reduce flickering
let lastTime = '';
let lastDate = '';

function smoothClockUpdate() {
    const now = new Date();
    
    // Format date consistently
    const dateStr = now.toLocaleDateString('en-US', { 
        weekday: 'long', 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric' 
    });
    
    // Custom 12-hour time formatting
    let hours = now.getHours();
    const minutes = now.getMinutes();
    const ampm = hours >= 12 ? 'PM' : 'AM';
    
    hours = hours % 12;
    hours = hours ? hours : 12;
    
    const timeStr = `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')} ${ampm}`;

    // Only update if time has actually changed
    if (timeStr !== lastTime) {
        lastTime = timeStr;
        
        const timeElements = [
            'current-time',
            'current-time-standalone', 
            'current-time-alt',
            'current-time-minimal'
        ];

        requestAnimationFrame(() => {
            timeElements.forEach(id => {
                const element = document.getElementById(id);
                if (element) {
                    element.textContent = timeStr;
                }
            });
        });
    }

    // Only update date if it has changed
    if (dateStr !== lastDate) {
        lastDate = dateStr;
        
        const dateElements = [
            'current-date',
            'current-date-standalone',
            'current-date-alt',
            'current-date-minimal'
        ];

        requestAnimationFrame(() => {
            dateElements.forEach(id => {
                const element = document.getElementById(id);
                if (element) {
                    element.textContent = dateStr;
                }
            });
        });
    }
}

// Update using setTimeout instead of setInterval for better control
function scheduleNextUpdate() {
    setTimeout(() => {
        smoothClockUpdate();
        scheduleNextUpdate();
    }, 1000); // Check every second since we only show minutes
}

scheduleNextUpdate();

// Auto-refresh check for event updates
let lastEventUpdate = <?php echo strtotime($selected_event['updated_at'] ?? $selected_event['created_at'] ?? 'now'); ?>;
let checkUpdateInterval = 5000; // Check every 5 seconds
let isCheckingUpdates = false;

function checkForEventUpdates() {
    if (isCheckingUpdates) return; // Prevent multiple concurrent requests
    
    isCheckingUpdates = true;
    const statusIndicator = document.getElementById('update-status');
    if (statusIndicator) statusIndicator.style.display = 'block';
    
    // Use a simple XMLHttpRequest to check for updates
    const xhr = new XMLHttpRequest();
    xhr.open('GET', 'check_updates.php?event_id=<?php echo $selected_event['id']; ?>&last_update=' + lastEventUpdate, true);
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            isCheckingUpdates = false;
            if (statusIndicator) statusIndicator.style.display = 'none';
            
            if (xhr.status === 200) {
                try {
                    const response = JSON.parse(xhr.responseText);
                    if (response.updated) {
                        // Event has been updated, refresh the page
                        console.log('Event updated, refreshing page...');
                        
                        // Show a brief notification before refresh
                        if (statusIndicator) {
                            statusIndicator.innerHTML = '<i class="fas fa-refresh"></i> Event updated! Refreshing...';
                            statusIndicator.style.display = 'block';
                            statusIndicator.style.color = '#28a745';
                        }
                        
                        setTimeout(() => {
                            window.location.reload();
                        }, 1000);
                    } else {
                        // Update the last update timestamp
                        lastEventUpdate = response.last_modified;
                    }
                } catch (e) {
                    console.log('Error parsing update response:', e);
                }
            }
        }
    };
    xhr.send();
}

// Check for updates every 5 seconds
setInterval(checkForEventUpdates, checkUpdateInterval);

// Test RFID functions (for development)
function testCheckin() {
    simulateRFIDScan('RF001');
}

function testVIP() {
    simulateRFIDScan('VIP001');
}

// Add test buttons in development mode
<?php if (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE): ?>
document.addEventListener('DOMContentLoaded', function() {
    const testDiv = document.createElement('div');
    testDiv.className = 'mt-3 text-center';
    testDiv.innerHTML = `
        <small class="text-muted d-block mb-2">Development Mode - Test Functions:</small>
        <button class="btn btn-sm btn-outline-secondary me-2" onclick="testCheckin()">Test Regular</button>
        <button class="btn btn-sm btn-outline-warning" onclick="testVIP()">Test VIP</button>
    `;
    document.querySelector('.checkin-card').appendChild(testDiv);
});
<?php endif; ?>

// Initialize voice synthesis
if ('speechSynthesis' in window) {
    // Load voices when page loads
    speechSynthesis.getVoices();
    
    // Some browsers need this event to fully load voices
    speechSynthesis.addEventListener('voiceschanged', function() {
        console.log('Text-to-speech voices loaded:', speechSynthesis.getVoices().length);
    });
}
</script>

<?php if ($selected_event['show_footer'] ?? 1): ?>
<?php include 'includes/footer.php'; ?>
<?php endif; ?>
